<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Branch extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'tenant_id',
        'code',
        'name',
        'is_main',
        'is_active',
        'phone',
        'email',
        'address_line_1',
        'address_line_2',
        'city',
        'district',
        'state',
        'pin_code',
        'manager_name',
        'working_hours',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
            'working_hours' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Branch $branch): void {
            if (! $branch->uuid) {
                $branch->uuid = (string) Str::uuid();
            }
        });
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address_line_1,
            $this->address_line_2,
            $this->city,
            $this->district,
            $this->state,
            $this->pin_code,
        ])->filter()->implode(', ');
    }
}
