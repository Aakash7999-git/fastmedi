<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Customer extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'name', 'mobile', 'email', 'address',
        'gender', 'date_of_birth', 'loyalty_points', 'credit_limit', 'current_balance',
        'dpdp_consent', 'dpdp_consent_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'loyalty_points' => 'integer',
            'credit_limit' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'dpdp_consent' => 'boolean',
            'dpdp_consent_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Customer $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function sales(): HasMany { return $this->hasMany(Sale::class)->latest('sale_date'); }
    public function returns(): HasMany { return $this->hasMany(SalesReturn::class)->latest('return_date'); }
    public function payments(): HasMany { return $this->hasMany(SalePayment::class)->latest('paid_at'); }
}
