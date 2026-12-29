<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case TRIALING = 'trialing';
    case ACTIVE = 'active';
    case PAST_DUE = 'past_due';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';
    case PENDING_PAYMENT = 'pending_payment';

    public function label(): string
    {
        return match ($this) {
            self::TRIALING => 'Free Trial',
            self::ACTIVE => 'Active',
            self::PAST_DUE => 'Past Due',
            self::EXPIRED => 'Expired',
            self::CANCELLED => 'Cancelled',
            self::PENDING_PAYMENT => 'Pending Payment',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::TRIALING => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::ACTIVE => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::PAST_DUE => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::EXPIRED => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::CANCELLED => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            self::PENDING_PAYMENT => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        };
    }

    public function isUsable(): bool
    {
        return in_array($this, [self::TRIALING, self::ACTIVE, self::PAST_DUE], true);
    }
}
