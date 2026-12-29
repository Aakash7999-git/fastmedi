<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Expense extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'expense_category_id', 'title',
        'expense_date', 'amount', 'payment_method', 'reference_number', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['expense_date' => 'date', 'amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Expense $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class, 'expense_category_id'); }
}
