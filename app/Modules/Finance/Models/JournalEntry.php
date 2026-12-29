<?php

namespace App\Modules\Finance\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class JournalEntry extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'financial_period_id', 'voucher_number',
        'entry_date', 'entry_type', 'source_type', 'source_id', 'narration',
        'total_debit', 'total_credit', 'status', 'reverses_entry_id', 'reversed_by_entry_id',
        'created_by', 'posted_by', 'posted_at', 'reversed_by', 'reversed_at', 'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function period(): BelongsTo { return $this->belongsTo(FinancialPeriod::class, 'financial_period_id'); }
    public function lines(): HasMany { return $this->hasMany(JournalEntryLine::class, 'journal_entry_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function poster(): BelongsTo { return $this->belongsTo(User::class, 'posted_by'); }
    public function reverser(): BelongsTo { return $this->belongsTo(User::class, 'reversed_by'); }
}
