<?php

namespace App\Http\Middleware;

use App\Enums\TenantStatus;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->is_super_admin && $this->tenantContext->isImpersonating()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->get();
        if (! $tenant) {
            if ($user->is_super_admin) {
                return redirect()->route('super-admin.dashboard')
                    ->with('info', 'Select a business to switch into its workspace.');
            }

            return redirect()->route('onboarding.status');
        }

        if ($tenant->status !== TenantStatus::ACTIVE) {
            return redirect()->route('onboarding.status');
        }

        return $next($request);
    }
}
