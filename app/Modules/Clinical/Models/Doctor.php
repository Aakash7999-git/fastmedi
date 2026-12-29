<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Doctor extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'department_id', 'user_id', 'consultation_room_id',
        'name', 'photo_path', 'qualifications', 'specialization', 'registration_number',
        'registration_council', 'experience_years', 'phone', 'email', 'consultation_fee',
        'follow_up_fee', 'slot_duration_minutes', 'signature_text', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'consultation_fee' => 'decimal:2',
            'follow_up_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function room(): BelongsTo { return $this->belongsTo(ConsultationRoom::class, 'consultation_room_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function schedules(): HasMany { return $this->hasMany(DoctorSchedule::class)->orderBy('day_of_week')->orderBy('start_time'); }
    public function leaves(): HasMany { return $this->hasMany(DoctorLeave::class)->latest('start_date'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class)->latest('appointment_date'); }
    public function consultations(): HasMany { return $this->hasMany(Consultation::class)->latest('consultation_date'); }
    public function getPhotoUrlAttribute(): ?string { return $this->photo_path ? asset('storage/'.$this->photo_path) : null; }
}
