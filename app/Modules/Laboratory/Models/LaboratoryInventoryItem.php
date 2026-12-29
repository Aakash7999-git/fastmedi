<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaboratoryInventoryItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id', 'code', 'name', 'category', 'unit',
        'batch_number', 'expiry_date', 'quantity', 'low_stock_threshold', 'unit_cost',
    ];

    protected function casts(): array { return ['expiry_date' => 'date', 'unit_cost' => 'decimal:2']; }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function transactions(): HasMany { return $this->hasMany(LaboratoryInventoryTransaction::class, 'item_id')->latest('created_at'); }
}
