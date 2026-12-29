<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SubscriptionPayment extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'invoice_number',
        'tenant_id',
        'subscription_id',
        'subscription_plan_id',
        'billing_cycle',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'currency',
        'gateway',
        'payment_method',
        'gateway_order_id',
        'gateway_payment_id',
        'reference_number',
        'proof_file_path',
        'status',
        'notes',
        'rejection_reason',
        'submitted_by',
        'approved_by',
        'paid_at',
        'approved_at',
        'gateway_payload',
    ];

    protected function casts(): array
    {
        return [
            'billing_cycle' => BillingCycle::class,
            'status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'approved_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SubscriptionPayment $payment): void {
            if (! $payment->uuid) {
                $payment->uuid = (string) Str::uuid();
            }
            if (! $payment->invoice_number) {
                $payment->invoice_number = 'INV-'.now()->format('Ym').'-'.strtoupper(Str::random(6));
            }
        });
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class)->withoutGlobalScopes();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
