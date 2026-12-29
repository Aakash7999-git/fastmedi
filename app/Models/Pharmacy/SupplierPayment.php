<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SupplierPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'supplier_id', 'purchase_id', 'receipt_number',
        'payment_date', 'amount', 'payment_method', 'reference_number', 'notes', 'paid_by',
    ];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(fn (SupplierPayment $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
}
