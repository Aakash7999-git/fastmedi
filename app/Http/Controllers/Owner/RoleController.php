<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Audit\AuditLogService;
use App\Services\RBAC\PermissionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PermissionService $permissions,
        protected AuditLogService $auditLog,
    ) {}

    public function index(): View
    {
        $tenant = $this->tenantContext->get();

        $roles = Role::with('permissions')
            ->where(fn ($q) => $q->where('tenant_id', $tenant->id)->orWhereNull('tenant_id'))
            ->whereNotIn('slug', ['super_admin'])
            ->orderByRaw('tenant_id IS NULL DESC')
            ->orderBy('name')
            ->get();

        // Exclude platform-only permissions from tenant role editing.
        $groupedPermissions = Permission::whereNotIn('module', ['platform_settings', 'businesses'])
            ->orderBy('module')
            ->orderBy('action')
            ->get()
            ->groupBy('module');

        return view('owner.roles.index', compact('tenant', 'roles', 'groupedPermissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($data['name'], '_');
        if (in_array($slug, ['super_admin', 'business_owner'], true)) {
            return back()->withErrors(['name' => 'That role name is reserved.']);
        }

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'slug' => $slug.'_'.$tenant->id,
            'description' => $data['description'] ?? null,
            'scope' => 'tenant',
            'is_system' => false,
            'is_active' => true,
        ]);

        $allowedPermissionIds = $this->filterTenantAllowedPermissions($data['permissions'] ?? []);
        $role->permissions()->sync($allowedPermissionIds);

        $this->auditLog->log('role.created', 'roles', "Created custom role '{$role->name}'.", $role);

        return back()->with('status', "Custom role '{$role->name}' created.");
    }

    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        abort_unless((int) $role->tenant_id === (int) $tenant->id, 403, 'Global roles can only be modified by Super Admin. Create a custom role to tailor permissions.');

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $allowedPermissionIds = $this->filterTenantAllowedPermissions($data['permissions'] ?? []);
        $role->permissions()->sync($allowedPermissionIds);
        $this->permissions->forgetRoleCache($role);

        $this->auditLog->log('role.permissions_updated', 'roles', "Updated permissions for custom role '{$role->name}'.", $role);

        return back()->with('status', "Permissions updated for '{$role->name}'.");
    }

    protected function filterTenantAllowedPermissions(array $permissionIds): array
    {
        if (empty($permissionIds)) {
            return [];
        }

        return Permission::whereIn('id', $permissionIds)
            ->whereNotIn('module', ['platform_settings', 'businesses'])
            ->pluck('id')
            ->all();
    }
}
