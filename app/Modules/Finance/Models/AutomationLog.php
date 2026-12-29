<?php

namespace App\Modules\Finance\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'automation_rule_id', 'trigger_event', 'status',
        'summary', 'affected_count', 'executed_by', 'executed_at',
    ];

    protected function casts(): array
    {
        return ['executed_at' => 'datetime', 'affected_count' => 'integer'];
    }

    public function rule(): BelongsTo { return $this->belongsTo(AutomationRule::class, 'automation_rule_id'); }
}
