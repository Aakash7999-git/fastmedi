<?php

namespace App\Enums;

enum TenantStatus: string
{
    case PENDING_VERIFICATION = 'pending_verification';
    case PENDING_APPROVAL = 'pending_approval';
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_VERIFICATION => 'Pending Verification',
            self::PENDING_APPROVAL => 'Pending Approval',
            self::ACTIVE => 'Active',
            self::SUSPENDED => 'Suspended',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING_VERIFICATION => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::PENDING_APPROVAL => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::ACTIVE => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::SUSPENDED => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::REJECTED => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
