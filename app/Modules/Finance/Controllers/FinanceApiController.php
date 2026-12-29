<?php

namespace App\Modules\Finance\Controllers;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\AccountingEngineService;
use App\Modules\Finance\Services\BusinessAnalyticsService;
use App\Modules\Finance\Services\FinanceOperationsService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceApiController extends Controller
{
    public function __construct(
        protected FinanceOperationsService $ops,
        protected AccountingEngineService $accounting,
        protected BusinessAnalyticsService $analytics,
        protected TenantContext $tenantContext,
    ) {}

    protected function resolveActiveTenantId(Request $request, string $permission): int
    {
        $user = $request->user();
        abort_unless($user, 401);

        $tenant = $user->primaryTenant() ?? ($user->is_super_admin ? $this->tenantContext->get() : null);
        abort_unless($tenant && $tenant->status === TenantStatus::ACTIVE, 403, 'No active organization associated.');

        $this->tenantContext->set($tenant);
        abort_unless($user->is_super_admin || $user->hasPermission($permission, $tenant->id), 403, 'Forbidden.');

        return $tenant->id;
    }

    public function overview(Request $request): JsonResponse
    {
        $tenantId = $this->resolveActiveTenantId($request, 'finance_dashboard.view');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return response()->json($this->ops->overview($tenantId, $from, $to, $request->integer('branch_id') ?: null));
    }

    public function trialBalance(Request $request): JsonResponse
    {
        $tenantId = $this->resolveActiveTenantId($request, 'finance_reports.view');

        return response()->json($this->accounting->trialBalance($tenantId, $request->query('from'), $request->query('to')));
    }

    public function profitLoss(Request $request): JsonResponse
    {
        $tenantId = $this->resolveActiveTenantId($request, 'finance_reports.view');

        return response()->json($this->accounting->profitAndLoss($tenantId, $request->query('from'), $request->query('to')));
    }

    public function analytics(Request $request): JsonResponse
    {
        $tenantId = $this->resolveActiveTenantId($request, 'finance_analytics.view');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return response()->json($this->analytics->summary($tenantId, $from, $to));
    }
}
