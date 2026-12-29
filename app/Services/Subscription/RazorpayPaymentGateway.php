<?php

namespace App\Services\Subscription;

use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;

/**
 * Razorpay gateway architecture scaffold for future live integration.
 * No API secrets are hardcoded; credentials are loaded strictly from config/env.
 */
class RazorpayPaymentGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'razorpay';
    }

    public function isConfigured(): bool
    {
        return (bool) config('fastmedi.payments.razorpay.enabled')
            && ! empty(config('fastmedi.payments.razorpay.key_id'))
            && ! empty(config('fastmedi.payments.razorpay.key_secret'));
    }

    public function initiate(Tenant $tenant, SubscriptionPlan $plan, SubscriptionPayment $payment): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Razorpay is not configured. Set RAZORPAY_ENABLED, RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env.');
        }

        // Future phase: call Razorpay Orders API (amount in paise) using Laravel HTTP client.
        return [
            'order_id' => null,
            'status' => 'pending',
            'redirect_url' => null,
            'payload' => [
                'amount_paise' => (int) round(((float) $payment->total_amount) * 100),
                'currency' => $payment->currency,
                'receipt' => $payment->invoice_number,
                'notes' => [
                    'tenant_code' => $tenant->code,
                    'plan_code' => $plan->code,
                ],
            ],
        ];
    }

    public function verify(array $payload): bool
    {
        $secret = (string) config('fastmedi.payments.razorpay.key_secret');
        if ($secret === '' || empty($payload['razorpay_order_id']) || empty($payload['razorpay_payment_id']) || empty($payload['razorpay_signature'])) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload['razorpay_order_id'].'|'.$payload['razorpay_payment_id'], $secret);

        return hash_equals($expected, (string) $payload['razorpay_signature']);
    }
}
