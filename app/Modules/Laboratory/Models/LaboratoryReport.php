<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LaboratoryReport extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'order_id', 'patient_id', 'report_number',
        'verification_token', 'version', 'status', 'clinical_comments', 'rejection_reason',
        'approved_by', 'approved_at', 'released_at',
    ];

    protected function casts(): array { return ['approved_at' => 'datetime', 'released_at' => 'datetime']; }

    protected static function booted(): void
    {
        static::creating(function (LaboratoryReport $r): void {
            $r->uuid ??= (string) Str::uuid();
            $r->verification_token ??= hash('sha256', Str::uuid()->toString().microtime(true));
        });
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function order(): BelongsTo { return $this->belongsTo(LaboratoryOrder::class, 'order_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function versions(): HasMany { return $this->hasMany(LaboratoryReportVersion::class, 'report_id')->latest('created_at'); }
}
