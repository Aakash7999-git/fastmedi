<?php

namespace App\Modules\PatientPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAddress extends Model
{
    protected $fillable = ['user_id', 'label', 'address_line', 'city', 'state', 'pin_code', 'is_default'];

    protected function casts(): array { return ['is_default' => 'boolean']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function formatted(): string
    {
        return "{$this->address_line}, {$this->city}, {$this->state} - {$this->pin_code}";
    }
}
