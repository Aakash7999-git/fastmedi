<?php

namespace App\Models\Pharmacy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = ['purchase_order_id', 'medicine_id', 'quantity', 'unit_price', 'gst_rate', 'line_total'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'gst_rate' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function order(): BelongsTo { return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id'); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
}
