<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicInvoiceItem extends Model
{
    protected $fillable = [
        'clinic_invoice_id', 'category', 'description', 'quantity',
        'unit_price', 'tax_rate', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function invoice(): BelongsTo { return $this->belongsTo(ClinicInvoice::class, 'clinic_invoice_id'); }
}
