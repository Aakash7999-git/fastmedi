<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case PAID = 'paid';
    case REJECTED = 'rejected';
    case FAILED = 'failed';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::SUBMITTED => 'Awaiting Approval',
            self::APPROVED => 'Approved',
            self::PAID => 'Paid',
            self::REJECTED => 'Rejected',
            self::FAILED => 'Failed',
            self::REFUNDED => 'Refunded',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::SUBMITTED => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::APPROVED, self::PAID => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::REJECTED, self::FAILED => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::REFUNDED => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
