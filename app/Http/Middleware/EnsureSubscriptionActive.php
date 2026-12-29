<?php

namespace App\Http\Middleware;

use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->is_super_admin && $this->tenantContext->isImpersonating()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->get();
        if (! $tenant || ! $tenant->hasActiveSubscription()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'An active subscription is required.'], 402);
            }

            return redirect()->route('owner.subscription.index')
                ->with('error', 'Your subscription has expired or is inactive. Please renew to continue.');
        }

        return $next($request);
    }
}
