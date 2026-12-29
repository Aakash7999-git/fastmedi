<?php

namespace App\Services\RBAC;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    public function userHasPermission(User $user, string $permission, ?int $tenantId = null): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        $resolvedTenantId = $tenantId ?? app(TenantContext::class)->id();
        if (! $resolvedTenantId) {
            return false;
        }

        // Verify user actually belongs to this tenant actively.
        $membership = DB::table('tenant_users')
            ->where('tenant_id', $resolvedTenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return false;
        }

        // Business Owner has full access to non-platform tenant permissions.
        if ((bool) $membership->is_owner && ! str_starts_with($permission, 'platform_settings.') && ! str_starts_with($permission, 'businesses.approve')) {
            return true;
        }

        $permissions = $this->getUserPermissions($user, $resolvedTenantId);

        return in_array($permission, $permissions, true);
    }

    /**
     * @return array<int, string>
     */
    public function getUserPermissions(User $user, int $tenantId): array
    {
        $cacheKey = "user_perms:{$user->id}:tenant:{$tenantId}";

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($user, $tenantId) {
            return DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('user_roles.user_id', $user->id)
                ->where('roles.is_active', true)
                ->where(function ($query) use ($tenantId) {
                    $query->where('user_roles.tenant_id', $tenantId)
                        ->orWhereNull('user_roles.tenant_id');
                })
                ->pluck('permissions.name')
                ->unique()
                ->values()
                ->all();
        });
    }

    public function forgetUserCache(int $userId, ?int $tenantId = null): void
    {
        if ($tenantId !== null) {
            Cache::forget("user_perms:{$userId}:tenant:{$tenantId}");

            return;
        }

        $tenantIds = DB::table('tenant_users')
            ->where('user_id', $userId)
            ->pluck('tenant_id');

        foreach ($tenantIds as $id) {
            Cache::forget("user_perms:{$userId}:tenant:{$id}");
        }
    }

    public function forgetRoleCache(Role $role): void
    {
        $assignments = DB::table('user_roles')
            ->where('role_id', $role->id)
            ->get(['user_id', 'tenant_id']);

        foreach ($assignments as $assignment) {
            $this->forgetUserCache((int) $assignment->user_id, $assignment->tenant_id ? (int) $assignment->tenant_id : null);
        }
    }

    public function assignRole(User $user, Role $role, ?int $tenantId = null, ?int $assignedBy = null): void
    {
        DB::table('user_roles')->updateOrInsert(
            [
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'role_id' => $role->id,
            ],
            [
                'assigned_by' => $assignedBy,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $this->forgetUserCache($user->id, $tenantId);
    }

    public function syncUserRolesForTenant(User $user, array $roleIds, int $tenantId, ?int $assignedBy = null): void
    {
        DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where('tenant_id', $tenantId)
            ->delete();

        foreach (array_unique($roleIds) as $roleId) {
            DB::table('user_roles')->insert([
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'role_id' => $roleId,
                'assigned_by' => $assignedBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->forgetUserCache($user->id, $tenantId);
    }

    public function groupedPermissions(): \Illuminate\Support\Collection
    {
        return Permission::query()
            ->orderBy('module')
            ->orderBy('action')
            ->get()
            ->groupBy('module');
    }
}
