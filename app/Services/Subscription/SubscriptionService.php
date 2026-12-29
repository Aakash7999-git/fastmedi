<?php

namespace App\Services\Subscription;

use App\Enums\BillingCycle;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Storage\TenantFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(
        protected AuditLogService $auditLog,
        protected ManualPaymentGateway $manualGateway,
        protected TenantFileService $fileService,
    ) {}

    public function activatePlan(
        Tenant $tenant,
        SubscriptionPlan $plan,
        BillingCycle $cycle,
        ?User $actor = null,
        SubscriptionStatus $status = SubscriptionStatus::ACTIVE,
        ?int $customDays = null,
        ?string $notes = null,
    ): Subscription {
        return DB::transaction(function () use ($tenant, $plan, $cycle, $actor, $status, $customDays, $notes) {
            Subscription::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $startsAt = now();
            $endsAt = $customDays !== null
                ? $startsAt->copy()->addDays($customDays)
                : ($status === SubscriptionStatus::TRIALING
                    ? $startsAt->copy()->addDays(max(1, $plan->trial_days))
                    : $startsAt->copy()->addMonths($cycle->months()));

            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'status' => $status,
                'amount' => $status === SubscriptionStatus::TRIALING ? 0 : $plan->priceForCycle($cycle->value),
                'currency' => $plan->currency ?? 'INR',
                'starts_at' => $startsAt,
                'trial_ends_at' => $status === SubscriptionStatus::TRIALING ? $endsAt : null,
                'ends_at' => $endsAt,
                'is_current' => true,
                'notes' => $notes,
                'created_by' => $actor?->id,
            ]);

            $this->auditLog->log(
                event: 'subscription.activated',
                module: 'subscriptions',
                description: "Subscription plan '{$plan->name}' ({$cycle->value}) set to {$status->value} for {$tenant->name}.",
                auditable: $subscription,
                newValues: [
                    'plan' => $plan->code,
                    'billing_cycle' => $cycle->value,
                    'status' => $status->value,
                    'ends_at' => $endsAt->toDateTimeString(),
                ],
                tenantId: $tenant->id
            );

            return $subscription;
        });
    }

    public function submitManualPayment(
        Tenant $tenant,
        SubscriptionPlan $plan,
        BillingCycle $cycle,
        string $paymentMethod,
        string $referenceNumber,
        User $submittedBy,
        ?string $notes = null,
        ?UploadedFile $proofFile = null,
    ): SubscriptionPayment {
        return DB::transaction(function () use ($tenant, $plan, $cycle, $paymentMethod, $referenceNumber, $submittedBy, $notes, $proofFile) {
            $subtotal = $plan->priceForCycle($cycle->value);
            $taxRate = (float) PlatformSetting::getValue('platform_gst_rate', 18);
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $proofPath = $proofFile
                ? $this->fileService->storePrivateDocument($proofFile, $tenant, 'payment-proofs')
                : null;

            $payment = SubscriptionPayment::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $tenant->currentSubscription?->id,
                'subscription_plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan->currency ?? 'INR',
                'gateway' => 'manual',
                'payment_method' => $paymentMethod,
                'reference_number' => trim($referenceNumber),
                'proof_file_path' => $proofPath,
                'status' => PaymentStatus::SUBMITTED,
                'notes' => $notes,
                'submitted_by' => $submittedBy->id,
                'paid_at' => now(),
            ]);

            $result = $this->manualGateway->initiate($tenant, $plan, $payment);
            $payment->update([
                'gateway_order_id' => $result['order_id'],
                'gateway_payload' => $result['payload'],
            ]);

            $this->auditLog->log(
                event: 'payment.submitted',
                module: 'payments',
                description: "Manual payment {$payment->invoice_number} submitted for {$plan->name} ({$tenant->name}).",
                auditable: $payment,
                newValues: ['total_amount' => $totalAmount, 'reference' => $referenceNumber],
                tenantId: $tenant->id
            );

            return $payment;
        });
    }

    public function approvePayment(SubscriptionPayment $payment, User $approver): Subscription
    {
        return DB::transaction(function () use ($payment, $approver) {
            $tenant = Tenant::withoutGlobalScopes()->findOrFail($payment->tenant_id);
            $plan = SubscriptionPlan::findOrFail($payment->subscription_plan_id);

            $subscription = $this->activatePlan(
                tenant: $tenant,
                plan: $plan,
                cycle: $payment->billing_cycle,
                actor: $approver,
                status: SubscriptionStatus::ACTIVE,
                notes: "Activated via approved manual payment {$payment->invoice_number}."
            );

            $payment->update([
                'subscription_id' => $subscription->id,
                'status' => PaymentStatus::PAID,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->auditLog->log(
                event: 'payment.approved',
                module: 'payments',
                description: "Payment {$payment->invoice_number} approved and {$plan->name} activated for {$tenant->name}.",
                auditable: $payment,
                newValues: ['status' => PaymentStatus::PAID->value],
                tenantId: $tenant->id
            );

            return $subscription;
        });
    }

    public function rejectPayment(SubscriptionPayment $payment, User $reviewer, string $reason): void
    {
        $payment->update([
            'status' => PaymentStatus::REJECTED,
            'rejection_reason' => $reason,
            'approved_by' => $reviewer->id,
            'approved_at' => now(),
        ]);

        $this->auditLog->log(
            event: 'payment.rejected',
            module: 'payments',
            description: "Payment {$payment->invoice_number} rejected.",
            auditable: $payment,
            newValues: ['status' => PaymentStatus::REJECTED->value, 'reason' => $reason],
            tenantId: $payment->tenant_id
        );
    }

    public function expireOverdueSubscriptions(): int
    {
        $overdue = Subscription::withoutGlobalScopes()
            ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::TRIALING->value, SubscriptionStatus::PAST_DUE->value])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->get();

        foreach ($overdue as $subscription) {
            $subscription->update(['status' => SubscriptionStatus::EXPIRED]);

            $this->auditLog->log(
                event: 'subscription.expired',
                module: 'subscriptions',
                description: "Subscription #{$subscription->id} marked expired automatically.",
                auditable: $subscription,
                newValues: ['status' => SubscriptionStatus::EXPIRED->value],
                tenantId: $subscription->tenant_id
            );
        }

        return $overdue->count();
    }

    public function canAddUser(Tenant $tenant): bool
    {
        $limit = $tenant->effectiveUserLimit();
        if ($limit < 0) {
            return true;
        }

        $current = $tenant->users()->wherePivot('status', 'active')->count();

        return $current < $limit;
    }

    public function canAddBranch(Tenant $tenant): bool
    {
        $limit = $tenant->effectiveBranchLimit();
        if ($limit < 0) {
            return true;
        }

        $current = $tenant->branches()->count();

        return $current < $limit;
    }
}
