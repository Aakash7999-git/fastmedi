<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CashRegister extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'opened_by', 'closed_by', 'opened_at',
        'closed_at', 'opening_balance', 'expected_cash', 'closing_cash',
        'upi_total', 'card_total', 'variance', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_balance' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'closing_cash' => 'decimal:2',
            'upi_total' => 'decimal:2',
            'card_total' => 'decimal:2',
            'variance' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (CashRegister $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function opener(): BelongsTo { return $this->belongsTo(User::class, 'opened_by'); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
}
