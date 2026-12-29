<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'clinic_invoice_id', 'patient_id', 'receipt_number',
        'amount', 'payment_method', 'reference_number', 'paid_at', 'received_by',
    ];

    protected function casts(): array { return ['amount' => 'decimal:2', 'paid_at' => 'datetime']; }

    public function invoice(): BelongsTo { return $this->belongsTo(ClinicInvoice::class, 'clinic_invoice_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
}
