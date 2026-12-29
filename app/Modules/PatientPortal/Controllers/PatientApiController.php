<?php

namespace App\Modules\PatientPortal\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PatientPortal\Models\PatientDependent;
use App\Modules\PatientPortal\Models\PatientSupportTicket;
use App\Modules\PatientPortal\Services\PatientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientApiController extends Controller
{
    public function __construct(protected PatientPortalService $portal) {}

    public function dashboard(Request $request): JsonResponse
    {
        $data = $this->portal->dashboardData($request->user());

        return response()->json(['stats' => $data['stats'], 'timeline' => $data['timeline']]);
    }

    public function doctors(Request $request): JsonResponse
    {
        $doctors = $this->portal->discoverDoctors($request->query('q'));

        return response()->json(['data' => $doctors->map(fn ($d) => [
            'id' => $d->id, 'name' => $d->name, 'specialization' => $d->specialization,
            'consultation_fee' => (float) $d->consultation_fee, 'clinic' => $d->tenant?->name,
        ])]);
    }

    public function reports(Request $request): JsonResponse
    {
        $data = $this->portal->dashboardData($request->user());

        return response()->json(['data' => $data['releasedReports']->map(fn ($r) => [
            'report_number' => $r->report_number, 'status' => $r->status,
            'released_at' => $r->released_at, 'verification_token' => $r->verification_token,
        ])]);
    }

    public function dependents(Request $request): JsonResponse
    {
        $items = PatientDependent::where('guardian_user_id', $request->user()->id)->get(['uuid', 'full_name', 'relationship', 'blood_group']);

        return response()->json(['data' => $items]);
    }

    public function support(Request $request): JsonResponse
    {
        $tickets = PatientSupportTicket::where('user_id', $request->user()->id)->latest()->get(['ticket_number', 'category', 'subject', 'status', 'created_at']);

        return response()->json(['data' => $tickets]);
    }
}
