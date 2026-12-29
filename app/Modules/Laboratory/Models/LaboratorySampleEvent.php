<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratorySampleEvent extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['tenant_id', 'sample_id', 'from_status', 'to_status', 'remarks', 'performed_by', 'performed_at'];

    protected function casts(): array { return ['performed_at' => 'datetime']; }
    public function sample(): BelongsTo { return $this->belongsTo(LaboratorySample::class, 'sample_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'performed_by'); }
}
