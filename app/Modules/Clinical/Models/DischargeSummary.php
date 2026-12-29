<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DischargeSummary extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'admission_id', 'final_diagnosis', 'treatment_summary',
        'discharge_medications', 'follow_up_instructions', 'condition_at_discharge',
        'prepared_by', 'discharged_at',
    ];

    protected function casts(): array { return ['discharged_at' => 'datetime']; }

    public function admission(): BelongsTo { return $this->belongsTo(PatientAdmission::class, 'admission_id'); }
}
