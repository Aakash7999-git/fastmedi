<?php

namespace App\Models;

use App\Services\RBAC\PermissionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'mobile',
        'email_verified_at',
        'mobile_verified_at',
        'password',
        'user_type',
        'is_super_admin',
        'is_active',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
        'last_login_ip',
        'mfa_secret',
        'mfa_recovery_codes',
        'mfa_enabled',
        'mfa_confirmed_at',
        'avatar_path',
        'dpdp_consent_at',
        'dpdp_consent_version',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'mfa_enabled' => 'boolean',
            'mfa_confirmed_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'dpdp_consent_at' => 'datetime',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (! $user->uuid) {
                $user->uuid = (string) Str::uuid();
            }
        });
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->withPivot(['branch_id', 'is_owner', 'is_primary', 'status', 'employee_code', 'designation', 'joined_at'])
            ->withTimestamps();
    }

    public function ownedTenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'owner_user_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['tenant_id', 'assigned_by'])
            ->withTimestamps();
    }

    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class)->latest('logged_in_at');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('created_at');
    }

    public function otpVerifications(): HasMany
    {
        return $this->hasMany(OtpVerification::class);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function primaryTenant(): ?Tenant
    {
        return $this->tenants()
            ->wherePivot('status', 'active')
            ->orderByDesc('tenant_users.is_primary')
            ->orderByDesc('tenant_users.is_owner')
            ->first();
    }

    public function rolesForTenant(?int $tenantId = null): \Illuminate\Support\Collection
    {
        $resolvedTenantId = $tenantId ?? app(TenantContext::class)->id();

        return $this->roles()
            ->where(function ($query) use ($resolvedTenantId) {
                $query->where('user_roles.tenant_id', $resolvedTenantId)
                    ->orWhereNull('user_roles.tenant_id');
            })
            ->where('roles.is_active', true)
            ->get();
    }

    public function hasRole(string|array $slugs, ?int $tenantId = null): bool
    {
        $slugList = is_array($slugs) ? $slugs : [$slugs];
        if ($this->is_super_admin && in_array('super_admin', $slugList, true)) {
            return true;
        }

        $roleSlugs = $this->rolesForTenant($tenantId)->pluck('slug')->all();

        return count(array_intersect($slugList, $roleSlugs)) > 0;
    }

    public function hasPermission(string $permission, ?int $tenantId = null): bool
    {
        return app(PermissionService::class)->userHasPermission($this, $permission, $tenantId);
    }

    public function isBusinessOwner(?int $tenantId = null): bool
    {
        $resolvedTenantId = $tenantId ?? app(TenantContext::class)->id();
        if (! $resolvedTenantId) {
            return $this->user_type === 'owner';
        }

        return $this->tenants()
            ->where('tenants.id', $resolvedTenantId)
            ->wherePivot('is_owner', true)
            ->exists();
    }

    public function isPatient(): bool
    {
        return $this->user_type === 'patient';
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('') ?: 'U';
    }

    public function hasVerifiedMobile(): bool
    {
        return $this->mobile_verified_at !== null;
    }
}
