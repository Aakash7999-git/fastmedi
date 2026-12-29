<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratoryInventoryTransaction extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['tenant_id', 'item_id', 'type', 'quantity_change', 'balance_after', 'remarks', 'performed_by', 'created_at'];

    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function item(): BelongsTo { return $this->belongsTo(LaboratoryInventoryItem::class, 'item_id'); }
}
