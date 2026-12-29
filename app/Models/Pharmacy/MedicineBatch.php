<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicineBatch extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'medicine_id', 'supplier_id', 'purchase_id',
        'batch_number', 'manufacturing_date', 'expiry_date', 'purchase_quantity',
        'available_quantity', 'purchase_price', 'mrp', 'selling_price', 'gst_rate',
        'batch_barcode', 'status',
    ];

    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',
            'purchase_quantity' => 'integer',
            'available_quantity' => 'integer',
            'purchase_price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'gst_rate' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MedicineBatch $b): void {
            if (! $b->uuid) {
                $b->uuid = (string) Str::uuid();
            }
        });
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class, 'batch_id')->latest('created_at');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date->isBefore(now()->startOfDay()) || $this->status === 'expired';
    }

    public function isNearExpiry(int $days = 90): bool
    {
        if ($this->isExpired()) {
            return false;
        }

        return $this->expiry_date->lte(now()->addDays($days)->endOfDay());
    }

    public function isSellable(): bool
    {
        return $this->status === 'active'
            && $this->available_quantity > 0
            && ! $this->isExpired();
    }

    public function daysToExpiry(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->expiry_date->startOfDay(), false);
    }
}
