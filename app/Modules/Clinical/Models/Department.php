<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Department extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = ['uuid', 'tenant_id', 'branch_id', 'name', 'code', 'head_name', 'description', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function doctors(): HasMany { return $this->hasMany(Doctor::class); }
    public function wards(): HasMany { return $this->hasMany(HospitalWard::class); }
}
