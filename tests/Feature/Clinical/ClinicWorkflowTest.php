<?php

namespace Tests\Feature\Clinical;

use App\Modules\Clinical\Models\Consultation;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\DoctorLeave;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\AppointmentService;
use App\Modules\Clinical\Services\ConsultationAndPrescriptionService;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClinicWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $clinic;

    protected Branch $branch;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->clinic = Tenant::where('code', 'FM-CLN-0001')->firstOrFail();
        $this->branch = Branch::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();
        $this->owner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
    }

    public function test_patient_registration_and_duplicate_detection(): void
    {
        $this->actingAs($this->owner)
            ->post(route('clinic.patients.store'), [
                'branch_id' => $this->branch->id,
                'full_name' => 'Rohan Desai',
                'mobile' => '9876500099',
                'dpdp_consent' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('patients', ['tenant_id' => $this->clinic->id, 'full_name' => 'Rohan Desai']);

        // Duplicate same name + mobile blocked
        $this->actingAs($this->owner)
            ->post(route('clinic.patients.store'), [
                'branch_id' => $this->branch->id,
                'full_name' => 'rohan desai',
                'mobile' => '9876500099',
            ])
            ->assertSessionHasErrors('mobile');
    }

    public function test_appointment_booking_prevents_double_booking_and_respects_leave(): void
    {
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();
        $service = app(AppointmentService::class);

        $date = now()->addDays(2)->toDateString();

        // Book 10:00 (15 min slot)
        $appt = $service->book([
            'tenant_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => $date,
            'slot_start' => '10:00',
        ], $this->owner);

        $this->assertNotNull($appt->token_number);

        // Overlapping slot 10:05 rejected
        try {
            $service->book([
                'tenant_id' => $this->clinic->id,
                'branch_id' => $this->branch->id,
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'appointment_date' => $date,
                'slot_start' => '10:05',
            ], $this->owner);
            $this->fail('Expected double-booking ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slot_start', $e->errors());
        }

        // Doctor leave date rejected
        $leaveDate = now()->addDays(5)->toDateString();
        DoctorLeave::create([
            'tenant_id' => $this->clinic->id,
            'doctor_id' => $doctor->id,
            'start_date' => $leaveDate,
            'end_date' => $leaveDate,
            'reason' => 'Conference',
        ]);

        $this->expectException(ValidationException::class);
        $service->book([
            'tenant_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => $leaveDate,
            'slot_start' => '11:00',
        ], $this->owner);
    }

    public function test_vitals_auto_calculates_bmi_and_consultation_increments_version(): void
    {
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();
        $service = app(ConsultationAndPrescriptionService::class);

        $vital = $service->recordVitals([
            'tenant_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'blood_pressure' => '120/80',
            'height_cm' => 170,
            'weight_kg' => 68,
        ], $this->owner);

        $this->assertEqualsWithDelta(23.5, (float) $vital->bmi, 0.2);

        $consult = Consultation::create([
            'tenant_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'consultation_date' => now()->toDateString(),
            'status' => 'in_progress',
        ]);

        $updated = $service->saveConsultation($consult, [
            'diagnosis_summary' => 'Acute pharyngitis',
            'follow_up_date' => now()->addDays(5)->toDateString(),
        ], $this->owner, true);

        $this->assertSame(2, $updated->version);
        $this->assertSame('completed', $updated->status);
        $this->assertDatabaseHas('diagnoses', ['consultation_id' => $consult->id, 'label' => 'Acute pharyngitis']);
        $this->assertDatabaseHas('follow_up_records', ['consultation_id' => $consult->id, 'status' => 'pending']);
    }

    public function test_receptionist_cannot_finalize_prescription_without_doctor_authorization(): void
    {
        $receptionist = User::where('email', 'reception@demo.fastmedi.local')->firstOrFail();
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->clinic->id)->firstOrFail();

        $this->expectException(ValidationException::class);

        app(ConsultationAndPrescriptionService::class)->createPrescription([
            'tenant_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
        ], [
            ['medicine_name' => 'Amoxicillin 500', 'dosage' => '1-0-1', 'duration' => '5 days'],
        ], $receptionist, true);
    }
}
