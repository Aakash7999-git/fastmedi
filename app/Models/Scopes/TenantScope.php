<?php

namespace App\Models\Scopes;

use App\Services\Tenant\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        if ($context->check()) {
            $builder->where($model->qualifyColumn('tenant_id'), $context->id());

            return;
        }

        // Fail closed for HTTP requests when a tenant-owned model is queried without tenant context.
        // Super Admin and console commands must explicitly use TenantContext::withoutScope() or withoutGlobalScopes().
        if (! app()->runningInConsole() && ! auth()->check()) {
            return;
        }

        $user = auth()->user();
        if ($user && $user->is_super_admin) {
            return;
        }

        if (! app()->runningInConsole()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
