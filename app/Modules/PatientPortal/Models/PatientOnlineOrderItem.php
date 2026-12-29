<?php

namespace App\Modules\PatientPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientOnlineOrderItem extends Model
{
    protected $fillable = [
        'order_id', 'medicine_id', 'medicine_name', 'quantity',
        'unit_price', 'gst_rate', 'tax_amount', 'line_total', 'is_restricted',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2', 'gst_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2', 'is_restricted' => 'boolean',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(PatientOnlineOrder::class, 'order_id'); }
}
