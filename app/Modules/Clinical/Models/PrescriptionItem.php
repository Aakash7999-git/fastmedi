<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'prescription_id', 'medicine_id', 'medicine_name', 'generic_name', 'strength',
        'dosage', 'frequency', 'duration', 'quantity', 'route', 'food_instruction', 'notes',
    ];

    public function prescription(): BelongsTo { return $this->belongsTo(Prescription::class); }
}
