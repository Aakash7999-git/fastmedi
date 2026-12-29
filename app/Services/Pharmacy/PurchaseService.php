<?php

namespace App\Services\Pharmacy;

use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\PurchaseItem;
use App\Models\Pharmacy\PurchaseReturn;
use App\Models\Pharmacy\Supplier;
use App\Models\Pharmacy\SupplierPayment;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        protected InventoryService $inventory,
        protected AuditLogService $auditLog,
    ) {}

    public function createPurchase(array $header, array $items, User $actor, bool $confirmImmediately = false): Purchase
    {
        return DB::transaction(function () use ($header, $items, $actor, $confirmImmediately) {
            $tenantId = (int) $header['tenant_id'];
            $supplierId = (int) $header['supplier_id'];

            $duplicate = Purchase::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('supplier_id', $supplierId)
                ->where('supplier_invoice_number', trim($header['supplier_invoice_number']))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'supplier_invoice_number' => 'Duplicate supplier invoice number for this supplier.',
                ]);
            }

            $purchaseNumber = 'PUR-'.now()->format('Ymd').'-'.str_pad(
                (string) (Purchase::withoutGlobalScopes()->where('tenant_id', $tenantId)->withTrashed()->count() + 1),
                4,
                '0',
                STR_PAD_LEFT
            );

            $subtotal = 0;
            $discountTotal = 0;
            $taxTotal = 0;
            $preparedItems = [];

            foreach ($items as $row) {
                $medicine = Medicine::withoutGlobalScopes()->where('tenant_id', $tenantId)->findOrFail($row['medicine_id']);
                $qty = max(1, (int) $row['quantity']);
                $freeQty = max(0, (int) ($row['free_quantity'] ?? 0));
                $price = (float) $row['purchase_price'];
                $discPct = max(0, min(100, (float) ($row['discount_percent'] ?? 0)));
                $gstRate = isset($row['gst_rate']) && $row['gst_rate'] !== '' ? (float) $row['gst_rate'] : (float) $medicine->gst_rate;

                $lineSub = $qty * $price;
                $lineDisc = round($lineSub * ($discPct / 100), 2);
                $taxable = $lineSub - $lineDisc;
                $lineTax = round($taxable * ($gstRate / 100), 2);
                $lineTotal = round($taxable + $lineTax, 2);

                $subtotal += $lineSub;
                $discountTotal += $lineDisc;
                $taxTotal += $lineTax;

                $preparedItems[] = [
                    'medicine_id' => $medicine->id,
                    'batch_number' => strtoupper(trim($row['batch_number'])),
                    'manufacturing_date' => $row['manufacturing_date'] ?? null,
                    'expiry_date' => $row['expiry_date'],
                    'quantity' => $qty,
                    'free_quantity' => $freeQty,
                    'purchase_price' => $price,
                    'mrp' => (float) ($row['mrp'] ?? $medicine->mrp),
                    'selling_price' => (float) ($row['selling_price'] ?? $medicine->selling_price),
                    'discount_percent' => $discPct,
                    'discount_amount' => $lineDisc,
                    'gst_rate' => $gstRate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            $additionalCharges = max(0, (float) ($header['additional_charges'] ?? 0));
            $grandTotal = round(($subtotal - $discountTotal) + $taxTotal + $additionalCharges, 2);

            $purchase = Purchase::create([
                'tenant_id' => $tenantId,
                'branch_id' => (int) $header['branch_id'],
                'supplier_id' => $supplierId,
                'purchase_order_id' => $header['purchase_order_id'] ?? null,
                'purchase_number' => $purchaseNumber,
                'supplier_invoice_number' => trim($header['supplier_invoice_number']),
                'invoice_date' => $header['invoice_date'],
                'received_date' => $header['received_date'] ?? $header['invoice_date'],
                'status' => 'draft',
                'subtotal' => round($subtotal, 2),
                'discount_amount' => round($discountTotal, 2),
                'tax_amount' => round($taxTotal, 2),
                'additional_charges' => round($additionalCharges, 2),
                'grand_total' => $grandTotal,
                'paid_amount' => 0,
                'due_amount' => $grandTotal,
                'payment_status' => 'unpaid',
                'notes' => $header['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($preparedItems as $pItem) {
                $purchase->items()->create($pItem);
            }

            if ($confirmImmediately) {
                $purchase = $this->confirmPurchase($purchase, $actor);
            }

            $initialPayment = (float) ($header['initial_paid_amount'] ?? 0);
            if ($initialPayment > 0 && $purchase->status === 'confirmed') {
                $this->recordSupplierPayment(
                    supplier: $purchase->supplier,
                    amount: min($initialPayment, (float) $purchase->due_amount),
                    paymentMethod: $header['payment_method'] ?? 'bank_transfer',
                    actor: $actor,
                    purchase: $purchase,
                    referenceNumber: $header['payment_reference'] ?? null,
                    notes: 'Initial payment at purchase receipt.'
                );
            }

            return $purchase->fresh(['items', 'supplier', 'payments']);
        });
    }

    /**
     * Atomically updates batch stock and supplier ledger when a purchase receipt is confirmed.
     */
    public function confirmPurchase(Purchase $purchase, User $actor): Purchase
    {
        return DB::transaction(function () use ($purchase, $actor) {
            $locked = Purchase::withoutGlobalScopes()->with('items')->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'confirmed') {
                return $locked;
            }
            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Cancelled purchases cannot be confirmed.']);
            }

            foreach ($locked->items as $item) {
                $totalReceived = (int) $item->quantity + (int) $item->free_quantity;

                $batch = MedicineBatch::withoutGlobalScopes()->firstOrCreate(
                    [
                        'tenant_id' => $locked->tenant_id,
                        'branch_id' => $locked->branch_id,
                        'medicine_id' => $item->medicine_id,
                        'batch_number' => $item->batch_number,
                    ],
                    [
                        'supplier_id' => $locked->supplier_id,
                        'purchase_id' => $locked->id,
                        'manufacturing_date' => $item->manufacturing_date,
                        'expiry_date' => $item->expiry_date,
                        'purchase_quantity' => 0,
                        'available_quantity' => 0,
                        'purchase_price' => $item->purchase_price,
                        'mrp' => $item->mrp,
                        'selling_price' => $item->selling_price,
                        'gst_rate' => $item->gst_rate,
                        'batch_barcode' => $item->batch_number,
                        'status' => 'active',
                    ]
                );

                $batch->increment('purchase_quantity', $totalReceived);
                $batch->update([
                    'purchase_price' => $item->purchase_price,
                    'mrp' => $item->mrp,
                    'selling_price' => $item->selling_price,
                    'expiry_date' => $item->expiry_date,
                ]);

                $this->inventory->addBatchStock(
                    $batch,
                    $totalReceived,
                    'purchase',
                    Purchase::class,
                    $locked->id,
                    "Purchase receipt {$locked->purchase_number} (Inv: {$locked->supplier_invoice_number})",
                    $actor->id
                );

                $item->update(['batch_id' => $batch->id]);
            }

            $supplier = Supplier::withoutGlobalScopes()->whereKey($locked->supplier_id)->lockForUpdate()->firstOrFail();
            $supplier->increment('current_balance', (float) $locked->grand_total);

            $locked->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            if ($locked->purchase_order_id) {
                $locked->purchaseOrder?->update(['status' => 'received']);
            }

            $this->auditLog->log(
                'pharmacy.purchase_confirmed',
                'pharmacy_purchases',
                "Confirmed purchase {$locked->purchase_number} totaling ₹{$locked->grand_total}.",
                $locked,
                null,
                ['grand_total' => $locked->grand_total, 'supplier_id' => $locked->supplier_id],
                (int) $locked->tenant_id
            );

            return $locked->fresh();
        });
    }

    public function recordSupplierPayment(
        Supplier $supplier,
        float $amount,
        string $paymentMethod,
        User $actor,
        ?Purchase $purchase = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
    ): SupplierPayment {
        return DB::transaction(function () use ($supplier, $amount, $paymentMethod, $actor, $purchase, $referenceNumber, $notes) {
            $lockedSupplier = Supplier::withoutGlobalScopes()->whereKey($supplier->id)->lockForUpdate()->firstOrFail();

            $receiptNumber = 'SPY-'.now()->format('Ymd').'-'.str_pad(
                (string) (SupplierPayment::withoutGlobalScopes()->where('tenant_id', $lockedSupplier->tenant_id)->count() + 1),
                4,
                '0',
                STR_PAD_LEFT
            );

            $payment = SupplierPayment::create([
                'tenant_id' => $lockedSupplier->tenant_id,
                'branch_id' => $purchase?->branch_id,
                'supplier_id' => $lockedSupplier->id,
                'purchase_id' => $purchase?->id,
                'receipt_number' => $receiptNumber,
                'payment_date' => now()->toDateString(),
                'amount' => round($amount, 2),
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber,
                'notes' => $notes,
                'paid_by' => $actor->id,
            ]);

            $lockedSupplier->decrement('current_balance', round($amount, 2));

            if ($purchase) {
                $lockedPurchase = Purchase::withoutGlobalScopes()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();
                $newPaid = round((float) $lockedPurchase->paid_amount + $amount, 2);
                $newDue = max(0, round((float) $lockedPurchase->grand_total - $newPaid, 2));
                $payStatus = $newDue <= 0.01 ? 'paid' : 'partial';

                $lockedPurchase->update([
                    'paid_amount' => $newPaid,
                    'due_amount' => $newDue,
                    'payment_status' => $payStatus,
                ]);
            }

            $this->auditLog->log(
                'pharmacy.supplier_payment',
                'pharmacy_suppliers',
                "Paid ₹{$amount} to {$lockedSupplier->name} ({$receiptNumber}).",
                $payment,
                null,
                ['amount' => $amount, 'method' => $paymentMethod],
                (int) $lockedSupplier->tenant_id
            );

            return $payment;
        });
    }

    public function createPurchaseReturn(
        MedicineBatch $batch,
        Supplier $supplier,
        int $quantity,
        string $reason,
        User $actor,
        ?Purchase $purchase = null,
        ?string $notes = null,
    ): PurchaseReturn {
        return DB::transaction(function () use ($batch, $supplier, $quantity, $reason, $actor, $purchase, $notes) {
            $lockedBatch = $this->inventory->deductBatch(
                $batch,
                $quantity,
                'purchase_return',
                PurchaseReturn::class,
                null,
                "Purchase return: {$reason}",
                $actor->id,
                allowExpired: true
            );

            $unitPrice = (float) $lockedBatch->purchase_price;
            $subtotal = $unitPrice * $quantity;
            $taxAmount = round($subtotal * ((float) $lockedBatch->gst_rate / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $returnNumber = 'PRN-'.now()->format('Ymd').'-'.str_pad(
                (string) (PurchaseReturn::withoutGlobalScopes()->where('tenant_id', $lockedBatch->tenant_id)->count() + 1),
                4,
                '0',
                STR_PAD_LEFT
            );

            $return = PurchaseReturn::create([
                'tenant_id' => $lockedBatch->tenant_id,
                'branch_id' => $lockedBatch->branch_id,
                'purchase_id' => $purchase?->id ?? $lockedBatch->purchase_id,
                'supplier_id' => $supplier->id,
                'batch_id' => $lockedBatch->id,
                'medicine_id' => $lockedBatch->medicine_id,
                'return_number' => $returnNumber,
                'return_date' => now()->toDateString(),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'reason' => $reason,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);

            $supplier->decrement('current_balance', $totalAmount);

            $this->auditLog->log(
                'pharmacy.purchase_return',
                'pharmacy_returns',
                "Purchase return {$returnNumber} for {$quantity} unit(s) of batch {$lockedBatch->batch_number}.",
                $return,
                null,
                ['total_amount' => $totalAmount, 'reason' => $reason],
                (int) $lockedBatch->tenant_id
            );

            return $return;
        });
    }
}
