<?php

namespace App\Modules\Clinical\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\Consultation;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Models\PatientMedicalHistory;
use App\Modules\Clinical\Models\PatientQueue;
use App\Modules\Clinical\Models\Prescription;
use App\Modules\Clinical\Services\AppointmentService;
use App\Modules\Clinical\Services\ConsultationAndPrescriptionService;
use App\Modules\Clinical\Services\PharmacyBridgeService;
use App\Models\Branch;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientClinicalController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AppointmentService $appointments,
        protected ConsultationAndPrescriptionService $clinical,
        protected PharmacyBridgeService $pharmacyBridge,
    ) {}

    public function patients(Request $request): View
    {
        $query = Patient::with(['branch'])->withCount(['appointments', 'consultations']);
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$search}%")
                ->orWhere('patient_code', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%"));
        }

        return view('modules.clinic.patients', [
            'patients' => $query->latest()->paginate(20)->withQueryString(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storePatient(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'full_name' => ['required', 'string', 'max:160'],
            'mobile' => ['required', 'string', 'max:25'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:25'],
            'dpdp_consent' => ['nullable', 'boolean'],
        ]);

        // Duplicate patient detection (same name + mobile)
        $dup = Patient::whereRaw('LOWER(full_name) = ?', [strtolower(trim($data['full_name']))])
            ->where('mobile', trim($data['mobile']))
            ->exists();
        if ($dup && ! $request->boolean('allow_duplicate')) {
            return back()->withInput()->withErrors(['mobile' => 'A patient with the same name and mobile number is already registered.']);
        }

        $data['tenant_id'] = $tenant->id;
        $data['patient_code'] = $this->clinical->generateUniquePatientCode($tenant->id);
        $data['dpdp_consent'] = $request->boolean('dpdp_consent');
        $data['dpdp_consent_at'] = $data['dpdp_consent'] ? now() : null;

        $patient = Patient::create($data);

        return redirect()->route('clinic.patients.show', $patient)
            ->with('status', "Patient {$patient->full_name} registered ({$patient->patient_code}).");
    }

    public function showPatient(Patient $patient): View
    {
        $patient->load([
            'allergies', 'medicalHistories', 'vitals.recorder',
            'appointments.doctor', 'consultations.doctor',
            'prescriptions.doctor', 'prescriptions.items',
            'admissions.ward', 'admissions.bed', 'invoices',
        ]);
        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();

        return view('modules.clinic.patient-profile', compact('patient', 'doctors'));
    }

    public function updatePatient(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'mobile' => ['required', 'string', 'max:25'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:25'],
        ]);

        $patient->update($data);

        return back()->with('status', "Patient '{$patient->full_name}' updated.");
    }

    public function addAllergy(Request $request, Patient $patient): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'allergen' => ['required', 'string', 'max:150'],
            'severity' => ['required', 'in:mild,moderate,severe'],
            'reaction' => ['nullable', 'string', 'max:255'],
        ]);
        PatientAllergy::create(array_merge($data, [
            'tenant_id' => $tenant->id,
            'patient_id' => $patient->id,
            'recorded_by' => $request->user()->id,
        ]));

        return back()->with('status', 'Patient allergy recorded.');
    }

    public function addHistory(Request $request, Patient $patient): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'category' => ['required', 'in:condition,surgical,family,medication,illness'],
            'title' => ['required', 'string', 'max:200'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
        PatientMedicalHistory::create(array_merge($data, [
            'tenant_id' => $tenant->id,
            'patient_id' => $patient->id,
            'recorded_date' => now()->toDateString(),
            'recorded_by' => $request->user()->id,
        ]));

        return back()->with('status', 'Medical history entry added.');
    }

    public function recordVitals(Request $request, Patient $patient): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'heart_rate' => ['nullable', 'integer', 'between:20,260'],
            'temperature_c' => ['nullable', 'numeric', 'between:30,45'],
            'respiratory_rate' => ['nullable', 'integer', 'between:5,80'],
            'spo2' => ['nullable', 'integer', 'between:40,100'],
            'height_cm' => ['nullable', 'numeric', 'between:30,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:0.5,350'],
            'consultation_id' => ['nullable', 'integer'],
            'admission_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $data['branch_id'] = $patient->branch_id;
        $data['patient_id'] = $patient->id;
        $this->clinical->recordVitals($data, $request->user());

        return back()->with('status', 'Patient vitals recorded with timestamp.');
    }

    public function appointments(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $appointments = Appointment::with(['patient', 'doctor', 'department', 'queueEntry'])
            ->when($request->query('doctor_id'), fn ($q, $id) => $q->where('doctor_id', $id))
            ->whereDate('appointment_date', $date)
            ->orderBy('slot_start')
            ->get();

        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();
        $patients = Patient::orderBy('full_name')->take(200)->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('modules.clinic.appointments', compact('appointments', 'doctors', 'patients', 'branches', 'date'));
    }

    public function availableSlots(Request $request): JsonResponse
    {
        $doctor = Doctor::findOrFail($request->integer('doctor_id'));
        $date = $request->query('date', now()->toDateString());

        return response()->json(['slots' => $this->appointments->availableSlots($doctor, $date)]);
    }

    public function storeAppointment(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'appointment_date' => ['required', 'date'],
            'slot_start' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:120'],
            'type' => ['required', 'in:new,follow_up,walk_in'],
            'chief_complaint' => ['nullable', 'string', 'max:500'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $appt = $this->appointments->book($data, $request->user());

        return back()->with('status', "Appointment {$appt->appointment_number} booked (Token #{$appt->token_number}).");
    }

    public function updateAppointmentStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,checked_in,in_consultation,completed,cancelled,no_show'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $this->appointments->transition($appointment, $data['status'], $request->user(), $data['remarks'] ?? null);

        return back()->with('status', "Appointment updated to {$data['status']}.");
    }

    public function queue(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $queues = PatientQueue::with(['patient', 'doctor', 'appointment'])
            ->whereDate('queue_date', $date)
            ->orderBy('position')
            ->get();

        return view('modules.clinic.queue', compact('queues', 'date'));
    }

    public function tokenDisplay(): View
    {
        $queues = PatientQueue::with(['patient', 'doctor'])
            ->whereDate('queue_date', now()->toDateString())
            ->whereIn('status', ['waiting', 'called', 'in_consultation'])
            ->orderBy('position')
            ->get();

        return view('modules.clinic.token-display', compact('queues'));
    }

    public function startConsultation(Request $request, Appointment $appointment): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $consultation = Consultation::firstOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'tenant_id' => $tenant->id,
                'branch_id' => $appointment->branch_id,
                'doctor_id' => $appointment->doctor_id,
                'patient_id' => $appointment->patient_id,
                'consultation_date' => now()->toDateString(),
                'symptoms' => $appointment->chief_complaint,
                'status' => 'in_progress',
            ]
        );

        $this->appointments->transition($appointment, 'in_consultation', $request->user(), 'Started consultation.');

        return redirect()->route('clinic.consultations.show', $consultation);
    }

    public function showConsultation(Consultation $consultation): View
    {
        $consultation->load([
            'patient.allergies', 'patient.medicalHistories', 'patient.vitals',
            'patient.prescriptions.items', 'doctor', 'diagnoses', 'prescriptions.items',
        ]);
        $pharmacyMatches = $this->pharmacyBridge->searchAvailableMedicines('', 20);

        return view('modules.clinic.consultation', compact('consultation', 'pharmacyMatches'));
    }

    public function saveConsultation(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = $request->validate([
            'symptoms' => ['nullable', 'string', 'max:2000'],
            'clinical_observations' => ['nullable', 'string', 'max:3000'],
            'diagnosis_summary' => ['nullable', 'string', 'max:1000'],
            'icd_code' => ['nullable', 'string', 'max:30'],
            'treatment_plan' => ['nullable', 'string', 'max:2000'],
            'investigations_recommended' => ['nullable', 'string', 'max:1500'],
            'follow_up_date' => ['nullable', 'date'],
            'follow_up_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->clinical->saveConsultation($consultation, $data, $request->user(), $request->boolean('complete'));

        return back()->with('status', $request->boolean('complete') ? 'Consultation completed & logged.' : 'Consultation notes saved.');
    }

    public function prescriptions(): View
    {
        $prescriptions = Prescription::with(['patient', 'doctor', 'items'])
            ->latest('prescription_date')->latest()->paginate(20);
        $patients = Patient::orderBy('full_name')->get();
        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('modules.clinic.prescriptions', compact('prescriptions', 'patients', 'doctors', 'branches'));
    }

    public function storePrescription(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'consultation_id' => ['nullable', 'integer', 'exists:consultations,id'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
            'investigations' => ['nullable', 'string', 'max:1000'],
            'advice' => ['nullable', 'string', 'max:1000'],
            'follow_up_date' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_name' => ['required', 'string', 'max:200'],
            'items.*.generic_name' => ['nullable', 'string', 'max:200'],
            'items.*.dosage' => ['nullable', 'string', 'max:80'],
            'items.*.frequency' => ['nullable', 'string', 'max:80'],
            'items.*.duration' => ['nullable', 'string', 'max:60'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.food_instruction' => ['nullable', 'string', 'max:60'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $rx = $this->clinical->createPrescription($data, $data['items'], $request->user(), $request->boolean('finalize', true));

        return redirect()->route('clinic.prescriptions.show', $rx)
            ->with('status', "Prescription {$rx->prescription_number} created ({$rx->status}).");
    }

    public function showPrescription(Prescription $prescription): View
    {
        $tenant = $this->tenantContext->get()->load('profile');
        $prescription->load(['patient.allergies', 'doctor', 'items', 'authorizer']);

        return view('modules.clinic.prescription-print', compact('tenant', 'prescription'));
    }

    public function medicineLookup(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->pharmacyBridge->searchAvailableMedicines((string) $request->query('q', '')),
        ]);
    }
}
