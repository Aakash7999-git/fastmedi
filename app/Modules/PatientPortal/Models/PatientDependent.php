<?php

namespace App\Modules\PatientPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientDependent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'guardian_user_id', 'full_name', 'relationship', 'date_of_birth',
        'gender', 'blood_group', 'authorization_confirmed', 'authorized_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'authorization_confirmed' => 'boolean',
            'authorized_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function guardian(): BelongsTo { return $this->belongsTo(User::class, 'guardian_user_id'); }
}
