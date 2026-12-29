<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Notifications\SystemAlertNotification;
use Illuminate\Console\Command;

class SendRenewalReminders extends Command
{
    protected $signature = 'subscriptions:send-renewal-reminders';

    protected $description = 'Send renewal reminder notifications to businesses with upcoming subscription expiries.';

    public function handle(): int
    {
        $reminderDays = config('fastmedi.renewal_reminder_days', [14, 7, 3, 1]);
        $sent = 0;

        foreach ($reminderDays as $days) {
            $targetDate = now()->addDays($days)->toDateString();

            $subscriptions = Subscription::withoutGlobalScopes()
                ->with(['tenant.owner', 'plan'])
                ->where('is_current', true)
                ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::TRIALING->value])
                ->whereDate('ends_at', $targetDate)
                ->where(function ($q) {
                    $q->whereNull('last_reminded_at')
                        ->orWhereDate('last_reminded_at', '<', now()->toDateString());
                })
                ->get();

            foreach ($subscriptions as $subscription) {
                $owner = $subscription->tenant?->owner;
                if (! $owner) {
                    continue;
                }

                $owner->notify(new SystemAlertNotification(
                    title: "Subscription Renewal in {$days} Day".($days > 1 ? 's' : ''),
                    message: "Your {$subscription->plan?->name} plan for {$subscription->tenant->name} expires on {$subscription->ends_at->format('d M Y')}.",
                    actionUrl: route('owner.subscription.index'),
                    category: 'subscription',
                    tenantId: $subscription->tenant_id,
                ));

                $subscription->update(['last_reminded_at' => now()]);
                $sent++;
            }
        }

        $this->info("Sent {$sent} renewal reminder(s).");

        return self::SUCCESS;
    }
}
