<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Audit\AuditLogService;
use App\Services\Subscription\SubscriptionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SubscriptionService $subscriptionService,
        protected AuditLogService $auditLog,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Branch::class);

        $tenant = $this->tenantContext->get();
        $branches = Branch::latest('is_main')->latest()->paginate(15);

        return view('owner.branches.index', [
            'branches' => $branches,
            'branchLimit' => $tenant->effectiveBranchLimit(),
            'canAddBranch' => $this->subscriptionService->canAddBranch($tenant),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Branch::class);

        $tenant = $this->tenantContext->get();
        if (! $this->subscriptionService->canAddBranch($tenant)) {
            return back()->withErrors(['branch' => 'Branch limit reached for your current subscription plan. Please upgrade to add more branches.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('branches', 'code')->where('tenant_id', $tenant->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'address_line_1' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'string', 'regex:/^\d{6}$/'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = true;

        $branch = Branch::create($data);

        $this->auditLog->log('branch.created', 'branches', "Created branch '{$branch->name}' ({$branch->code}).", $branch);

        return back()->with('status', "Branch '{$branch->name}' created successfully.");
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        Gate::authorize('update', $branch);

        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('branches', 'code')->where('tenant_id', $tenant->id)->ignore($branch->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'address_line_1' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'string', 'regex:/^\d{6}$/'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $branch->is_main ? true : $request->boolean('is_active');

        $branch->update($data);

        $this->auditLog->log('branch.updated', 'branches', "Updated branch '{$branch->name}' ({$branch->code}).", $branch);

        return back()->with('status', "Branch '{$branch->name}' updated.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        Gate::authorize('delete', $branch);

        $name = $branch->name;
        $branch->delete();

        $this->auditLog->log('branch.deleted', 'branches', "Deleted branch '{$name}'.", $branch);

        return back()->with('status', "Branch '{$name}' removed.");
    }
}
