<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PurchaseReturn extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'purchase_id', 'supplier_id', 'batch_id',
        'medicine_id', 'return_number', 'return_date', 'quantity', 'unit_price',
        'tax_amount', 'total_amount', 'reason', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['return_date' => 'date', 'unit_price' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(fn (PurchaseReturn $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function batch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'batch_id'); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
}
