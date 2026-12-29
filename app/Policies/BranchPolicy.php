<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Services\Tenant\TenantContext;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('branches.view');
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->belongsToActiveTenant($branch) && $user->hasPermission('branches.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('branches.create');
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->belongsToActiveTenant($branch) && $user->hasPermission('branches.edit');
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $this->belongsToActiveTenant($branch) && ! $branch->is_main && $user->hasPermission('branches.delete');
    }

    protected function belongsToActiveTenant(Branch $branch): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $branch->tenant_id === $tenantId;
    }
}
