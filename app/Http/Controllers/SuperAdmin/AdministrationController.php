<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginActivity;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\RBAC\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdministrationController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLog,
        protected PermissionService $permissions,
    ) {}

    public function users(Request $request): View
    {
        $query = User::with(['tenants', 'roles'])->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        return view('super-admin.users.index', [
            'users' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function toggleUserStatus(User $user): RedirectResponse
    {
        abort_if($user->is_super_admin, 403, 'Cannot deactivate a Super Admin account here.');

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'activated' : 'deactivated';

        $this->auditLog->log("user.{$state}", 'users', "User {$user->email} was {$state}.", $user);

        return back()->with('status', "User {$user->email} {$state}.");
    }

    public function roles(): View
    {
        $roles = Role::with('permissions')->whereNull('tenant_id')->orderBy('name')->get();
        $groupedPermissions = $this->permissions->groupedPermissions();

        return view('super-admin.roles.index', compact('roles', 'groupedPermissions'));
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = Role::create([
            'tenant_id' => null,
            'name' => $data['name'],
            'slug' => Str::slug($data['name'], '_'),
            'description' => $data['description'] ?? null,
            'scope' => 'global',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        $this->auditLog->log('role.created', 'roles', "Created global role '{$role->name}'.", $role);

        return back()->with('status', "Global role '{$role->name}' created.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->isGlobal(), 403);

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        $this->permissions->forgetRoleCache($role);

        $this->auditLog->log('role.permissions_updated', 'roles', "Updated permissions for global role '{$role->name}'.", $role);

        return back()->with('status', "Permissions updated for {$role->name}.");
    }

    public function settings(): View
    {
        $settings = PlatformSetting::all()->keyBy('key');

        return view('super-admin.settings.index', compact('settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:100'],
            'support_email' => ['required', 'email', 'max:150'],
            'default_currency' => ['required', 'string', 'max:10'],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'platform_gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'otp_provider' => ['required', 'in:log,msg91,twilio,fast2sms'],
            'dpdp_policy_version' => ['required', 'string', 'max:20'],
            'allow_self_registration' => ['nullable', 'boolean'],
            'require_manual_approval' => ['nullable', 'boolean'],
        ]);

        PlatformSetting::setValue('platform_name', $data['platform_name'], 'general', 'string', 'Platform Name');
        PlatformSetting::setValue('support_email', $data['support_email'], 'general', 'string', 'Support Email');
        PlatformSetting::setValue('default_currency', $data['default_currency'], 'billing', 'string', 'Default Currency');
        PlatformSetting::setValue('default_trial_days', $data['default_trial_days'], 'billing', 'integer', 'Default Trial Days');
        PlatformSetting::setValue('platform_gst_rate', $data['platform_gst_rate'], 'billing', 'float', 'Platform GST Rate (%)');
        PlatformSetting::setValue('otp_provider', $data['otp_provider'], 'security', 'string', 'OTP Provider');
        PlatformSetting::setValue('dpdp_policy_version', $data['dpdp_policy_version'], 'compliance', 'string', 'DPDP Policy Version');
        PlatformSetting::setValue('allow_self_registration', $request->boolean('allow_self_registration'), 'onboarding', 'boolean', 'Allow Self Registration');
        PlatformSetting::setValue('require_manual_approval', $request->boolean('require_manual_approval'), 'onboarding', 'boolean', 'Require Manual Business Approval');

        $this->auditLog->log('platform_settings.updated', 'platform_settings', 'Updated global platform settings.');

        return back()->with('status', 'Global platform settings saved successfully.');
    }

    public function auditLogs(Request $request): View
    {
        $query = AuditLog::with(['user', 'tenant', 'impersonator'])->latest('created_at');

        if ($module = $request->query('module')) {
            $query->where('module', $module);
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%");
            });
        }

        $loginActivities = LoginActivity::with(['user', 'tenant'])
            ->latest('logged_in_at')
            ->take(25)
            ->get();

        return view('super-admin.audit-logs.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'loginActivities' => $loginActivities,
            'modules' => array_keys(config('fastmedi.permission_modules', [])),
        ]);
    }
}
