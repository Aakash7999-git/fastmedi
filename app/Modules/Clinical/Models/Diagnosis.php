<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Diagnosis extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'consultation_id', 'patient_id', 'icd_code', 'label', 'severity', 'notes'];

    public function consultation(): BelongsTo { return $this->belongsTo(Consultation::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
}
