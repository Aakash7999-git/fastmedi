<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\RBAC\PermissionService;
use App\Services\Subscription\SubscriptionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SubscriptionService $subscriptionService,
        protected PermissionService $permissions,
        protected AuditLogService $auditLog,
    ) {}

    public function index(): View
    {
        $tenant = $this->tenantContext->get();

        $staff = $tenant->users()
            ->with(['roles' => fn ($q) => $q->wherePivot('tenant_id', $tenant->id)])
            ->orderByDesc('tenant_users.is_owner')
            ->orderBy('users.name')
            ->paginate(15);

        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $roles = Role::where(function ($q) use ($tenant) {
            $q->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id);
        })
            ->whereNotIn('slug', ['super_admin', 'business_owner', 'patient'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('owner.staff.index', [
            'tenant' => $tenant,
            'staff' => $staff,
            'branches' => $branches,
            'roles' => $roles,
            'userLimit' => $tenant->effectiveUserLimit(),
            'canAddUser' => $this->subscriptionService->canAddUser($tenant),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        if (! $this->subscriptionService->canAddUser($tenant)) {
            return back()->withErrors(['user' => 'Staff user limit reached for your current subscription plan. Please upgrade to add more users.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'mobile' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{10,15}$/', 'unique:users,mobile'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'branch_id' => ['nullable', 'integer'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'employee_code' => ['nullable', 'string', 'max:40'],
        ]);

        // Ensure branch belongs strictly to current tenant.
        $branchId = null;
        if (! empty($data['branch_id'])) {
            $branch = Branch::where('id', $data['branch_id'])->where('tenant_id', $tenant->id)->first();
            abort_unless($branch !== null, 403, 'Invalid branch selected.');
            $branchId = $branch->id;
        }

        // Ensure role cannot escalate to super_admin or business_owner.
        $role = Role::where('id', $data['role_id'])
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id))
            ->whereNotIn('slug', ['super_admin', 'business_owner'])
            ->firstOrFail();

        DB::transaction(function () use ($tenant, $data, $branchId, $role, $request) {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'mobile' => $data['mobile'] ?? null,
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
                'user_type' => 'staff',
                'is_active' => true,
            ]);

            $tenant->users()->attach($user->id, [
                'branch_id' => $branchId,
                'is_owner' => false,
                'is_primary' => true,
                'status' => 'active',
                'employee_code' => $data['employee_code'] ?? ('EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT)),
                'designation' => $data['designation'] ?? $role->name,
                'joined_at' => now()->toDateString(),
            ]);

            $this->permissions->assignRole($user, $role, $tenant->id, $request->user()->id);

            $this->auditLog->log(
                'staff.created',
                'users',
                "Added staff member {$user->name} ({$role->name}).",
                $user,
                null,
                ['role' => $role->slug, 'branch_id' => $branchId],
                $tenant->id
            );
        });

        return back()->with('status', 'Staff member created and assigned successfully.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $membership = $tenant->users()->where('users.id', $user->id)->first();
        abort_unless($membership !== null, 404);
        abort_if((bool) $membership->pivot->is_owner, 403, 'Cannot suspend the business owner account.');

        $newStatus = $membership->pivot->status === 'active' ? 'inactive' : 'active';
        $tenant->users()->updateExistingPivot($user->id, ['status' => $newStatus]);
        $this->permissions->forgetUserCache($user->id, $tenant->id);

        $this->auditLog->log('staff.status_changed', 'users', "Set staff {$user->email} status to {$newStatus}.", $user);

        return back()->with('status', "Staff member status changed to {$newStatus}.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $membership = $tenant->users()->where('users.id', $user->id)->first();
        abort_unless($membership !== null, 404);
        abort_if((bool) $membership->pivot->is_owner, 403, 'Cannot alter owner role.');

        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $role = Role::where('id', $data['role_id'])
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id))
            ->whereNotIn('slug', ['super_admin', 'business_owner'])
            ->firstOrFail();

        $branchId = null;
        if (! empty($data['branch_id'])) {
            $branch = Branch::where('id', $data['branch_id'])->where('tenant_id', $tenant->id)->first();
            abort_unless($branch !== null, 403, 'Invalid branch selected.');
            $branchId = $branch->id;
        }

        $tenant->users()->updateExistingPivot($user->id, ['branch_id' => $branchId]);
        $this->permissions->syncUserRolesForTenant($user, [$role->id], $tenant->id, $request->user()->id);

        $this->auditLog->log('staff.role_updated', 'roles', "Updated role for {$user->email} to {$role->name}.", $user);

        return back()->with('status', "Updated role and branch for {$user->name}.");
    }
}
