<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LaboratorySample extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'order_id', 'patient_id', 'sample_code',
        'barcode_value', 'sample_type', 'container_type', 'collection_location',
        'condition', 'status', 'rejection_reason', 'collected_by', 'collected_at',
        'received_by', 'received_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['collected_at' => 'datetime', 'received_at' => 'datetime'];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function order(): BelongsTo { return $this->belongsTo(LaboratoryOrder::class, 'order_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function events(): HasMany { return $this->hasMany(LaboratorySampleEvent::class, 'sample_id')->latest('performed_at'); }
}
