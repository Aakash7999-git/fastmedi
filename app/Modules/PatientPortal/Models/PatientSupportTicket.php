<?php

namespace App\Modules\PatientPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PatientSupportTicket extends Model
{
    protected $fillable = ['uuid', 'ticket_number', 'user_id', 'category', 'subject', 'priority', 'status'];

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function messages(): HasMany { return $this->hasMany(PatientSupportMessage::class, 'ticket_id')->oldest(); }
}
