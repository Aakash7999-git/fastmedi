<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LaboratoryTest extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'code', 'name', 'category', 'description',
        'sample_type', 'container_type', 'required_volume', 'collection_instructions',
        'turnaround_hours', 'price', 'tax_rate', 'is_active',
    ];

    protected function casts(): array { return ['price' => 'decimal:2', 'tax_rate' => 'decimal:2', 'is_active' => 'boolean']; }
    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }
    public function parameters(): HasMany { return $this->hasMany(LaboratoryTestParameter::class, 'test_id')->orderBy('sort_order'); }
}
