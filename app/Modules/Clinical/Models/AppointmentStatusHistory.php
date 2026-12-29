<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['appointment_id', 'from_status', 'to_status', 'remarks', 'changed_by', 'changed_at'];

    protected function casts(): array { return ['changed_at' => 'datetime']; }

    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
}
