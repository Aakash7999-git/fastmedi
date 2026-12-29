<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Branch;
use App\Models\Concerns\BelongsToTenant;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LaboratoryOrder extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'uuid', 'tenant_id', 'branch_id', 'patient_id', 'referring_doctor_id',
        'referring_doctor_name', 'invoice_id', 'order_number', 'order_date',
        'booking_source', 'priority', 'status', 'subtotal', 'discount_amount',
        'tax_amount', 'home_collection_fee', 'grand_total', 'has_critical_result',
        'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'has_critical_result' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'home_collection_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function referringDoctor(): BelongsTo { return $this->belongsTo(Doctor::class, 'referring_doctor_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(ClinicInvoice::class, 'invoice_id'); }
    public function items(): HasMany { return $this->hasMany(LaboratoryOrderItem::class, 'order_id'); }
    public function samples(): HasMany { return $this->hasMany(LaboratorySample::class, 'order_id'); }
    public function results(): HasMany { return $this->hasMany(LaboratoryResultParameter::class, 'order_id'); }
    public function report(): HasOne { return $this->hasOne(LaboratoryReport::class, 'order_id'); }
    public function homeCollection(): HasOne { return $this->hasOne(LaboratoryHomeCollection::class, 'order_id'); }
}
