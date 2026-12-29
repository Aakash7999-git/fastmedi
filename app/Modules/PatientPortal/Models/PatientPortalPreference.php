<?php

namespace App\Modules\PatientPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientPortalPreference extends Model
{
    protected $fillable = [
        'user_id', 'preferred_language', 'email_notifications', 'sms_notifications',
        'whatsapp_notifications', 'appointment_reminders', 'report_alerts', 'order_updates',
    ];

    protected function casts(): array
    {
        return [
            'email_notifications' => 'boolean', 'sms_notifications' => 'boolean',
            'whatsapp_notifications' => 'boolean', 'appointment_reminders' => 'boolean',
            'report_alerts' => 'boolean', 'order_updates' => 'boolean',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public static function forUser(int $userId): static
    {
        return static::firstOrCreate(['user_id' => $userId]);
    }
}
