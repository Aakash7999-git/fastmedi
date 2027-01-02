<?php

namespace App\Modules\Clinical\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\ClinicalService;
use App\Modules\Clinical\Models\ClinicProfile;
use App\Modules\Clinical\Models\ConsultationRoom;
use App\Modules\Clinical\Models\Department;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\DoctorLeave;
use App\Modules\Clinical\Models\DoctorSchedule;
use App\Modules\Clinical\Services\ClinicalReportService;
use App\Models\Branch;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClinicController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected ClinicalReportService $reports,
    ) {}

    public function dashboard(Request $request): View
    {
        $tenant = $this->tenantContext->get();
        $from = $request->query('from', now()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $data = $this->reports->clinicDashboard($from, $to);

        return view('modules.clinic.dashboard', array_merge($data, compact('tenant', 'from', 'to')));
    }

    public function doctors(): View
    {
        $doctors = Doctor::with(['department', 'branch', 'room', 'schedules', 'leaves'])
            ->orderBy('name')->paginate(20);
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $rooms = ConsultationRoom::where('is_active', true)->orderBy('room_number')->get();

        return view('modules.clinic.doctors', compact('doctors', 'departments', 'branches', 'rooms'));
    }

    public function storeDoctor(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'consultation_room_id' => ['nullable', 'integer', 'exists:consultation_rooms,id'],
            'qualifications' => ['required', 'string', 'max:200'],
            'specialization' => ['required', 'string', 'max:150'],
            'registration_number' => ['required', 'string', 'max:100'],
            'registration_council' => ['nullable', 'string', 'max:150'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'follow_up_fee' => ['nullable', 'numeric', 'min:0'],
            'slot_duration_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'signature_text' => ['nullable', 'string', 'max:150'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $data['follow_up_fee'] = $data['follow_up_fee'] ?? 0;
        $data['experience_years'] = (int) ($data['experience_years'] ?? 0);
        Doctor::create($data);

        return back()->with('status', "Dr. {$data['name']} registered successfully.");
    }

    public function updateDoctor(Request $request, Doctor $doctor): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'qualifications' => ['required', 'string', 'max:200'],
            'specialization' => ['required', 'string', 'max:150'],
            'registration_number' => ['required', 'string', 'max:100'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'follow_up_fee' => ['nullable', 'numeric', 'min:0'],
            'slot_duration_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['follow_up_fee'] = (float) ($data['follow_up_fee'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $doctor->update($data);

        return back()->with('status', "Doctor '{$doctor->name}' updated.");
    }

    public function storeSchedule(Request $request, Doctor $doctor): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:120'],
            'max_patients' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        DoctorSchedule::create([
            'tenant_id' => $tenant->id,
            'doctor_id' => $doctor->id,
            'branch_id' => $doctor->branch_id,
            'day_of_week' => $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'slot_duration_minutes' => $data['slot_duration_minutes'] ?? $doctor->slot_duration_minutes,
            'max_patients' => $data['max_patients'] ?? 40,
        ]);

        return back()->with('status', "Schedule added for Dr. {$doctor->name}.");
    }

    public function destroySchedule(Doctor $doctor, DoctorSchedule $schedule): RedirectResponse
    {
        abort_unless((int) $schedule->doctor_id === $doctor->id, 404);
        $schedule->delete();

        return back()->with('status', 'Schedule slot removed.');
    }

    public function storeLeave(Request $request, Doctor $doctor): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        DoctorLeave::create(array_merge($data, ['tenant_id' => $tenant->id, 'doctor_id' => $doctor->id]));

        return back()->with('status', "Leave recorded for Dr. {$doctor->name}.");
    }

    public function destroyLeave(Doctor $doctor, DoctorLeave $leave): RedirectResponse
    {
        abort_unless((int) $leave->doctor_id === $doctor->id, 404);
        $leave->delete();

        return back()->with('status', 'Leave record removed.');
    }

    public function settings(): View
    {
        $tenant = $this->tenantContext->get();
        $profile = ClinicProfile::forTenant($tenant->id);
        $services = ClinicalService::orderBy('category')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $rooms = ConsultationRoom::with(['branch', 'department'])->orderBy('room_number')->get();

        return view('modules.clinic.settings', compact('tenant', 'profile', 'services', 'departments', 'branches', 'rooms'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $profile = ClinicProfile::forTenant($tenant->id);

        $data = $request->validate([
            'registration_number' => ['nullable', 'string', 'max:100'],
            'medical_council' => ['nullable', 'string', 'max:120'],
            'default_slot_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'default_registration_fee' => ['required', 'numeric', 'min:0'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'prescription_prefix' => ['required', 'string', 'max:20'],
            'prescription_footer' => ['nullable', 'string', 'max:500'],
        ]);
        $data['allow_walk_ins'] = $request->boolean('allow_walk_ins');
        $data['allow_online_booking'] = $request->boolean('allow_online_booking');
        $data['pharmacy_integration_enabled'] = $request->boolean('pharmacy_integration_enabled');
        $profile->update($data);

        return back()->with('status', 'Clinic settings updated.');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'category' => ['required', 'in:registration,consultation,procedure,investigation,room,nursing,other'],
            'name' => ['required', 'string', 'max:150'],
            'default_fee' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
        ]);
        ClinicalService::create(array_merge($data, ['tenant_id' => $tenant->id, 'tax_rate' => $data['tax_rate'] ?? 0]));

        return back()->with('status', 'Clinical service added.');
    }
}
