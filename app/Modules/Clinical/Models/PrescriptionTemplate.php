<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionTemplate extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'doctor_id', 'name', 'diagnosis_hint', 'items', 'instructions'];

    protected function casts(): array { return ['items' => 'array']; }

    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
}
