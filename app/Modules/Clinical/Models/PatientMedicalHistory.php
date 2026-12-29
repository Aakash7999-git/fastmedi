<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientMedicalHistory extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'patient_id', 'category', 'title', 'details', 'recorded_date', 'recorded_by'];

    protected function casts(): array { return ['recorded_date' => 'date']; }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
