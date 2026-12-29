<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ClinicProfile extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'registration_number', 'medical_council', 'default_slot_minutes',
        'default_registration_fee', 'invoice_prefix', 'next_invoice_number',
        'prescription_prefix', 'next_prescription_number', 'holidays',
        'allow_walk_ins', 'allow_online_booking', 'pharmacy_integration_enabled',
        'prescription_footer',
    ];

    protected function casts(): array
    {
        return [
            'holidays' => 'array',
            'default_registration_fee' => 'decimal:2',
            'allow_walk_ins' => 'boolean',
            'allow_online_booking' => 'boolean',
            'pharmacy_integration_enabled' => 'boolean',
        ];
    }

    public static function forTenant(int $tenantId): static
    {
        return static::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'default_slot_minutes' => 15,
                'invoice_prefix' => 'CLN-',
                'next_invoice_number' => 1001,
                'prescription_prefix' => 'RX-',
                'next_prescription_number' => 1001,
                'prescription_footer' => 'Valid only with authorized doctor signature. Follow prescribed dosage strictly.',
            ]
        );
    }
}
