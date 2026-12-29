<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LaboratoryProfile extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'license_number', 'nabl_number', 'authorized_signatory_name',
        'authorized_signatory_reg', 'order_prefix', 'next_order_number',
        'sample_prefix', 'next_sample_number', 'report_prefix', 'next_report_number',
        'home_collection_fee', 'default_tax_rate', 'home_collection_enabled', 'report_footer',
    ];

    protected function casts(): array
    {
        return [
            'home_collection_fee' => 'decimal:2',
            'default_tax_rate' => 'decimal:2',
            'home_collection_enabled' => 'boolean',
        ];
    }

    public static function forTenant(int $tenantId): static
    {
        return static::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'order_prefix' => 'LAB-', 'next_order_number' => 1001,
                'sample_prefix' => 'SMP-', 'next_sample_number' => 1001,
                'report_prefix' => 'RPT-', 'next_report_number' => 1001,
                'report_footer' => 'Results correlate clinically. Electronically verified only upon authorized pathologist approval.',
            ]
        );
    }
}
