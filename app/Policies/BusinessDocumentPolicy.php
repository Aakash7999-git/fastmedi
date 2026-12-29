<?php

namespace App\Policies;

use App\Models\BusinessDocument;
use App\Models\User;
use App\Services\Tenant\TenantContext;

class BusinessDocumentPolicy
{
    public function view(User $user, BusinessDocument $document): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null
            && (int) $document->tenant_id === $tenantId
            && $user->hasPermission('documents.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('documents.create');
    }

    public function delete(User $user, BusinessDocument $document): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null
            && (int) $document->tenant_id === $tenantId
            && $user->hasPermission('documents.delete');
    }
}
