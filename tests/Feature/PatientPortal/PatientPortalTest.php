<?php

namespace Tests\Feature\PatientPortal;

use App\Models\PatientProfile;
use App\Models\Pharmacy\Medicine;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Services\LaboratoryWorkflowService;
use App\Modules\PatientPortal\Models\PatientDependent;
use App\Modules\PatientPortal\Models\PatientOnlineOrder;
use App\Modules\PatientPortal\Models\PatientSupportTicket;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function demoPatient(): User
    {
        return User::where('email', 'patient@demo.fastmedi.local')->firstOrFail();
    }

    private function createSecondPatient(string $email = 'patient2@test.fastmedi.local'): User
    {
        $user = User::create([
            'name' => 'Second Patient',
            'email' => $email,
            'mobile' => '9900001122',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123'),
            'user_type' => 'patient',
            'is_active' => true,
            'dpdp_consent_at' => now(),
            'dpdp_consent_version' => '2026.1',
        ]);

        $role = Role::where('slug', 'patient')->whereNull('tenant_id')->first();
        if ($role) {
            DB::table('user_roles')->insert([
                'tenant_id' => null,
                'user_id' => $user->id,
                'role_id' => $role->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $user;
    }

    public function test_public_patient_registration_creates_patient_account_and_preferences(): void
    {
        $this->get(route('patient.register'))->assertOk();

        $response = $this->post(route('patient.register'), [
            'name' => 'Rohan Verma',
            'email' => 'rohan.verma@example.com',
            'mobile' => '9876543210',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'dpdp_consent' => '1',
        ]);

        $response->assertRedirect(route('patient.dashboard'));

        $user = User::where('email', 'rohan.verma@example.com')->firstOrFail();
        $this->assertSame('patient', $user->user_type);
        $this->assertNotNull($user->dpdp_consent_at);
        $this->assertDatabaseHas('patient_portal_preferences', ['user_id' => $user->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_all_patient_portal_pages_render_for_demo_patient(): void
    {
        $patient = $this->demoPatient();

        $routes = [
            'patient.dashboard',
            'patient.discover',
            'patient.appointments.index',
            'patient.prescriptions.index',
            'patient.reports.index',
            'patient.medicines.index',
            'patient.payments.index',
            'patient.health-records.index',
            'patient.dependents.index',
            'patient.support.index',
            'patient.profile.index',
        ];

        foreach ($routes as $name) {
            $this->actingAs($patient)->get(route($name))->assertOk();
        }
    }

    public function test_dashboard_and_reports_never_expose_unreleased_lab_reports(): void
    {
        $patientUser = $this->demoPatient();
        $labTenant = Tenant::where('code', 'FM-LAB-0002')->firstOrFail();
        $labPatient = Patient::withoutGlobalScopes()
            ->where('tenant_id', $labTenant->id)
            ->where('patient_code', 'PAT-00001')
            ->firstOrFail();
        $labOwner = User::findOrFail($labTenant->owner_user_id);
        $test = LaboratoryTest::withoutGlobalScopes()->where('tenant_id', $labTenant->id)->firstOrFail();

        // Create a second order whose report stays in draft (NOT released)
        $draftOrder = app(LaboratoryWorkflowService::class)->createOrder([
            'tenant_id' => $labTenant->id,
            'branch_id' => $labPatient->branch_id,
            'patient_id' => $labPatient->id,
            'booking_source' => 'walk_in',
            'priority' => 'normal',
            'test_ids' => [$test->id],
            'paid_amount' => 0,
            'payment_method' => 'cash',
        ], $labOwner);

        $draftReport = LaboratoryReport::withoutGlobalScopes()->where('order_id', $draftOrder->id)->first();
        if (! $draftReport) {
            $draftReport = LaboratoryReport::create([
                'tenant_id' => $labTenant->id,
                'branch_id' => $labPatient->branch_id,
                'order_id' => $draftOrder->id,
                'patient_id' => $labPatient->id,
                'report_number' => 'RPT-DRAFT-9999',
                'status' => 'pending_approval',
            ]);
        }
        $this->assertNotSame('released', $draftReport->status);

        $releasedReport = LaboratoryReport::withoutGlobalScopes()
            ->where('patient_id', $labPatient->id)
            ->where('status', 'released')
            ->firstOrFail();

        // Web dashboard & reports page
        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee($releasedReport->report_number)
            ->assertDontSee($draftReport->report_number);

        $this->actingAs($patientUser)
            ->get(route('patient.reports.index'))
            ->assertOk()
            ->assertSee($releasedReport->report_number)
            ->assertDontSee($draftReport->report_number);

        // Sanctum API
        Sanctum::actingAs($patientUser);
        $this->getJson('/api/v1/patient/reports')
            ->assertOk()
            ->assertJsonFragment(['report_number' => $releasedReport->report_number])
            ->assertJsonMissing(['report_number' => $draftReport->report_number]);
    }

    public function test_online_appointment_booking_prevents_double_booking_and_allows_cancel(): void
    {
        $patientUser = $this->demoPatient();
        $clinic = Tenant::where('code', 'FM-CLN-0001')->firstOrFail();
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $clinic->id)->firstOrFail();
        $date = now()->addDays(2)->toDateString();

        // First booking succeeds
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'doctor_id' => $doctor->id,
            'appointment_date' => $date,
            'slot_start' => '11:00',
            'chief_complaint' => 'Follow-up checkup',
        ])->assertRedirect();

        $appt = Appointment::withoutGlobalScopes()
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $date)
            ->where('slot_start', 'like', '11:00%')
            ->firstOrFail();

        $this->assertSame('patient_portal', $appt->booking_source);

        // Second booking for same doctor/date/slot fails validation (double-booking prevention)
        $secondPatient = $this->createSecondPatient();
        $this->actingAs($secondPatient)->post(route('patient.appointments.store'), [
            'doctor_id' => $doctor->id,
            'appointment_date' => $date,
            'slot_start' => '11:00',
            'chief_complaint' => 'Duplicate slot attempt',
        ])->assertSessionHasErrors();

        // Original patient can cancel their own appointment
        $this->actingAs($patientUser)
            ->post(route('patient.appointments.cancel', $appt->id))
            ->assertRedirect();

        $this->assertSame('cancelled', $appt->fresh()->status);

        // Unrelated patient cannot cancel another patient's appointment (404 anti-enumeration)
        $this->actingAs($secondPatient)
            ->post(route('patient.appointments.cancel', $appt->id))
            ->assertNotFound();
    }

    public function test_medicine_ordering_enforces_prescription_requirement_and_private_storage(): void
    {
        Storage::fake('local');

        $patientUser = $this->demoPatient();
        $pharmacy = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $otc = Medicine::withoutGlobalScopes()
            ->where('tenant_id', $pharmacy->id)
            ->where('prescription_category', 'OTC')
            ->firstOrFail();
        $restricted = Medicine::withoutGlobalScopes()
            ->where('tenant_id', $pharmacy->id)
            ->where('is_restricted', true)
            ->firstOrFail();

        // 1. OTC order succeeds without prescription
        $this->actingAs($patientUser)->post(route('patient.medicines.order'), [
            'tenant_id' => $pharmacy->id,
            'fulfillment_type' => 'pickup',
            'payment_method' => 'cod',
            'items' => [
                ['medicine_id' => $otc->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $otcOrder = PatientOnlineOrder::where('user_id', $patientUser->id)
            ->where('requires_prescription', false)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('order_placed', $otcOrder->status);

        // 2. Restricted Schedule H medicine WITHOUT prescription MUST be rejected
        $this->actingAs($patientUser)->post(route('patient.medicines.order'), [
            'tenant_id' => $pharmacy->id,
            'fulfillment_type' => 'delivery',
            'delivery_address' => '42 Indiranagar, Bengaluru',
            'payment_method' => 'upi',
            'items' => [
                ['medicine_id' => $restricted->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('prescription_file');

        // 3. Restricted medicine WITH valid PDF stores privately & sets awaiting_verification
        $pdf = UploadedFile::fake()->create('prescription.pdf', 120, 'application/pdf');
        $this->actingAs($patientUser)->post(route('patient.medicines.order'), [
            'tenant_id' => $pharmacy->id,
            'fulfillment_type' => 'delivery',
            'delivery_address' => '42 Indiranagar, Bengaluru',
            'payment_method' => 'upi',
            'prescription_file' => $pdf,
            'items' => [
                ['medicine_id' => $restricted->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $rxOrder = PatientOnlineOrder::where('user_id', $patientUser->id)
            ->where('requires_prescription', true)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('awaiting_verification', $rxOrder->status);
        $this->assertNotNull($rxOrder->prescription_file_path);
        Storage::disk('local')->assertExists($rxOrder->prescription_file_path);

        // 4. Cancellation before dispatch works
        $this->actingAs($patientUser)
            ->post(route('patient.orders.cancel', $rxOrder->id))
            ->assertRedirect();
        $this->assertSame('cancelled', $rxOrder->fresh()->status);

        // 5. Cross-patient cannot cancel or attach another user's dependent
        $otherPatient = $this->createSecondPatient();
        $otherDependent = PatientDependent::create([
            'guardian_user_id' => $otherPatient->id,
            'full_name' => 'Private Dependent',
            'relationship' => 'Child',
            'authorization_confirmed' => true,
            'authorized_at' => now(),
        ]);

        $this->actingAs($otherPatient)
            ->post(route('patient.orders.cancel', $otcOrder->id))
            ->assertNotFound();

        $this->actingAs($patientUser)->post(route('patient.medicines.order'), [
            'tenant_id' => $pharmacy->id,
            'fulfillment_type' => 'pickup',
            'payment_method' => 'cod',
            'dependent_id' => $otherDependent->id,
            'items' => [
                ['medicine_id' => $otc->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('dependent_id');
    }

    public function test_dependents_and_support_tickets_are_strictly_isolated_per_patient(): void
    {
        $patientA = $this->demoPatient();
        $patientB = $this->createSecondPatient('patient.b@test.fastmedi.local');

        // Patient A creates dependent
        $this->actingAs($patientA)->post(route('patient.dependents.store'), [
            'full_name' => 'Kavya Krishnan',
            'relationship' => 'Parent',
            'gender' => 'Female',
            'blood_group' => 'O+',
            'authorization_confirmed' => '1',
        ])->assertRedirect();

        $dep = PatientDependent::where('guardian_user_id', $patientA->id)
            ->where('full_name', 'Kavya Krishnan')
            ->firstOrFail();

        // Patient B cannot delete Patient A's dependent
        $this->actingAs($patientB)
            ->delete(route('patient.dependents.destroy', $dep->id))
            ->assertNotFound();

        // Patient A can delete own dependent
        $this->actingAs($patientA)
            ->delete(route('patient.dependents.destroy', $dep->id))
            ->assertRedirect();
        $this->assertSoftDeleted('patient_dependents', ['id' => $dep->id]);

        // Patient A creates support ticket & replies
        $this->actingAs($patientA)->post(route('patient.support.store'), [
            'category' => 'appointment_issue',
            'subject' => 'Reschedule morning consultation',
            'message' => 'Could I move my appointment slightly later?',
            'priority' => 'normal',
        ])->assertRedirect();

        $ticket = PatientSupportTicket::where('user_id', $patientA->id)
            ->where('subject', 'Reschedule morning consultation')
            ->firstOrFail();

        $this->actingAs($patientA)->post(route('patient.support.reply', $ticket->id), [
            'message' => 'After 11 AM would work best.',
        ])->assertRedirect();

        $this->assertSame(2, $ticket->messages()->count());

        // Patient B cannot reply to Patient A's support ticket
        $this->actingAs($patientB)->post(route('patient.support.reply', $ticket->id), [
            'message' => 'Unauthorized reply attempt.',
        ])->assertNotFound();
    }

    public function test_patient_cannot_access_staff_owner_or_super_admin_panels(): void
    {
        $patient = $this->demoPatient();

        $this->actingAs($patient)->get(route('super-admin.dashboard'))->assertForbidden();
        $this->actingAs($patient)->get(route('owner.dashboard'))->assertRedirect();
        $this->actingAs($patient)->get(route('pharmacy.dashboard'))->assertRedirect();
        $this->actingAs($patient)->get(route('clinic.dashboard'))->assertRedirect();
        $this->actingAs($patient)->get(route('laboratory.dashboard'))->assertRedirect();
    }

    public function test_patient_sanctum_apis_return_scoped_data(): void
    {
        $patient = $this->demoPatient();
        Sanctum::actingAs($patient);

        $this->getJson('/api/v1/patient/dashboard')
            ->assertOk()
            ->assertJsonStructure(['stats' => ['upcoming_appointments', 'prescriptions', 'released_reports', 'medicine_orders', 'pending_due', 'open_tickets'], 'timeline']);

        $this->getJson('/api/v1/patient/doctors')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Priya Nair']);

        $this->getJson('/api/v1/patient/dependents')
            ->assertOk()
            ->assertJsonFragment(['full_name' => 'Aarav Krishnan']);

        $this->getJson('/api/v1/patient/support')
            ->assertOk()
            ->assertJsonFragment(['ticket_number' => 'SUP-DEMO-0001']);

        // Second patient sees empty personal dependents/support
        $other = $this->createSecondPatient('patient.api@test.fastmedi.local');
        Sanctum::actingAs($other);

        $this->getJson('/api/v1/patient/dependents')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/patient/support')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_patient_profile_and_address_update_persists(): void
    {
        $patient = $this->demoPatient();

        $this->actingAs($patient)->put(route('patient.profile.update'), [
            'name' => 'Ananya Krishnan',
            'mobile' => '9845001122',
            'preferred_language' => 'hi',
            'email_notifications' => '1',
            'appointment_reminders' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('patient_portal_preferences', [
            'user_id' => $patient->id,
            'preferred_language' => 'hi',
            'email_notifications' => 1,
            'sms_notifications' => 0,
        ]);

        $this->actingAs($patient)->post(route('patient.profile.addresses.store'), [
            'label' => 'Work',
            'address_line' => 'MG Road Business Tower',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pin_code' => '560001',
        ])->assertRedirect();

        $this->assertDatabaseHas('patient_addresses', [
            'user_id' => $patient->id,
            'label' => 'Work',
            'pin_code' => '560001',
        ]);
    }
}
