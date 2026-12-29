<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LaboratoryTestPackage extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = ['uuid', 'tenant_id', 'code', 'name', 'description', 'price', 'tax_rate', 'is_active'];

    protected function casts(): array { return ['price' => 'decimal:2', 'tax_rate' => 'decimal:2', 'is_active' => 'boolean']; }
    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }
    public function tests(): BelongsToMany { return $this->belongsToMany(LaboratoryTest::class, 'laboratory_package_items', 'package_id', 'test_id'); }
}
