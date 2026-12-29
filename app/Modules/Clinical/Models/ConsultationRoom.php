<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultationRoom extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'branch_id', 'department_id', 'room_number', 'name', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
}
