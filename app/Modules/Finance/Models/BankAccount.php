<?php

namespace App\Modules\Finance\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BankAccount extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'account_id', 'bank_name', 'account_holder',
        'account_number_last4', 'ifsc_code', 'opening_balance', 'is_active',
    ];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function glAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'account_id'); }
    public function transactions(): HasMany { return $this->hasMany(BankTransaction::class)->latest('transaction_date'); }

    public function currentBalance(): float
    {
        $in = (float) $this->transactions()->whereIn('type', ['deposit', 'transfer_in'])->sum('amount');
        $out = (float) $this->transactions()->whereIn('type', ['withdrawal', 'transfer_out'])->sum('amount');

        return round((float) $this->opening_balance + $in - $out, 2);
    }
}
