<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BusinessDocument;
use App\Models\PatientProfile;
use App\Services\Tenant\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        $tenant = $tenantContext->get();
        $tenant->load(['profile', 'currentSubscription.plan.features']);

        $branchesCount = Branch::count();
        $activeBranchesCount = Branch::where('is_active', true)->count();
        $staffCount = $tenant->users()->wherePivot('status', 'active')->count();
        $documentsCount = BusinessDocument::count();
        $verifiedDocumentsCount = BusinessDocument::where('status', 'verified')->count();
        $patientsCount = PatientProfile::count();

        $userLimit = $tenant->effectiveUserLimit();
        $branchLimit = $tenant->effectiveBranchLimit();

        $recentLogs = AuditLog::where('tenant_id', $tenant->id)
            ->with('user')
            ->latest('created_at')
            ->take(8)
            ->get();

        $branches = Branch::latest()->take(5)->get();

        return view('owner.dashboard', [
            'tenant' => $tenant,
            'subscription' => $tenant->currentSubscription,
            'stats' => [
                'branches' => $branchesCount,
                'active_branches' => $activeBranchesCount,
                'branch_limit' => $branchLimit,
                'staff' => $staffCount,
                'user_limit' => $userLimit,
                'documents' => $documentsCount,
                'verified_documents' => $verifiedDocumentsCount,
                'patients' => $patientsCount,
            ],
            'recentLogs' => $recentLogs,
            'branches' => $branches,
        ]);
    }
}
