<?php

namespace App\Modules\Clinical\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\ClinicalService;
use App\Modules\Clinical\Models\Department;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\HospitalWard;
use App\Modules\Clinical\Models\MedicationAdministration;
use App\Modules\Clinical\Models\NursingNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAdmission;
use App\Modules\Clinical\Services\ClinicalBillingService;
use App\Modules\Clinical\Services\ClinicalReportService;
use App\Modules\Clinical\Services\HospitalAdmissionService;
use App\Models\Branch;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HospitalAndBillingController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected HospitalAdmissionService $admissions,
        protected ClinicalBillingService $billing,
        protected ClinicalReportService $reports,
    ) {}

    public function hospitalDashboard(): View
    {
        $tenant = $this->tenantContext->get();
        $data = $this->reports->hospitalDashboard();

        return view('modules.hospital.dashboard', array_merge($data, compact('tenant')));
    }

    public function departments(): View
    {
        $departments = Department::with(['branch', 'doctors', 'wards'])->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('modules.hospital.departments', compact('departments', 'branches'));
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        Department::create(array_merge($data, ['tenant_id' => $tenant->id, 'code' => strtoupper($data['code'])]));

        return back()->with('status', "Department '{$data['name']}' created.");
    }

    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $department->update($data);

        return back()->with('status', "Department '{$department->name}' updated.");
    }

    public function destroyDepartment(Department $department): RedirectResponse
    {
        if ($department->doctors()->exists() || $department->wards()->exists()) {
            return back()->with('error', 'Cannot delete department with assigned doctors or wards.');
        }

        $name = $department->name;
        $department->delete();

        return back()->with('status', "Department '{$name}' removed.");
    }

    public function wards(): View
    {
        $wards = HospitalWard::with(['beds.activeAdmission.patient', 'department', 'branch'])->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('modules.hospital.wards', compact('wards', 'departments', 'branches'));
    }

    public function storeWard(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30'],
            'ward_type' => ['required', 'in:general,semi_private,private,maternity,pediatric'],
            'daily_charge' => ['required', 'numeric', 'min:0'],
            'initial_beds' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        [$ward, $bedCount] = DB::transaction(function () use ($tenant, $data) {
            $ward = HospitalWard::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $data['branch_id'],
                'department_id' => $data['department_id'] ?? null,
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'ward_type' => $data['ward_type'],
                'daily_charge' => $data['daily_charge'],
            ]);

            $bedCount = (int) ($data['initial_beds'] ?? 0);
            for ($i = 1; $i <= $bedCount; $i++) {
                HospitalBed::create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $ward->branch_id,
                    'ward_id' => $ward->id,
                    'bed_number' => $ward->code.'-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                    'daily_charge' => $ward->daily_charge,
                    'status' => 'available',
                ]);
            }

            return [$ward, $bedCount];
        });

        return back()->with('status', "Ward '{$ward->name}' created with {$bedCount} bed(s).");
    }

    public function storeBed(Request $request, HospitalWard $ward): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'bed_number' => ['required', 'string', 'max:30'],
            'daily_charge' => ['nullable', 'numeric', 'min:0'],
        ]);

        $bedNumber = strtoupper(trim($data['bed_number']));
        if (HospitalBed::where('ward_id', $ward->id)->where('bed_number', $bedNumber)->exists()) {
            return back()->withErrors(['bed_number' => "Bed {$bedNumber} already exists in {$ward->name}."]);
        }

        HospitalBed::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $ward->branch_id,
            'ward_id' => $ward->id,
            'bed_number' => $bedNumber,
            'daily_charge' => $data['daily_charge'] ?? $ward->daily_charge,
            'status' => 'available',
        ]);

        return back()->with('status', "Bed {$bedNumber} added to {$ward->name}.");
    }

    public function updateBedStatus(Request $request, HospitalBed $bed): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:available,maintenance'],
        ]);

        if ($bed->status === 'occupied') {
            return back()->with('error', "Bed {$bed->bed_number} is currently occupied and cannot be changed directly.");
        }

        $bed->update(['status' => $data['status']]);

        return back()->with('status', "Bed {$bed->bed_number} marked as {$data['status']}.");
    }

    public function admissions(Request $request): View
    {
        $query = PatientAdmission::with(['patient', 'doctor', 'ward', 'bed']);
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('admission_number', 'like', "%{$search}%")
                ->orWhereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$search}%")));
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $admissions = $query->latest('admitted_at')->paginate(20)->withQueryString();
        $patients = Patient::orderBy('full_name')->get();
        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();
        $availableBeds = HospitalBed::with('ward')->where('status', 'available')->orderBy('bed_number')->get();

        return view('modules.hospital.admissions', compact('admissions', 'patients', 'doctors', 'availableBeds'));
    }

    public function storeAdmission(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'bed_id' => ['required', 'integer', 'exists:hospital_beds,id'],
            'expected_discharge_date' => ['nullable', 'date'],
            'admission_notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['tenant_id'] = $tenant->id;
        $admission = $this->admissions->admit($data, $request->user());

        return redirect()->route('hospital.admissions.show', $admission)
            ->with('status', "Patient admitted ({$admission->admission_number}).");
    }

    public function showAdmission(PatientAdmission $admission): View
    {
        $admission->load([
            'patient.allergies', 'doctor', 'ward', 'bed', 'transfers.fromBed', 'transfers.toBed',
            'dischargeSummary', 'nursingNotes.nurse', 'medicationAdministrations.administrator', 'vitals.recorder',
        ]);
        $availableBeds = HospitalBed::with('ward')->where('status', 'available')->orderBy('bed_number')->get();

        return view('modules.hospital.admission-show', compact('admission', 'availableBeds'));
    }

    public function transferBed(Request $request, PatientAdmission $admission): RedirectResponse
    {
        $data = $request->validate([
            'to_bed_id' => ['required', 'integer', 'exists:hospital_beds,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $bed = HospitalBed::findOrFail($data['to_bed_id']);
        $this->admissions->transferBed($admission, $bed, $request->user(), $data['reason'] ?? null);

        return back()->with('status', "Patient transferred to bed {$bed->bed_number}.");
    }

    public function discharge(Request $request, PatientAdmission $admission): RedirectResponse
    {
        $data = $request->validate([
            'final_diagnosis' => ['required', 'string', 'max:1000'],
            'treatment_summary' => ['required', 'string', 'max:3000'],
            'discharge_medications' => ['nullable', 'string', 'max:2000'],
            'follow_up_instructions' => ['nullable', 'string', 'max:1500'],
            'condition_at_discharge' => ['required', 'string', 'max:60'],
        ]);
        $this->admissions->discharge($admission, $data, $request->user());

        return back()->with('status', "Discharge summary finalized and bed released.");
    }

    public function addNursingNote(Request $request, PatientAdmission $admission): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'shift' => ['required', 'in:morning,evening,night'],
            'note' => ['required', 'string', 'max:2000'],
            'is_handover' => ['nullable', 'boolean'],
        ]);
        NursingNote::create([
            'tenant_id' => $tenant->id,
            'admission_id' => $admission->id,
            'nurse_user_id' => $request->user()->id,
            'shift' => $data['shift'],
            'note' => $data['note'],
            'is_handover' => $request->boolean('is_handover'),
        ]);

        return back()->with('status', 'Nursing note recorded.');
    }

    public function administerMedication(Request $request, PatientAdmission $admission): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'medicine_name' => ['required', 'string', 'max:200'],
            'dosage' => ['required', 'string', 'max:80'],
            'route' => ['required', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        MedicationAdministration::create(array_merge($data, [
            'tenant_id' => $tenant->id,
            'admission_id' => $admission->id,
            'administered_by' => $request->user()->id,
            'administered_at' => now(),
        ]));

        return back()->with('status', 'Medication administration recorded.');
    }

    // Unified Clinic & Hospital Billing
    public function invoices(): View
    {
        $invoices = ClinicInvoice::with(['patient', 'doctor', 'branch'])->latest('invoice_date')->latest()->paginate(20);
        $patients = Patient::orderBy('full_name')->get();
        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $services = ClinicalService::where('is_active', true)->orderBy('name')->get();

        return view('modules.clinic.billing', compact('invoices', 'patients', 'doctors', 'branches', 'services'));
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'admission_id' => ['nullable', 'integer', 'exists:patient_admissions,id'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,upi,card,bank_transfer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.category' => ['required', 'string', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $invoice = $this->billing->createInvoice($data, $data['items'], $request->user());

        return redirect()->route('clinic.billing.show', $invoice)
            ->with('status', "Invoice {$invoice->invoice_number} generated.");
    }

    public function showInvoice(ClinicInvoice $invoice): View
    {
        $tenant = $this->tenantContext->get()->load('profile');
        $invoice->load(['patient', 'doctor', 'items', 'payments']);

        return view('modules.clinic.invoice-print', compact('tenant', 'invoice'));
    }

    public function recordPayment(Request $request, ClinicInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,upi,card,bank_transfer,refund'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        $payment = $this->billing->recordPayment($invoice, (float) $data['amount'], $data['payment_method'], $request->user(), $data['reference_number'] ?? null);

        return back()->with('status', "Payment receipt {$payment->receipt_number} recorded.");
    }
}
