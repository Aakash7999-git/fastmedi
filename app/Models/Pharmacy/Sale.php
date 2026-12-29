<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Sale extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'customer_id', 'cash_register_id',
        'invoice_number', 'idempotency_key', 'sale_date', 'customer_name',
        'customer_mobile', 'prescribing_doctor', 'prescription_reference',
        'dispensed_by', 'subtotal', 'discount_amount', 'tax_amount', 'round_off',
        'grand_total', 'cost_total', 'paid_amount', 'due_amount', 'payment_status',
        'status', 'loyalty_points_earned', 'notes', 'cancellation_reason',
        'cancelled_by', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'cost_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Sale $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function items(): HasMany { return $this->hasMany(SaleItem::class); }
    public function payments(): HasMany { return $this->hasMany(SalePayment::class); }
    public function returns(): HasMany { return $this->hasMany(SalesReturn::class); }
    public function pharmacist(): BelongsTo { return $this->belongsTo(User::class, 'dispensed_by'); }
    public function grossProfit(): float { return round((float) $this->grand_total - (float) $this->tax_amount - (float) $this->cost_total, 2); }
}
