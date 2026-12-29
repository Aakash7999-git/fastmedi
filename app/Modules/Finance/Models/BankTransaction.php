<?php

namespace App\Modules\Finance\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BankTransaction extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'bank_account_id', 'transaction_date', 'type',
        'amount', 'payment_method', 'reference_number', 'description', 'matched_source_type',
        'matched_source_id', 'is_reconciled', 'reconciled_by', 'reconciled_at', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'is_reconciled' => 'boolean',
            'reconciled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function bankAccount(): BelongsTo { return $this->belongsTo(BankAccount::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function reconciler(): BelongsTo { return $this->belongsTo(User::class, 'reconciled_by'); }
}
