<?php

namespace App\Models\Pharmacy;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StockTransfer extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'transfer_number', 'from_branch_id', 'to_branch_id',
        'medicine_id', 'source_batch_id', 'destination_batch_id', 'quantity',
        'status', 'notes', 'transferred_by', 'transferred_at',
    ];

    protected function casts(): array
    {
        return ['transferred_at' => 'datetime', 'quantity' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (StockTransfer $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function fromBranch(): BelongsTo { return $this->belongsTo(Branch::class, 'from_branch_id'); }
    public function toBranch(): BelongsTo { return $this->belongsTo(Branch::class, 'to_branch_id'); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function sourceBatch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'source_batch_id'); }
    public function destinationBatch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'destination_batch_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'transferred_by'); }
}
