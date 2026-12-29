<?php

namespace App\Modules\PatientPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientSupportMessage extends Model
{
    protected $fillable = ['ticket_id', 'sender_user_id', 'message', 'attachment_path'];

    public function ticket(): BelongsTo { return $this->belongsTo(PatientSupportTicket::class, 'ticket_id'); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_user_id'); }
}
