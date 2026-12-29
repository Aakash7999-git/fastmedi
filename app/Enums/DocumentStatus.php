<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case PENDING = 'pending';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending Review',
            self::VERIFIED => 'Verified',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::VERIFIED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::REJECTED => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
