<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'patient_profile_id', 'patient_code',
        'full_name', 'date_of_birth', 'gender', 'mobile', 'email', 'address',
        'blood_group', 'emergency_contact_name', 'emergency_contact_phone',
        'guardian_name', 'dpdp_consent', 'dpdp_consent_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'dpdp_consent' => 'boolean',
            'dpdp_consent_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function allergies(): HasMany { return $this->hasMany(PatientAllergy::class)->latest(); }
    public function medicalHistories(): HasMany { return $this->hasMany(PatientMedicalHistory::class)->latest(); }
    public function vitals(): HasMany { return $this->hasMany(PatientVital::class)->latest('recorded_at'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class)->latest('appointment_date'); }
    public function consultations(): HasMany { return $this->hasMany(Consultation::class)->latest('consultation_date'); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class)->latest('prescription_date'); }
    public function admissions(): HasMany { return $this->hasMany(PatientAdmission::class)->latest('admitted_at'); }
    public function invoices(): HasMany { return $this->hasMany(ClinicInvoice::class)->latest('invoice_date'); }
    public function followUps(): HasMany { return $this->hasMany(FollowUpRecord::class)->latest('due_date'); }

    public function ageLabel(): string
    {
        return $this->date_of_birth ? $this->date_of_birth->age.' yrs' : '—';
    }
}
