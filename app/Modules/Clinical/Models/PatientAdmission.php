<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientAdmission extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'patient_id', 'doctor_id', 'department_id',
        'ward_id', 'bed_id', 'admission_number', 'admitted_at', 'expected_discharge_date',
        'discharged_at', 'status', 'admission_notes', 'admitted_by',
    ];

    protected function casts(): array
    {
        return [
            'admitted_at' => 'datetime',
            'expected_discharge_date' => 'date',
            'discharged_at' => 'datetime',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function ward(): BelongsTo { return $this->belongsTo(HospitalWard::class, 'ward_id'); }
    public function bed(): BelongsTo { return $this->belongsTo(HospitalBed::class, 'bed_id'); }
    public function transfers(): HasMany { return $this->hasMany(PatientTransfer::class, 'admission_id')->latest('transferred_at'); }
    public function dischargeSummary(): HasOne { return $this->hasOne(DischargeSummary::class, 'admission_id'); }
    public function nursingNotes(): HasMany { return $this->hasMany(NursingNote::class, 'admission_id')->latest(); }
    public function medicationAdministrations(): HasMany { return $this->hasMany(MedicationAdministration::class, 'admission_id')->latest('administered_at'); }
    public function vitals(): HasMany { return $this->hasMany(PatientVital::class, 'admission_id')->latest('recorded_at'); }
}
