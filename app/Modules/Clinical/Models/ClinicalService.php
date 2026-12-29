<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ClinicalService extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'category', 'name', 'code', 'default_fee', 'tax_rate', 'is_active'];

    protected function casts(): array { return ['default_fee' => 'decimal:2', 'tax_rate' => 'decimal:2', 'is_active' => 'boolean']; }
}
