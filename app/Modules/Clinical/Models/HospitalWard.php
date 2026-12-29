<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HospitalWard extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = ['uuid', 'tenant_id', 'branch_id', 'department_id', 'name', 'code', 'ward_type', 'daily_charge', 'is_active'];

    protected function casts(): array { return ['daily_charge' => 'decimal:2', 'is_active' => 'boolean']; }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function beds(): HasMany { return $this->hasMany(HospitalBed::class, 'ward_id')->orderBy('bed_number'); }
}
