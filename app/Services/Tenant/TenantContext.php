<?php

namespace App\Services\Tenant;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Central tenant resolution context.
 *
 * Designed for shared-database tenant_id isolation now, and ready for
 * future database-per-tenant migration via resolveConnection().
 */
class TenantContext
{
    protected ?Tenant $tenant = null;

    protected ?int $tenantId = null;

    protected bool $isImpersonating = false;

    protected ?int $impersonatorId = null;

    protected bool $bypassScope = false;

    public function set(?Tenant $tenant, bool $impersonating = false, ?int $impersonatorId = null): void
    {
        $this->tenant = $tenant;
        $this->tenantId = $tenant?->id;
        $this->isImpersonating = $impersonating;
        $this->impersonatorId = $impersonatorId;

        if ($tenant && $tenant->database_name && $tenant->database_connection) {
            $this->configureTenantConnection($tenant);
        }
    }

    public function setById(?int $tenantId): void
    {
        if ($tenantId === null) {
            $this->clear();

            return;
        }

        $tenant = Tenant::withoutGlobalScopes()->find($tenantId);
        $this->set($tenant);
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function check(): bool
    {
        return $this->tenantId !== null;
    }

    public function isImpersonating(): bool
    {
        return $this->isImpersonating;
    }

    public function impersonatorId(): ?int
    {
        return $this->impersonatorId;
    }

    public function isBypassed(): bool
    {
        return $this->bypassScope;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->tenantId = null;
        $this->isImpersonating = false;
        $this->impersonatorId = null;
    }

    /**
     * Execute a callback within a specific tenant context and always restore previous context.
     */
    public function runFor(Tenant $tenant, callable $callback): mixed
    {
        $previousTenant = $this->tenant;
        $previousImpersonating = $this->isImpersonating;
        $previousImpersonatorId = $this->impersonatorId;

        try {
            $this->set($tenant, false, null);

            return $callback($tenant);
        } finally {
            $this->set($previousTenant, $previousImpersonating, $previousImpersonatorId);
        }
    }

    /**
     * Execute a callback with global tenant scope bypassed (e.g. Super Admin queries / CLI commands).
     */
    public function withoutScope(callable $callback): mixed
    {
        $previous = $this->bypassScope;
        $this->bypassScope = true;

        try {
            return $callback();
        } finally {
            $this->bypassScope = $previous;
        }
    }

    /**
     * Verify if a given user belongs to the currently active tenant.
     */
    public function userCanAccess(User $user, Tenant $tenant): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        return $user->tenants()
            ->withoutGlobalScopes()
            ->where('tenants.id', $tenant->id)
            ->wherePivot('status', 'active')
            ->exists();
    }

    /**
     * Extension hook for future database-per-tenant isolation.
     */
    protected function configureTenantConnection(Tenant $tenant): void
    {
        $connectionName = $tenant->database_connection;
        if (! $connectionName || ! Config::has("database.connections.{$connectionName}")) {
            return;
        }

        Config::set("database.connections.{$connectionName}.database", $tenant->database_name);
        DB::purge($connectionName);
    }

    /**
     * Storage root path strictly isolated by tenant UUID.
     */
    public function privateStoragePath(?Tenant $tenant = null): string
    {
        $target = $tenant ?? $this->tenant;
        if (! $target) {
            throw new \RuntimeException('No active tenant context for private storage path.');
        }

        return 'tenants/'.$target->uuid;
    }

    public function publicStoragePath(?Tenant $tenant = null): string
    {
        $target = $tenant ?? $this->tenant;
        if (! $target) {
            throw new \RuntimeException('No active tenant context for public storage path.');
        }

        return 'tenants/'.$target->uuid;
    }
}
