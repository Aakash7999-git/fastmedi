<?php

namespace App\Console\Commands;

use App\Services\Subscription\SubscriptionService;
use Illuminate\Console\Command;

class CheckSubscriptionExpiries extends Command
{
    protected $signature = 'subscriptions:check-expiries';

    protected $description = 'Mark overdue active or trialing subscriptions as expired.';

    public function handle(SubscriptionService $service): int
    {
        $count = $service->expireOverdueSubscriptions();
        $this->info("Marked {$count} subscription(s) as expired.");

        return self::SUCCESS;
    }
}
