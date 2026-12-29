<?php

namespace App\Services\Subscription;

use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;

interface PaymentGatewayInterface
{
    public function name(): string;

    /**
     * Prepare an order/payment record for a subscription purchase or renewal.
     *
     * @return array{order_id: ?string, status: string, redirect_url: ?string, payload: array}
     */
    public function initiate(Tenant $tenant, SubscriptionPlan $plan, SubscriptionPayment $payment): array;

    /**
     * Verify a callback or webhook signature (returns true for approved manual records).
     */
    public function verify(array $payload): bool;
}
