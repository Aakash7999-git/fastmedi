<?php

namespace App\Models\Pharmacy;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PharmacySetting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'drug_license_number', 'pharmacist_name', 'pharmacist_reg_number',
        'invoice_prefix', 'next_invoice_number', 'default_print_format', 'near_expiry_days',
        'default_low_stock_threshold', 'prices_include_gst', 'allow_negative_stock',
        'require_rx_for_schedule_h', 'loyalty_enabled', 'loyalty_points_per_100',
        'whatsapp_alerts_enabled', 'low_stock_alerts_enabled', 'expiry_alerts_enabled',
        'invoice_footer',
    ];

    protected function casts(): array
    {
        return [
            'next_invoice_number' => 'integer',
            'near_expiry_days' => 'integer',
            'default_low_stock_threshold' => 'integer',
            'prices_include_gst' => 'boolean',
            'allow_negative_stock' => 'boolean',
            'require_rx_for_schedule_h' => 'boolean',
            'loyalty_enabled' => 'boolean',
            'loyalty_points_per_100' => 'decimal:2',
            'whatsapp_alerts_enabled' => 'boolean',
            'low_stock_alerts_enabled' => 'boolean',
            'expiry_alerts_enabled' => 'boolean',
        ];
    }

    public static function forTenant(int $tenantId): static
    {
        return static::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'invoice_prefix' => 'RX-',
                'next_invoice_number' => 1001,
                'default_print_format' => 'a4',
                'near_expiry_days' => 90,
                'default_low_stock_threshold' => 10,
                'require_rx_for_schedule_h' => true,
                'loyalty_enabled' => true,
                'loyalty_points_per_100' => 1.00,
                'invoice_footer' => 'Thank you for trusting our pharmacy. Consult a qualified doctor before changing medication.',
            ]
        );
    }
}
