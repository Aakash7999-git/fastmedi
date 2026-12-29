<?php

namespace App\Services\Pharmacy;

use App\Models\Pharmacy\CashRegister;
use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\SaleItem;
use App\Models\Pharmacy\SalePayment;
use App\Models\Pharmacy\SalesReturn;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosBillingService
{
    public function __construct(
        protected InventoryService $inventory,
        protected AuditLogService $auditLog,
    ) {}

    /**
     * Thread-safe, idempotent POS billing with FEFO auto-allocation and expired-stock blocking.
     */
    public function createSale(array $payload, User $actor): Sale
    {
        $tenantId = (int) $payload['tenant_id'];
        $branchId = (int) $payload['branch_id'];
        $idempotencyKey = ! empty($payload['idempotency_key']) ? trim($payload['idempotency_key']) : null;

        // Prevent duplicate invoices on repeated submissions.
        if ($idempotencyKey) {
            $existing = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing->load(['items', 'payments', 'customer']);
            }
        }

        return DB::transaction(function () use ($payload, $actor, $tenantId, $branchId, $idempotencyKey) {
            $settings = PharmacySetting::forTenant($tenantId);
            $customer = ! empty($payload['customer_id'])
                ? Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->lockForUpdate()->find($payload['customer_id'])
                : null;

            $openRegister = CashRegister::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->latest('opened_at')
                ->first();

            $subtotal = 0;
            $discountTotal = 0;
            $taxTotal = 0;
            $costTotal = 0;
            $requiresRx = false;
            $allocatedLines = [];

            foreach ($payload['items'] as $row) {
                $medicine = Medicine::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->findOrFail($row['medicine_id']);

                if ($medicine->requiresPrescription()) {
                    $requiresRx = true;
                }

                $qty = max(1, (int) $row['quantity']);
                $discPct = max(0, min(100, (float) ($row['discount_percent'] ?? 0)));

                if (! empty($row['batch_id'])) {
                    $batch = MedicineBatch::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('branch_id', $branchId)
                        ->where('medicine_id', $medicine->id)
                        ->lockForUpdate()
                        ->findOrFail($row['batch_id']);

                    if ($batch->isExpired()) {
                        throw ValidationException::withMessages([
                            'items' => "Cannot dispense EXPIRED batch {$batch->batch_number} of {$medicine->name} (expired {$batch->expiry_date->format('d M Y')}).",
                        ]);
                    }

                    $batchAllocations = [['batch' => $batch, 'quantity' => $qty]];
                } else {
                    $batchAllocations = $this->inventory->allocateFefo($tenantId, $branchId, $medicine->id, $qty);
                }

                foreach ($batchAllocations as $alloc) {
                    /** @var MedicineBatch $batch */
                    $batch = $alloc['batch'];
                    $allocQty = $alloc['quantity'];

                    $unitPrice = isset($row['unit_price']) && $row['unit_price'] !== ''
                        ? (float) $row['unit_price']
                        : (float) ($batch->selling_price > 0 ? $batch->selling_price : $medicine->selling_price);
                    $gstRate = (float) ($batch->gst_rate ?? $medicine->gst_rate);

                    $lineGross = $allocQty * $unitPrice;
                    $lineDisc = round($lineGross * ($discPct / 100), 2);
                    $afterDisc = $lineGross - $lineDisc;

                    if ($settings->prices_include_gst && $gstRate > 0) {
                        $taxable = $afterDisc / (1 + ($gstRate / 100));
                        $lineTax = round($afterDisc - $taxable, 2);
                        $lineTotal = round($afterDisc, 2);
                    } else {
                        $lineTax = round($afterDisc * ($gstRate / 100), 2);
                        $lineTotal = round($afterDisc + $lineTax, 2);
                    }

                    $lineCost = round($allocQty * (float) $batch->purchase_price, 2);

                    $subtotal += $lineGross;
                    $discountTotal += $lineDisc;
                    $taxTotal += $lineTax;
                    $costTotal += $lineCost;

                    $allocatedLines[] = [
                        'medicine' => $medicine,
                        'batch' => $batch,
                        'quantity' => $allocQty,
                        'unit_price' => $unitPrice,
                        'mrp' => (float) $batch->mrp,
                        'cost_price' => (float) $batch->purchase_price,
                        'discount_percent' => $discPct,
                        'discount_amount' => $lineDisc,
                        'gst_rate' => $gstRate,
                        'tax_amount' => $lineTax,
                        'line_total' => $lineTotal,
                    ];
                }
            }

            if ($requiresRx && $settings->require_rx_for_schedule_h) {
                $hasRestricted = collect($allocatedLines)->contains(fn ($l) => $l['medicine']->is_restricted);
                if ($hasRestricted && empty($payload['prescribing_doctor']) && empty($payload['prescription_reference'])) {
                    throw ValidationException::withMessages([
                        'prescription_reference' => 'Restricted Schedule H / H1 / X medicine requires prescribing doctor name or prescription reference.',
                    ]);
                }
            }

            $extraDiscount = max(0, (float) ($payload['extra_discount'] ?? 0));
            $discountTotal += $extraDiscount;

            $rawTotal = ($settings->prices_include_gst ? ($subtotal - $discountTotal) : (($subtotal - $discountTotal) + $taxTotal));
            $grandTotal = max(0, round($rawTotal, 0));
            $roundOff = round($grandTotal - $rawTotal, 2);

            // Process split / single payments
            $paymentsInput = $payload['payments'] ?? [];
            $paidAmount = 0;
            $creditAmount = 0;
            $validPayments = [];

            foreach ($paymentsInput as $pay) {
                $amt = max(0, (float) ($pay['amount'] ?? 0));
                if ($amt <= 0) {
                    continue;
                }
                $method = $pay['method'] ?? 'cash';
                $validPayments[] = [
                    'method' => $method,
                    'amount' => round($amt, 2),
                    'reference_number' => $pay['reference_number'] ?? null,
                ];
                if ($method === 'credit') {
                    $creditAmount += $amt;
                } else {
                    $paidAmount += $amt;
                }
            }

            // If no explicit split rows provided, treat entire bill as paid via payment_method or credit.
            if (empty($validPayments)) {
                $defaultMethod = $payload['payment_method'] ?? 'cash';
                if ($defaultMethod === 'credit') {
                    $creditAmount = $grandTotal;
                } else {
                    $paidAmount = $grandTotal;
                }
                $validPayments[] = [
                    'method' => $defaultMethod,
                    'amount' => $grandTotal,
                    'reference_number' => $payload['payment_reference'] ?? null,
                ];
            }

            $dueAmount = max(0, round($grandTotal - $paidAmount, 2));
            if ($dueAmount > 0 && ! $customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Please select a registered customer for credit or partial-payment invoices.',
                ]);
            }

            $paymentStatus = $dueAmount <= 0.01 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'credit');

            // Generate sequential tenant invoice number safely with row lock.
            $lockedSetting = PharmacySetting::withoutGlobalScopes()->whereKey($settings->id)->lockForUpdate()->first();
            $invoiceNumber = $lockedSetting->invoice_prefix.now()->format('ym').'-'.$lockedSetting->next_invoice_number;
            $lockedSetting->increment('next_invoice_number');

            $loyaltyPoints = ($customer && $settings->loyalty_enabled)
                ? (int) floor(($grandTotal / 100) * (float) $settings->loyalty_points_per_100)
                : 0;

            $sale = Sale::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                'cash_register_id' => $openRegister?->id,
                'invoice_number' => $invoiceNumber,
                'idempotency_key' => $idempotencyKey,
                'sale_date' => $payload['sale_date'] ?? now()->toDateString(),
                'customer_name' => $customer?->name ?? ($payload['customer_name'] ?? 'Walk-in Customer'),
                'customer_mobile' => $customer?->mobile ?? ($payload['customer_mobile'] ?? null),
                'prescribing_doctor' => $payload['prescribing_doctor'] ?? null,
                'prescription_reference' => $payload['prescription_reference'] ?? null,
                'dispensed_by' => $actor->id,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => round($discountTotal, 2),
                'tax_amount' => round($taxTotal, 2),
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'cost_total' => round($costTotal, 2),
                'paid_amount' => round($paidAmount, 2),
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'status' => 'completed',
                'loyalty_points_earned' => $loyaltyPoints,
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($allocatedLines as $line) {
                $this->inventory->deductBatch(
                    $line['batch'],
                    $line['quantity'],
                    'sale',
                    Sale::class,
                    $sale->id,
                    "POS Sale {$invoiceNumber}",
                    $actor->id
                );

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'medicine_id' => $line['medicine']->id,
                    'batch_id' => $line['batch']->id,
                    'medicine_name' => $line['medicine']->name,
                    'batch_number' => $line['batch']->batch_number,
                    'expiry_date' => $line['batch']->expiry_date,
                    'hsn_code' => $line['medicine']->hsn_code,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'mrp' => $line['mrp'],
                    'cost_price' => $line['cost_price'],
                    'discount_percent' => $line['discount_percent'],
                    'discount_amount' => $line['discount_amount'],
                    'gst_rate' => $line['gst_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'line_total' => $line['line_total'],
                ]);
            }

            foreach ($validPayments as $vp) {
                if ($vp['method'] === 'credit') {
                    continue;
                }
                SalePayment::create([
                    'tenant_id' => $tenantId,
                    'sale_id' => $sale->id,
                    'customer_id' => $customer?->id,
                    'payment_method' => $vp['method'],
                    'amount' => $vp['amount'],
                    'reference_number' => $vp['reference_number'],
                    'paid_at' => now(),
                    'received_by' => $actor->id,
                ]);

                if ($openRegister) {
                    match ($vp['method']) {
                        'cash' => $openRegister->increment('expected_cash', $vp['amount']),
                        'upi' => $openRegister->increment('upi_total', $vp['amount']),
                        'card' => $openRegister->increment('card_total', $vp['amount']),
                        default => null,
                    };
                }
            }

            if ($customer) {
                if ($dueAmount > 0) {
                    $customer->increment('current_balance', $dueAmount);
                }
                if ($loyaltyPoints > 0) {
                    $customer->increment('loyalty_points', $loyaltyPoints);
                }
            }

            $this->auditLog->log(
                'pharmacy.sale_created',
                'pharmacy_pos',
                "Generated invoice {$invoiceNumber} totaling ₹{$grandTotal}.",
                $sale,
                null,
                ['grand_total' => $grandTotal, 'payment_status' => $paymentStatus],
                $tenantId
            );

            return $sale->fresh(['items', 'payments', 'customer', 'branch', 'pharmacist']);
        });
    }

    public function cancelSale(Sale $sale, string $reason, User $actor): Sale
    {
        return DB::transaction(function () use ($sale, $reason, $actor) {
            $locked = Sale::withoutGlobalScopes()->with('items')->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled') {
                return $locked;
            }

            foreach ($locked->items as $item) {
                $qtyToRestore = max(0, $item->quantity - $item->returned_quantity);
                if ($qtyToRestore > 0) {
                    $batch = MedicineBatch::withoutGlobalScopes()->find($item->batch_id);
                    if ($batch) {
                        $this->inventory->addBatchStock(
                            $batch,
                            $qtyToRestore,
                            'sales_return',
                            Sale::class,
                            $locked->id,
                            "Cancelled invoice {$locked->invoice_number}: {$reason}",
                            $actor->id
                        );
                    }
                }
            }

            if ($locked->customer_id && (float) $locked->due_amount > 0) {
                Customer::withoutGlobalScopes()->whereKey($locked->customer_id)->decrement('current_balance', (float) $locked->due_amount);
            }

            $locked->update([
                'status' => 'cancelled',
                'payment_status' => 'refunded',
                'cancellation_reason' => $reason,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
            ]);

            $this->auditLog->log(
                'pharmacy.sale_cancelled',
                'pharmacy_sales',
                "Cancelled invoice {$locked->invoice_number}. Reason: {$reason}",
                $locked,
                null,
                ['status' => 'cancelled'],
                (int) $locked->tenant_id
            );

            return $locked->fresh();
        });
    }

    /**
     * Processes partial or full sales return referencing the original sale and batch.
     *
     * @param  array<int, array{sale_item_id: int, quantity: int}>  $returnItems
     */
    public function processSalesReturn(
        Sale $sale,
        array $returnItems,
        string $refundMethod,
        string $reason,
        bool $restock,
        User $actor
    ): SalesReturn {
        return DB::transaction(function () use ($sale, $returnItems, $refundMethod, $reason, $restock, $actor) {
            $lockedSale = Sale::withoutGlobalScopes()->with('items')->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($lockedSale->status === 'cancelled') {
                throw ValidationException::withMessages(['sale_id' => 'Cannot return items from a cancelled invoice.']);
            }

            $subtotal = 0;
            $taxTotal = 0;
            $prepared = [];

            foreach ($returnItems as $row) {
                $qty = (int) ($row['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $saleItem = $lockedSale->items->firstWhere('id', (int) $row['sale_item_id']);
                if (! $saleItem) {
                    throw ValidationException::withMessages(['items' => 'Invalid sale line item referenced.']);
                }

                $returnable = $saleItem->returnableQuantity();
                if ($qty > $returnable) {
                    throw ValidationException::withMessages([
                        'items' => "Return quantity ({$qty}) exceeds returnable quantity ({$returnable}) for {$saleItem->medicine_name}.",
                    ]);
                }

                $unitTax = $saleItem->quantity > 0 ? ((float) $saleItem->tax_amount / $saleItem->quantity) : 0;
                $unitNet = $saleItem->quantity > 0 ? ((float) $saleItem->line_total / $saleItem->quantity) : (float) $saleItem->unit_price;
                $lineTax = round($unitTax * $qty, 2);
                $lineTotal = round($unitNet * $qty, 2);
                $lineSub = round($lineTotal - $lineTax, 2);

                $subtotal += $lineSub;
                $taxTotal += $lineTax;

                $prepared[] = [
                    'sale_item' => $saleItem,
                    'quantity' => $qty,
                    'unit_price' => (float) $saleItem->unit_price,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            if (empty($prepared)) {
                throw ValidationException::withMessages(['items' => 'Select at least one item and quantity to return.']);
            }

            $refundAmount = round($subtotal + $taxTotal, 2);
            $seq = SalesReturn::withoutGlobalScopes()->where('tenant_id', $lockedSale->tenant_id)->count() + 1;
            $returnNumber = 'SRN-'.now()->format('Ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $creditNoteNumber = 'CN-'.now()->format('Ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $return = SalesReturn::create([
                'tenant_id' => $lockedSale->tenant_id,
                'branch_id' => $lockedSale->branch_id,
                'sale_id' => $lockedSale->id,
                'customer_id' => $lockedSale->customer_id,
                'return_number' => $returnNumber,
                'credit_note_number' => $creditNoteNumber,
                'return_date' => now()->toDateString(),
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($taxTotal, 2),
                'refund_amount' => $refundAmount,
                'refund_method' => $refundMethod,
                'reason' => $reason,
                'restock_items' => $restock,
                'processed_by' => $actor->id,
            ]);

            foreach ($prepared as $line) {
                /** @var SaleItem $saleItem */
                $saleItem = $line['sale_item'];
                $saleItem->increment('returned_quantity', $line['quantity']);

                $return->items()->create([
                    'sale_item_id' => $saleItem->id,
                    'medicine_id' => $saleItem->medicine_id,
                    'batch_id' => $saleItem->batch_id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'tax_amount' => $line['tax_amount'],
                    'line_total' => $line['line_total'],
                ]);

                if ($restock) {
                    $batch = MedicineBatch::withoutGlobalScopes()->find($saleItem->batch_id);
                    if ($batch) {
                        $this->inventory->addBatchStock(
                            $batch,
                            $line['quantity'],
                            'sales_return',
                            SalesReturn::class,
                            $return->id,
                            "Sales return {$returnNumber} from {$lockedSale->invoice_number}",
                            $actor->id
                        );
                    }
                }
            }

            if ($lockedSale->customer_id && $refundMethod === 'adjust_due') {
                $customer = Customer::withoutGlobalScopes()->whereKey($lockedSale->customer_id)->lockForUpdate()->first();
                if ($customer) {
                    $customer->update(['current_balance' => max(0, round((float) $customer->current_balance - $refundAmount, 2))]);
                }
                $newDue = max(0, round((float) $lockedSale->due_amount - $refundAmount, 2));
                $lockedSale->update(['due_amount' => $newDue]);
            }

            $freshItems = $lockedSale->items()->get();
            $allReturned = $freshItems->every(fn (SaleItem $i) => $i->returned_quantity >= $i->quantity);
            $lockedSale->update(['status' => $allReturned ? 'returned' : 'partially_returned']);

            $this->auditLog->log(
                'pharmacy.sales_return',
                'pharmacy_returns',
                "Processed sales return {$returnNumber} (₹{$refundAmount}) for invoice {$lockedSale->invoice_number}.",
                $return,
                null,
                ['refund_amount' => $refundAmount, 'restock' => $restock],
                (int) $lockedSale->tenant_id
            );

            return $return->fresh(['items', 'sale', 'customer']);
        });
    }
}
