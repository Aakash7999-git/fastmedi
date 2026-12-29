<?php

namespace App\Models\Pharmacy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    protected $fillable = [
        'sales_return_id', 'sale_item_id', 'medicine_id', 'batch_id',
        'quantity', 'unit_price', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function salesReturn(): BelongsTo { return $this->belongsTo(SalesReturn::class); }
    public function saleItem(): BelongsTo { return $this->belongsTo(SaleItem::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function batch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'batch_id'); }
}
