<?php

namespace App\Modules\Laboratory\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratorySample;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LabApiController extends Controller
{
    public function tests(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $request->user()->primaryTenant();
        abort_unless($tenant !== null, 403);

        $data = $context->runFor($tenant, fn () => LaboratoryTest::where('is_active', true)->get(['uuid', 'code', 'name', 'category', 'sample_type', 'price']));

        return response()->json(['data' => $data]);
    }

    public function orders(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $request->user()->primaryTenant();
        abort_unless($tenant !== null, 403);

        $data = $context->runFor($tenant, fn () => LaboratoryOrder::with('patient:id,patient_code,full_name')->latest()->take(25)->get(['id', 'uuid', 'patient_id', 'order_number', 'order_date', 'status', 'grand_total']));

        return response()->json(['data' => $data]);
    }

    public function samples(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $request->user()->primaryTenant();
        abort_unless($tenant !== null, 403);

        $data = $context->runFor($tenant, fn () => LaboratorySample::latest()->take(25)->get(['uuid', 'sample_code', 'sample_type', 'status', 'collected_at']));

        return response()->json(['data' => $data]);
    }

    public function reports(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $request->user()->primaryTenant();
        abort_unless($tenant !== null, 403);

        $data = $context->runFor($tenant, fn () => LaboratoryReport::where('status', 'released')->latest()->take(25)->get(['uuid', 'report_number', 'status', 'released_at', 'verification_token']));

        return response()->json(['data' => $data]);
    }
}
