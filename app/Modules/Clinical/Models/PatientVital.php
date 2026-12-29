<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientVital extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id', 'patient_id', 'consultation_id', 'admission_id',
        'blood_pressure', 'heart_rate', 'temperature_c', 'respiratory_rate', 'spo2',
        'height_cm', 'weight_kg', 'bmi', 'notes', 'recorded_by', 'recorded_at',
    ];

    protected function casts(): array { return ['recorded_at' => 'datetime']; }

    protected static function booted(): void
    {
        static::saving(function (PatientVital $v): void {
            if ($v->height_cm && $v->weight_kg && (float) $v->height_cm > 0) {
                $hm = ((float) $v->height_cm) / 100;
                $v->bmi = round(((float) $v->weight_kg) / ($hm * $hm), 1);
            }
        });
    }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
