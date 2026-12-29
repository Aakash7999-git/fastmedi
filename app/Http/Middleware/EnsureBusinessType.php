<?php

namespace App\Http\Middleware;

use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessType
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();
        if ($user && $user->is_super_admin && $this->tenantContext->isImpersonating()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->get();
        if (! $tenant) {
            abort(403, 'Active business workspace required.');
        }

        if (! in_array($tenant->business_type->value, $types, true)) {
            abort(403, 'This module is not enabled for your business type.');
        }

        return $next($request);
    }
}
