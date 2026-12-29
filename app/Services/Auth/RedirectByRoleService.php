<?php

namespace App\Services\Auth;

use App\Enums\TenantStatus;
use App\Models\User;
use App\Services\Tenant\TenantContext;

class RedirectByRoleService
{
    public function routeFor(User $user): string
    {
        if ($user->is_super_admin) {
            if (app(TenantContext::class)->isImpersonating()) {
                return route('owner.dashboard');
            }

            return route('super-admin.dashboard');
        }

        if ($user->isPatient()) {
            return route('patient.dashboard');
        }

        $tenant = $user->primaryTenant();
        if (! $tenant) {
            return route('onboarding.status');
        }

        if ($tenant->status !== TenantStatus::ACTIVE) {
            return route('onboarding.status');
        }

        if ($user->isBusinessOwner($tenant->id)) {
            return route('owner.dashboard');
        }

        if ($user->hasRole('doctor', $tenant->id)) {
            return route('clinic.dashboard');
        }

        if ($user->hasRole('pharmacist', $tenant->id)) {
            return route('pharmacy.dashboard');
        }

        if ($user->hasRole('lab_technician', $tenant->id)) {
            return route('modules.pathology.dashboard');
        }

        return route('staff.dashboard');
    }
}
