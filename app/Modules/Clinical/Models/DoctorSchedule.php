<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorSchedule extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'doctor_id', 'branch_id', 'day_of_week', 'start_time',
        'end_time', 'slot_duration_minutes', 'max_patients', 'is_active',
    ];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }

    public function dayLabel(): string
    {
        return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$this->day_of_week] ?? 'Day';
    }
}
