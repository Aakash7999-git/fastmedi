<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Consultation extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'appointment_id', 'doctor_id', 'patient_id',
        'consultation_date', 'symptoms', 'clinical_observations', 'diagnosis_summary',
        'treatment_plan', 'investigations_recommended', 'follow_up_date',
        'follow_up_notes', 'version', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'consultation_date' => 'date',
            'follow_up_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function diagnoses(): HasMany { return $this->hasMany(Diagnosis::class); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class); }
    public function vitals(): HasMany { return $this->hasMany(PatientVital::class, 'consultation_id'); }
}
