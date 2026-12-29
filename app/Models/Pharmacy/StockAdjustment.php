<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StockAdjustment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'medicine_id', 'batch_id',
        'adjustment_type', 'quantity_before', 'quantity_change', 'quantity_after',
        'reason', 'adjusted_by',
    ];

    protected static function booted(): void
    {
        static::creating(fn (StockAdjustment $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function batch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'batch_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'adjusted_by'); }
}
