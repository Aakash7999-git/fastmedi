<?php

namespace App\Modules\Clinical\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Prescription extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'consultation_id', 'doctor_id', 'patient_id',
        'prescription_number', 'prescription_date', 'diagnosis', 'investigations',
        'advice', 'follow_up_date', 'status', 'authorized_at', 'authorized_by',
        'pharmacy_invoice_ref', 'dispensed_at',
    ];

    protected function casts(): array
    {
        return [
            'prescription_date' => 'date',
            'follow_up_date' => 'date',
            'authorized_at' => 'datetime',
            'dispensed_at' => 'datetime',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function consultation(): BelongsTo { return $this->belongsTo(Consultation::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function items(): HasMany { return $this->hasMany(PrescriptionItem::class); }
    public function authorizer(): BelongsTo { return $this->belongsTo(User::class, 'authorized_by'); }
}
