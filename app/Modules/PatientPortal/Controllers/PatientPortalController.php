<?php

namespace App\Modules\PatientPortal\Controllers;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Pharmacy\Medicine;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\Prescription;
use App\Modules\Clinical\Services\AppointmentService;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Models\LaboratoryTestPackage;
use App\Modules\PatientPortal\Models\PatientAddress;
use App\Modules\PatientPortal\Models\PatientDependent;
use App\Modules\PatientPortal\Models\PatientOnlineOrder;
use App\Modules\PatientPortal\Models\PatientPortalPreference;
use App\Modules\PatientPortal\Models\PatientSupportMessage;
use App\Modules\PatientPortal\Models\PatientSupportTicket;
use App\Modules\PatientPortal\Services\PatientPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientPortalController extends Controller
{
    public function __construct(
        protected PatientPortalService $portal
    ) {}

    // Public Patient Registration
    public function showRegister(): View
    {
        return view('patient.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,15}$/', 'unique:users,mobile'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'dpdp_consent' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $u = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'mobile' => trim($data['mobile']),
                'password' => Hash::make($data['password']),
                'user_type' => 'patient',
                'is_active' => true,
                'dpdp_consent_at' => now(),
                'dpdp_consent_version' => config('fastmedi.dpdp_policy_version', '2026.1'),
            ]);
            $role = Role::where('slug', 'patient')->whereNull('tenant_id')->first();
            if ($role) {
                DB::table('user_roles')->insert(['tenant_id' => null, 'user_id' => $u->id, 'role_id' => $role->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            PatientPortalPreference::forUser($u->id);

            return $u;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('patient.dashboard')->with('status', 'Welcome to FastMedi Patient Portal!');
    }

    public function dashboard(Request $request): View
    {
        return view('patient.dashboard', $this->portal->dashboardData($request->user()));
    }

    public function discover(Request $request): View
    {
        $type = $request->query('type');
        $search = trim((string) $request->query('q', ''));
        $providers = $this->portal->discoverProviders($type ?: null, $search ?: null);
        $doctors = (! $type || in_array($type, ['clinic', 'hospital', 'doctor'], true))
            ? $this->portal->discoverDoctors($search ?: null)
            : collect();

        return view('patient.discover', compact('providers', 'doctors', 'type', 'search'));
    }

    public function appointments(Request $request): View
    {
        $patientIds = $this->portal->authorizedPatientIds($request->user());
        $appointments = empty($patientIds) ? collect() : Appointment::withoutGlobalScopes()
            ->with([
                'doctor' => fn ($q) => $q->withoutGlobalScopes(),
                'tenant',
                'branch' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->whereIn('patient_id', $patientIds)
            ->latest('appointment_date')->get();

        $doctors = $this->portal->discoverDoctors();

        return view('patient.appointments', compact('appointments', 'doctors'));
    }

    public function bookAppointment(Request $request, AppointmentService $service): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'slot_start' => ['required', 'date_format:H:i'],
            'chief_complaint' => ['nullable', 'string', 'max:500'],
        ]);

        $doctor = Doctor::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereHas('tenant', fn ($t) => $t->where('status', TenantStatus::ACTIVE->value))
            ->findOrFail($data['doctor_id']);

        // Ensure a linked PatientProfile + clinical Patient exist inside that clinic tenant for this user
        $profile = \App\Models\PatientProfile::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $doctor->tenant_id, 'user_id' => $user->id],
            [
                'branch_id' => $doctor->branch_id,
                'uhid' => 'PT-'.$user->id.'-'.random_int(100, 999),
                'full_name' => $user->name,
                'mobile' => $user->mobile,
                'email' => $user->email,
                'dpdp_consent_given' => true,
                'dpdp_consent_at' => now(),
            ]
        );

        $patient = Patient::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $doctor->tenant_id, 'patient_profile_id' => $profile->id],
            [
                'branch_id' => $doctor->branch_id,
                'patient_code' => 'PAT-P'.$user->id.'-'.random_int(10, 99),
                'full_name' => $user->name,
                'mobile' => $user->mobile ?: '0000000000',
                'email' => $user->email,
                'dpdp_consent' => true,
                'dpdp_consent_at' => now(),
            ]
        );

        $appt = $service->book([
            'tenant_id' => $doctor->tenant_id,
            'branch_id' => $doctor->branch_id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => $data['appointment_date'],
            'slot_start' => $data['slot_start'],
            'booking_source' => 'patient_portal',
            'chief_complaint' => $data['chief_complaint'] ?? null,
        ], $user);

        return back()->with('status', "Appointment {$appt->appointment_number} booked (Token #{$appt->token_number})!");
    }

    public function cancelAppointment(Request $request, int $id, AppointmentService $service): RedirectResponse
    {
        $patientIds = $this->portal->authorizedPatientIds($request->user());
        $appt = Appointment::withoutGlobalScopes()->whereIn('patient_id', $patientIds)->findOrFail($id);
        $service->transition($appt, 'cancelled', $request->user(), 'Cancelled by patient via portal.');

        return back()->with('status', "Appointment {$appt->appointment_number} cancelled.");
    }

    public function prescriptions(Request $request): View
    {
        $patientIds = $this->portal->authorizedPatientIds($request->user());
        $prescriptions = empty($patientIds) ? collect() : Prescription::withoutGlobalScopes()
            ->with([
                'doctor' => fn ($q) => $q->withoutGlobalScopes(),
                'items',
                'tenant',
            ])
            ->whereIn('patient_id', $patientIds)
            ->where('status', 'finalized')
            ->latest('prescription_date')->get();

        return view('patient.prescriptions', compact('prescriptions'));
    }

    public function reports(Request $request): View
    {
        $patientIds = $this->portal->authorizedPatientIds($request->user());
        $orders = empty($patientIds) ? collect() : LaboratoryOrder::withoutGlobalScopes()
            ->with([
                'samples' => fn ($q) => $q->withoutGlobalScopes(),
                'items',
                'tenant',
                'report' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->whereIn('patient_id', $patientIds)
            ->latest('order_date')->get();

        $releasedReports = empty($patientIds) ? collect() : LaboratoryReport::withoutGlobalScopes()
            ->with([
                'order' => fn ($q) => $q->withoutGlobalScopes()->with('results'),
                'approver',
                'tenant',
            ])
            ->whereIn('patient_id', $patientIds)
            ->where('status', 'released')
            ->latest('released_at')->get();

        $availableTests = LaboratoryTest::withoutGlobalScopes()->with('tenant')
            ->where('is_active', true)
            ->whereHas('tenant', fn ($t) => $t->where('status', TenantStatus::ACTIVE->value))
            ->orderBy('name')->take(25)->get();

        return view('patient.reports', compact('orders', 'releasedReports', 'availableTests'));
    }

    public function medicines(Request $request): View
    {
        $pharmacies = $this->portal->discoverProviders('medical_store');
        $selectedPharmacyId = $request->integer('pharmacy_id') ?: $pharmacies->first()?->id;

        $medicines = $selectedPharmacyId
            ? Medicine::withoutGlobalScopes()
                ->where('tenant_id', $selectedPharmacyId)
                ->where('is_active', true)
                ->withSum(['batches as sellable_stock' => fn ($q) => $q->withoutGlobalScopes()->where('status', 'active')->whereDate('expiry_date', '>=', now()->toDateString())], 'available_quantity')
                ->orderBy('name')->get()
            : collect();

        $orders = PatientOnlineOrder::with(['pharmacy', 'items'])
            ->where('user_id', $request->user()->id)->latest()->get();

        $addresses = PatientAddress::where('user_id', $request->user()->id)->get();
        $dependents = PatientDependent::where('guardian_user_id', $request->user()->id)->get();

        return view('patient.medicines', compact('pharmacies', 'selectedPharmacyId', 'medicines', 'orders', 'addresses', 'dependents'));
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,upi,card,netbanking'],
            'dependent_id' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::exists('patient_dependents', 'id')->where('guardian_user_id', $request->user()->id),
            ],
            'prescription_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
        ]);

        $filteredItems = collect($data['items'])->filter(fn ($r) => (int) ($r['quantity'] ?? 0) > 0)->values()->all();
        $data['items'] = $filteredItems;

        $order = $this->portal->placeMedicineOrder($request->user(), $data, $request->file('prescription_file'));

        return back()->with('status', "Medicine order {$order->order_number} placed ({$order->status}).");
    }

    public function cancelOrder(Request $request, PatientOnlineOrder $order): RedirectResponse
    {
        abort_unless((int) $order->user_id === $request->user()->id, 404);
        abort_if(in_array($order->status, ['out_for_delivery', 'delivered', 'cancelled'], true), 422, 'Order can no longer be cancelled.');
        $order->update(['status' => 'cancelled', 'cancellation_reason' => 'Cancelled by patient']);

        return back()->with('status', "Order {$order->order_number} cancelled.");
    }

    public function payments(Request $request): View
    {
        $patientIds = $this->portal->authorizedPatientIds($request->user());
        $invoices = empty($patientIds) ? collect() : ClinicInvoice::withoutGlobalScopes()
            ->with(['tenant', 'payments'])
            ->whereIn('patient_id', $patientIds)
            ->latest('invoice_date')->get();

        $orders = PatientOnlineOrder::with('pharmacy')->where('user_id', $request->user()->id)->latest()->get();

        return view('patient.payments', compact('invoices', 'orders'));
    }

    public function healthRecords(Request $request): View
    {
        return view('patient.health-records', $this->portal->buildHealthRecords($request->user()));
    }

    public function dependents(Request $request): View
    {
        $dependents = PatientDependent::where('guardian_user_id', $request->user()->id)->latest()->get();

        return view('patient.dependents', compact('dependents'));
    }

    public function storeDependent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:20'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'authorization_confirmed' => ['accepted'],
        ]);

        PatientDependent::create([
            'guardian_user_id' => $request->user()->id,
            'full_name' => $data['full_name'],
            'relationship' => $data['relationship'],
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'blood_group' => $data['blood_group'] ?? null,
            'authorization_confirmed' => true,
            'authorized_at' => now(),
        ]);

        return back()->with('status', 'Authorized dependent profile added.');
    }

    public function destroyDependent(Request $request, PatientDependent $dependent): RedirectResponse
    {
        abort_unless((int) $dependent->guardian_user_id === $request->user()->id, 404);
        $dependent->delete();

        return back()->with('status', 'Dependent profile removed.');
    }

    public function support(Request $request): View
    {
        $tickets = PatientSupportTicket::with('messages.sender')
            ->where('user_id', $request->user()->id)->latest()->get();

        return view('patient.support', compact('tickets'));
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:2000'],
            'priority' => ['nullable', 'in:normal,high'],
        ]);

        $ticket = PatientSupportTicket::create([
            'ticket_number' => 'SUP-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'open',
        ]);

        PatientSupportMessage::create([
            'ticket_id' => $ticket->id,
            'sender_user_id' => $request->user()->id,
            'message' => $data['message'],
        ]);

        return back()->with('status', "Support ticket {$ticket->ticket_number} submitted.");
    }

    public function replyTicket(Request $request, PatientSupportTicket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === $request->user()->id, 404);
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        PatientSupportMessage::create([
            'ticket_id' => $ticket->id,
            'sender_user_id' => $request->user()->id,
            'message' => $data['message'],
        ]);

        return back()->with('status', 'Reply added to ticket.');
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $prefs = PatientPortalPreference::forUser($user->id);
        $addresses = PatientAddress::where('user_id', $user->id)->get();

        return view('patient.profile', compact('user', 'prefs', 'addresses'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'preferred_language' => ['required', 'in:en,hi,mr,ta,te,bn'],
        ]);

        $user->update(['name' => $data['name'], 'mobile' => $data['mobile']]);
        PatientPortalPreference::forUser($user->id)->update([
            'preferred_language' => $data['preferred_language'],
            'email_notifications' => $request->boolean('email_notifications'),
            'sms_notifications' => $request->boolean('sms_notifications'),
            'whatsapp_notifications' => $request->boolean('whatsapp_notifications'),
            'appointment_reminders' => $request->boolean('appointment_reminders'),
            'report_alerts' => $request->boolean('report_alerts'),
            'order_updates' => $request->boolean('order_updates'),
        ]);

        return back()->with('status', 'Profile & notification preferences updated.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'address_line' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pin_code' => ['required', 'regex:/^\d{6}$/'],
        ]);
        PatientAddress::create(array_merge($data, ['user_id' => $request->user()->id]));

        return back()->with('status', 'Delivery / collection address saved.');
    }
}
