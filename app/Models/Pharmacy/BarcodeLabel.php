<?php

namespace App\Models\Pharmacy;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarcodeLabel extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'medicine_id', 'batch_id', 'barcode_value', 'label_title',
        'mrp', 'batch_number', 'expiry_date', 'copies', 'generated_by',
    ];

    protected function casts(): array
    {
        return ['mrp' => 'decimal:2', 'expiry_date' => 'date', 'copies' => 'integer'];
    }

    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function batch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'batch_id'); }
}
