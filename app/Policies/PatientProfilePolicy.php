<?php

namespace App\Policies;

use App\Models\PatientProfile;
use App\Models\User;
use App\Services\Tenant\TenantContext;

class PatientProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patients.view');
    }

    public function view(User $user, PatientProfile $patient): bool
    {
        $tenantId = app(TenantContext::class)->id();
        if ($user->isPatient()) {
            return (int) $patient->user_id === $user->id;
        }

        return $tenantId !== null
            && (int) $patient->tenant_id === $tenantId
            && $user->hasPermission('patients.view');
    }
}
