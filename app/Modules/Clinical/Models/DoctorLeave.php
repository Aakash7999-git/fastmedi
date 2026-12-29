<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorLeave extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'doctor_id', 'start_date', 'end_date', 'reason'];

    protected function casts(): array { return ['start_date' => 'date', 'end_date' => 'date']; }

    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
}
