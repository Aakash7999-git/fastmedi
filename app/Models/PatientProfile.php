<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Minimal Patient Portal foundation model.
 * Full clinical/EMR modules are intentionally deferred to Phases 2-8.
 */
class PatientProfile extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'tenant_id',
        'branch_id',
        'user_id',
        'uhid',
        'full_name',
        'mobile',
        'email',
        'gender',
        'date_of_birth',
        'blood_group',
        'dpdp_consent_given',
        'dpdp_consent_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'dpdp_consent_given' => 'boolean',
            'dpdp_consent_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PatientProfile $patient): void {
            if (! $patient->uuid) {
                $patient->uuid = (string) Str::uuid();
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
