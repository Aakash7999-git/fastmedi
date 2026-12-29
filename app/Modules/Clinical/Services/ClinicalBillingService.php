<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\ClinicPayment;
use App\Modules\Clinical\Models\ClinicProfile;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;

class ClinicalBillingService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    public function createInvoice(array $header, array $items, User $actor): ClinicInvoice
    {
        return DB::transaction(function () use ($header, $items, $actor) {
            $tenantId = (int) $header['tenant_id'];
            $profile = ClinicProfile::forTenant($tenantId);
            $lockedProfile = ClinicProfile::withoutGlobalScopes()->whereKey($profile->id)->lockForUpdate()->first();

            $invoiceNumber = $lockedProfile->invoice_prefix.now()->format('ym').'-'.$lockedProfile->next_invoice_number;
            $lockedProfile->increment('next_invoice_number');

            $subtotal = 0;
            $taxTotal = 0;
            $prepared = [];

            foreach ($items as $row) {
                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $price = max(0, (float) $row['unit_price']);
                $taxRate = max(0, min(28, (float) ($row['tax_rate'] ?? 0)));
                $lineSub = $qty * $price;
                $lineTax = round($lineSub * ($taxRate / 100), 2);
                $lineTotal = round($lineSub + $lineTax, 2);
                $subtotal += $lineSub;
                $taxTotal += $lineTax;
                $prepared[] = [
                    'category' => $row['category'] ?? 'consultation',
                    'description' => $row['description'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            $discount = max(0, (float) ($header['discount_amount'] ?? 0));
            $grandTotal = max(0, round(($subtotal - $discount) + $taxTotal, 2));

            $invoice = ClinicInvoice::create([
                'tenant_id' => $tenantId,
                'branch_id' => (int) $header['branch_id'],
                'patient_id' => (int) $header['patient_id'],
                'doctor_id' => $header['doctor_id'] ?? null,
                'appointment_id' => $header['appointment_id'] ?? null,
                'admission_id' => $header['admission_id'] ?? null,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $header['invoice_date'] ?? now()->toDateString(),
                'subtotal' => round($subtotal, 2),
                'discount_amount' => round($discount, 2),
                'tax_amount' => round($taxTotal, 2),
                'grand_total' => $grandTotal,
                'paid_amount' => 0,
                'due_amount' => $grandTotal,
                'payment_status' => 'unpaid',
                'notes' => $header['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($prepared as $item) {
                $invoice->items()->create($item);
            }

            $initialPay = (float) ($header['paid_amount'] ?? 0);
            if ($initialPay > 0) {
                $this->recordPayment($invoice, min($initialPay, $grandTotal), $header['payment_method'] ?? 'cash', $actor, $header['reference_number'] ?? null);
            }

            $this->auditLog->log('clinical.invoice_created', 'clinical_billing', "Generated invoice {$invoiceNumber} (₹{$grandTotal}).", $invoice, null, null, $tenantId);

            return $invoice->fresh(['items', 'payments', 'patient', 'doctor']);
        });
    }

    public function recordPayment(ClinicInvoice $invoice, float $amount, string $method, User $actor, ?string $reference = null): ClinicPayment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $actor, $reference) {
            $locked = ClinicInvoice::withoutGlobalScopes()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $seq = ClinicPayment::withoutGlobalScopes()->where('tenant_id', $locked->tenant_id)->count() + 1;
            $receiptNo = 'RCP-'.now()->format('ym').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $payment = ClinicPayment::create([
                'tenant_id' => $locked->tenant_id,
                'clinic_invoice_id' => $locked->id,
                'patient_id' => $locked->patient_id,
                'receipt_number' => $receiptNo,
                'amount' => round($amount, 2),
                'payment_method' => $method,
                'reference_number' => $reference,
                'paid_at' => now(),
                'received_by' => $actor->id,
            ]);

            $delta = $method === 'refund' ? -abs($amount) : abs($amount);
            $newPaid = max(0, round((float) $locked->paid_amount + $delta, 2));
            $newDue = max(0, round((float) $locked->grand_total - $newPaid, 2));
            $status = $method === 'refund' && $newPaid <= 0 ? 'refunded' : ($newDue <= 0.01 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid'));

            $locked->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_status' => $status,
            ]);

            return $payment;
        });
    }
}
