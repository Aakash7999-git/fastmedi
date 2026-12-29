<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class HospitalProfile extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'cea_license_number', 'nabh_number', 'bmw_authorization_number',
        'total_bed_capacity', 'admission_prefix', 'next_admission_number',
        'emergency_contact', 'visiting_hours',
    ];

    protected function casts(): array
    {
        return ['visiting_hours' => 'array'];
    }

    public static function forTenant(int $tenantId): static
    {
        return static::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId],
            ['admission_prefix' => 'IPD-', 'next_admission_number' => 1001]
        );
    }
}
