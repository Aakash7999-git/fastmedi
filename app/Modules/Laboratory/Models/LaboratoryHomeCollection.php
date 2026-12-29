<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LaboratoryHomeCollection extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'order_id', 'patient_id', 'assigned_staff_id',
        'address', 'preferred_date', 'slot_start', 'slot_end', 'travel_charge',
        'status', 'notes', 'collected_at',
    ];

    protected function casts(): array { return ['preferred_date' => 'date', 'travel_charge' => 'decimal:2', 'collected_at' => 'datetime']; }
    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function order(): BelongsTo { return $this->belongsTo(LaboratoryOrder::class, 'order_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function staff(): BelongsTo { return $this->belongsTo(User::class, 'assigned_staff_id'); }
}
