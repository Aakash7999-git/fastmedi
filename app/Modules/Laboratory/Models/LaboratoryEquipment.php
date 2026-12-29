<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratoryEquipment extends Model
{
    use BelongsToTenant;

    protected $table = 'laboratory_equipment';

    protected $fillable = [
        'tenant_id', 'branch_id', 'equipment_code', 'name', 'department',
        'manufacturer', 'serial_number', 'last_calibrated_at', 'next_maintenance_due', 'status',
    ];

    protected function casts(): array { return ['last_calibrated_at' => 'date', 'next_maintenance_due' => 'date']; }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
