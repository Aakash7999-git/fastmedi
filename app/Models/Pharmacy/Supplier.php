<?php

namespace App\Models\Pharmacy;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Supplier extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'name', 'company_name', 'contact_person', 'mobile', 'email',
        'address', 'city', 'state', 'gstin', 'drug_license_number', 'payment_terms_days',
        'opening_balance', 'current_balance', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'payment_terms_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Supplier $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function purchases(): HasMany { return $this->hasMany(Purchase::class)->latest('invoice_date'); }
    public function payments(): HasMany { return $this->hasMany(SupplierPayment::class)->latest('payment_date'); }
    public function returns(): HasMany { return $this->hasMany(PurchaseReturn::class)->latest('return_date'); }
}
