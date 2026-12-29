<?php

namespace App\Modules\PatientPortal\Models;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PatientOnlineOrder extends Model
{
    protected $fillable = [
        'uuid', 'order_number', 'user_id', 'tenant_id', 'branch_id', 'dependent_id',
        'fulfillment_type', 'delivery_address', 'prescription_file_path',
        'prescription_original_name', 'requires_prescription', 'subtotal',
        'tax_amount', 'delivery_charge', 'grand_total', 'payment_method',
        'payment_status', 'status', 'cancellation_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'requires_prescription' => 'boolean',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void { static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid()); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function pharmacy(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function dependent(): BelongsTo { return $this->belongsTo(PatientDependent::class, 'dependent_id'); }
    public function items(): HasMany { return $this->hasMany(PatientOnlineOrderItem::class, 'order_id'); }
}
