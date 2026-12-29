<?php

namespace App\Http\Middleware;

use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        $user = $request->user();
        if ($user && $user->is_super_admin && $this->tenantContext->isImpersonating()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->get();
        if (! $tenant || ! $tenant->hasFeature($featureKey)) {
            abort(403, 'This feature is not included in your current subscription plan.');
        }

        return $next($request);
    }
}
