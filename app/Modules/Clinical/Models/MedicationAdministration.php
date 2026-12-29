<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationAdministration extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'admission_id', 'prescription_item_id', 'medicine_name',
        'dosage', 'route', 'administered_at', 'administered_by', 'remarks',
    ];

    protected function casts(): array { return ['administered_at' => 'datetime']; }

    public function administrator(): BelongsTo { return $this->belongsTo(User::class, 'administered_by'); }
}
