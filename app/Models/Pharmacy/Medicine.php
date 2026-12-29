<?php

namespace App\Models\Pharmacy;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Medicine extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'category_id', 'manufacturer_id', 'name', 'generic_name',
        'brand_name', 'composition', 'dosage_form', 'strength', 'unit_type', 'pack_size',
        'hsn_code', 'gst_rate', 'mrp', 'purchase_price', 'selling_price', 'barcode',
        'image_path', 'prescription_category', 'is_restricted', 'storage_instructions',
        'description', 'low_stock_threshold', 'reorder_level', 'max_stock_level', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'gst_rate' => 'decimal:2',
            'mrp' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_restricted' => 'boolean',
            'is_active' => 'boolean',
            'low_stock_threshold' => 'integer',
            'reorder_level' => 'integer',
            'max_stock_level' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Medicine $m): void {
            if (! $m->uuid) {
                $m->uuid = (string) Str::uuid();
            }
            if (in_array(strtoupper((string) $m->prescription_category), ['H', 'H1', 'X'], true)) {
                $m->is_restricted = true;
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class, 'manufacturer_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class, 'medicine_id')->orderBy('expiry_date');
    }

    public function sellableBatches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class, 'medicine_id')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('expiry_date');
    }

    public function totalSellableStock(?int $branchId = null): int
    {
        return (int) $this->sellableBatches()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('available_quantity');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    public function requiresPrescription(): bool
    {
        return in_array(strtoupper((string) $this->prescription_category), ['RX', 'H', 'H1', 'X'], true) || $this->is_restricted;
    }
}
