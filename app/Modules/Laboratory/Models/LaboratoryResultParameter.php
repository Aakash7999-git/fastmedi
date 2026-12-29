<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratoryResultParameter extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'order_id', 'order_item_id', 'parameter_id', 'parameter_name',
        'result_value', 'numeric_value', 'unit', 'reference_range_label', 'flag',
        'comments', 'previous_value', 'amendment_reason', 'version', 'entered_by', 'entered_at',
    ];

    protected function casts(): array { return ['entered_at' => 'datetime', 'numeric_value' => 'decimal:4']; }
    public function order(): BelongsTo { return $this->belongsTo(LaboratoryOrder::class, 'order_id'); }
    public function orderItem(): BelongsTo { return $this->belongsTo(LaboratoryOrderItem::class, 'order_item_id'); }
    public function parameter(): BelongsTo { return $this->belongsTo(LaboratoryTestParameter::class, 'parameter_id'); }
    public function technician(): BelongsTo { return $this->belongsTo(User::class, 'entered_by'); }
}
