<?php

namespace App\Modules\Laboratory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaboratoryOrderItem extends Model
{
    protected $fillable = ['order_id', 'test_id', 'package_id', 'test_name', 'price', 'status', 'assigned_technician_id'];

    protected function casts(): array { return ['price' => 'decimal:2']; }
    public function order(): BelongsTo { return $this->belongsTo(LaboratoryOrder::class, 'order_id'); }
    public function test(): BelongsTo { return $this->belongsTo(LaboratoryTest::class, 'test_id'); }
    public function technician(): BelongsTo { return $this->belongsTo(User::class, 'assigned_technician_id'); }
    public function results(): HasMany { return $this->hasMany(LaboratoryResultParameter::class, 'order_item_id'); }
}
