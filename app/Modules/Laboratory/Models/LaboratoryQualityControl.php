<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratoryQualityControl extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'equipment_id', 'test_id', 'control_lot', 'expected_range',
        'observed_value', 'status', 'corrective_action', 'recorded_by', 'recorded_at',
    ];

    protected function casts(): array { return ['recorded_at' => 'datetime']; }
    public function equipment(): BelongsTo { return $this->belongsTo(LaboratoryEquipment::class, 'equipment_id'); }
    public function test(): BelongsTo { return $this->belongsTo(LaboratoryTest::class, 'test_id'); }
}
