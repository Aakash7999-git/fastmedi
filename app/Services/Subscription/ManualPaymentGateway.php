<?php

namespace App\Services\Subscription;

use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;

class ManualPaymentGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'manual';
    }

    public function initiate(Tenant $tenant, SubscriptionPlan $plan, SubscriptionPayment $payment): array
    {
        return [
            'order_id' => $payment->invoice_number,
            'status' => 'submitted',
            'redirect_url' => null,
            'payload' => [
                'mode' => 'manual_approval',
                'reference' => $payment->reference_number,
                'method' => $payment->payment_method,
            ],
        ];
    }

    public function verify(array $payload): bool
    {
        return ! empty($payload['approved_by_super_admin']);
    }
}
