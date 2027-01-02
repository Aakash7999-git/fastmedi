<?php

namespace App\Modules\Laboratory\Controllers;

use App\Enums\BusinessType;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratorySample;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LabApiController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    protected function resolveAuthorizedTenant(Request $request, string $permission): Tenant
    {
        $user = $request->user();
        abort_unless($user, 401);

        $tenant = $user->primaryTenant() ?? ($user->is_super_admin ? $this->tenantContext->get() : null);
        abort_unless($tenant && $tenant->status === TenantStatus::ACTIVE, 403, 'No active organization associated.');

        $allowedTypes = [BusinessType::PATHOLOGY_LAB->value, BusinessType::HOSPITAL->value];
        abort_unless(
            ($user->is_super_admin && $this->tenantContext->isImpersonating())
                || in_array($tenant->business_type->value, $allowedTypes, true),
            403,
            'This module is not enabled for your business type.'
        );

        $this->tenantContext->set($tenant);
        abort_unless($user->is_super_admin || $user->hasPermission($permission, $tenant->id), 403, 'Forbidden.');

        return $tenant;
    }

    public function tests(Request $request): JsonResponse
    {
        $tenant = $this->resolveAuthorizedTenant($request, 'lab_catalogue.view');

        $data = $this->tenantContext->runFor($tenant, fn () => LaboratoryTest::where('is_active', true)->get(['uuid', 'code', 'name', 'category', 'sample_type', 'price']));

        return response()->json(['data' => $data]);
    }

    public function orders(Request $request): JsonResponse
    {
        $tenant = $this->resolveAuthorizedTenant($request, 'lab_orders.view');

        $data = $this->tenantContext->runFor($tenant, fn () => LaboratoryOrder::with('patient:id,patient_code,full_name')->latest()->take(25)->get(['id', 'uuid', 'patient_id', 'order_number', 'order_date', 'status', 'grand_total']));

        return response()->json(['data' => $data]);
    }

    public function samples(Request $request): JsonResponse
    {
        $tenant = $this->resolveAuthorizedTenant($request, 'lab_samples.view');

        $data = $this->tenantContext->runFor($tenant, fn () => LaboratorySample::latest()->take(25)->get(['uuid', 'sample_code', 'sample_type', 'status', 'collected_at']));

        return response()->json(['data' => $data]);
    }

    public function reports(Request $request): JsonResponse
    {
        $tenant = $this->resolveAuthorizedTenant($request, 'lab_reports.view');

        $data = $this->tenantContext->runFor($tenant, fn () => LaboratoryReport::where('status', 'released')->latest()->take(25)->get(['uuid', 'report_number', 'status', 'released_at', 'verification_token']));

        return response()->json(['data' => $data]);
    }
}
