<?php

namespace App\Modules\Finance\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TaxConfiguration extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'name', 'hsn_sac_code', 'module', 'gst_rate',
        'cgst_rate', 'sgst_rate', 'igst_rate', 'is_exempt', 'is_tax_inclusive', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'gst_rate' => 'decimal:2',
            'cgst_rate' => 'decimal:2',
            'sgst_rate' => 'decimal:2',
            'igst_rate' => 'decimal:2',
            'is_exempt' => 'boolean',
            'is_tax_inclusive' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
