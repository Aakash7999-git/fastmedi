<?php

namespace App\Models;

use App\Enums\BusinessType;
use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'code',
        'slug',
        'name',
        'business_type',
        'status',
        'owner_user_id',
        'primary_color',
        'secondary_color',
        'logo_path',
        'database_connection',
        'database_name',
        'rejection_reason',
        'suspension_reason',
        'approved_at',
        'approved_by',
        'suspended_at',
        'verified_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_type' => BusinessType::class,
            'status' => TenantStatus::class,
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'verified_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            if (! $tenant->uuid) {
                $tenant->uuid = (string) Str::uuid();
            }
            if (! $tenant->slug) {
                $base = Str::slug($tenant->name) ?: 'tenant';
                $slug = $base;
                $counter = 1;
                while (static::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$counter++;
                }
                $tenant->slug = $slug;
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class)->withoutGlobalScopes();
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class)->withoutGlobalScopes();
    }

    public function activeBranches(): HasMany
    {
        return $this->hasMany(Branch::class)->withoutGlobalScopes()->where('is_active', true);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot(['branch_id', 'is_owner', 'is_primary', 'status', 'employee_code', 'designation', 'joined_at'])
            ->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BusinessDocument::class)->withoutGlobalScopes();
    }

    public function settings(): HasMany
    {
        return $this->hasMany(TenantSetting::class)->withoutGlobalScopes();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->withoutGlobalScopes()->latest();
    }

    public function currentSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->withoutGlobalScopes()->where('is_current', true)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->withoutGlobalScopes()->latest();
    }

    public function patientProfiles(): HasMany
    {
        return $this->hasMany(PatientProfile::class)->withoutGlobalScopes();
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status === TenantStatus::SUSPENDED;
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return asset('storage/'.$this->logo_path);
    }

    public function hasActiveSubscription(): bool
    {
        $sub = $this->currentSubscription;
        if (! $sub) {
            return false;
        }

        return $sub->isUsable();
    }

    public function hasFeature(string $featureKey): bool
    {
        $sub = $this->currentSubscription()->with('plan.features')->first();
        if (! $sub || ! $sub->isUsable()) {
            return false;
        }

        return $sub->plan?->hasFeature($featureKey) ?? false;
    }

    public function effectiveUserLimit(): int
    {
        $sub = $this->currentSubscription;
        if (! $sub) {
            return 1;
        }

        return $sub->max_users_override ?? $sub->plan?->max_users ?? 1;
    }

    public function effectiveBranchLimit(): int
    {
        $sub = $this->currentSubscription;
        if (! $sub) {
            return 1;
        }

        return $sub->max_branches_override ?? $sub->plan?->max_branches ?? 1;
    }

    public function setting(string $group, string $key, mixed $default = null): mixed
    {
        $record = $this->settings()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        if (! $record) {
            return $default;
        }

        return $record->typedValue();
    }
}
