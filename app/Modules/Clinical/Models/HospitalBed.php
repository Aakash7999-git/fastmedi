<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HospitalBed extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'branch_id', 'ward_id', 'bed_number', 'daily_charge', 'status'];

    protected function casts(): array { return ['daily_charge' => 'decimal:2']; }

    public function ward(): BelongsTo { return $this->belongsTo(HospitalWard::class, 'ward_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function activeAdmission(): HasOne
    {
        return $this->hasOne(PatientAdmission::class, 'bed_id')->whereIn('status', ['admitted', 'transferred']);
    }
}
