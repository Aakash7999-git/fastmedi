<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingNote extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'admission_id', 'nurse_user_id', 'shift', 'note', 'is_handover'];

    protected function casts(): array { return ['is_handover' => 'boolean']; }

    public function nurse(): BelongsTo { return $this->belongsTo(User::class, 'nurse_user_id'); }
}
