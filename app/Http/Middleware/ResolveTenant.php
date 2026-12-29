<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active tenant strictly from server-side trusted state.
 * Never reads or trusts tenant_id supplied via query, body, or headers.
 */
class ResolveTenant
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenantContext->clear();

        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        // Super Admin tenant switching via server-side session only.
        if ($user->is_super_admin) {
            $impersonatedId = $request->session()->get('impersonated_tenant_id');
            if ($impersonatedId) {
                $tenant = Tenant::withoutGlobalScopes()->find((int) $impersonatedId);
                if ($tenant) {
                    $this->tenantContext->set($tenant, true, $user->id);
                } else {
                    $request->session()->forget('impersonated_tenant_id');
                }
            }

            return $next($request);
        }

        // Regular users: resolve strictly from active tenant_users membership.
        $activeTenantId = $request->session()->get('active_tenant_id');
        $tenant = null;

        if ($activeTenantId) {
            $tenant = $user->tenants()
                ->where('tenants.id', (int) $activeTenantId)
                ->wherePivot('status', 'active')
                ->first();
        }

        if (! $tenant) {
            $tenant = $user->primaryTenant();
            if ($tenant && $request->hasSession()) {
                $request->session()->put('active_tenant_id', $tenant->id);
            }
        }

        if ($tenant) {
            $this->tenantContext->set($tenant);
        }

        return $next($request);
    }
}
