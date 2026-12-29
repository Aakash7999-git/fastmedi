<?php

namespace App\Policies;

use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Tenant\TenantContext;

class SubscriptionPaymentPolicy
{
    public function view(User $user, SubscriptionPayment $payment): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null
            && (int) $payment->tenant_id === $tenantId
            && $user->hasPermission('payments.view');
    }

    public function approve(User $user, SubscriptionPayment $payment): bool
    {
        return $user->is_super_admin;
    }
}
