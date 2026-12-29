<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        $user = $request->user();
        $tenant = $tenantContext->get();
        $roles = $user->rolesForTenant($tenant?->id);
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $recentLogins = $user->loginActivities()->take(5)->get();

        return view('staff.dashboard', compact('user', 'tenant', 'roles', 'branches', 'recentLogins'));
    }
}
