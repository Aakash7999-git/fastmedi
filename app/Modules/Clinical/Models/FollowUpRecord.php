<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUpRecord extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'patient_id', 'doctor_id', 'consultation_id', 'due_date', 'status', 'notes'];

    protected function casts(): array { return ['due_date' => 'date']; }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
}
