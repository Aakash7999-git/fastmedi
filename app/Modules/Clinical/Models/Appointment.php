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

class Appointment extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'department_id', 'doctor_id', 'patient_id',
        'appointment_number', 'appointment_date', 'slot_start', 'slot_end',
        'duration_minutes', 'token_number', 'type', 'booking_source', 'status',
        'chief_complaint', 'notes', 'cancellation_reason', 'created_by',
    ];

    protected function casts(): array { return ['appointment_date' => 'date']; }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function queueEntry(): HasOne { return $this->hasOne(PatientQueue::class); }
    public function consultation(): HasOne { return $this->hasOne(Consultation::class); }
    public function statusHistories(): HasMany { return $this->hasMany(AppointmentStatusHistory::class)->latest('changed_at'); }
}
