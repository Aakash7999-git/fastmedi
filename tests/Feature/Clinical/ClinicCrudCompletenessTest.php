<?php

namespace Tests\Feature\Clinical;

use App\Models\User;
use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\DoctorLeave;
use App\Modules\Clinical\Models\DoctorSchedule;
use App\Modules\Clinical\Models\Patient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicCrudCompletenessTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $otherTenantOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $this->otherTenantOwner = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
    }

    public function test_doctor_update_schedule_delete_and_leave_crud(): void
    {
        $tenant = $this->owner->primaryTenant();
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->put(route('clinic.doctors.update', $doctor), [
                'name' => $doctor->name,
                'branch_id' => $doctor->branch_id,
                'qualifications' => 'MBBS, MD (Gen Med)',
                'specialization' => 'Internal Medicine',
                'registration_number' => $doctor->registration_number,
                'consultation_fee' => 850,
                'follow_up_fee' => 400,
                'slot_duration_minutes' => 20,
                'is_active' => '1',
            ])->assertRedirect();

        $this->assertDatabaseHas('doctors', [
            'id' => $doctor->id,
            'specialization' => 'Internal Medicine',
            'consultation_fee' => 850,
            'slot_duration_minutes' => 20,
        ]);

        // Add & delete schedule slot
        $this->actingAs($this->owner)
            ->post(route('clinic.doctors.schedules.store', $doctor), [
                'day_of_week' => 3,
                'start_time' => '14:00',
                'end_time' => '17:00',
            ])->assertRedirect();

        $schedule = DoctorSchedule::withoutGlobalScopes()->where('doctor_id', $doctor->id)->latest('id')->firstOrFail();

        $this->actingAs($this->owner)
            ->delete(route('clinic.doctors.schedules.destroy', [$doctor, $schedule]))
            ->assertRedirect();
        $this->assertDatabaseMissing('doctor_schedules', ['id' => $schedule->id]);

        // Add & delete leave
        $this->actingAs($this->owner)
            ->post(route('clinic.doctors.leaves.store', $doctor), [
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
                'reason' => 'Conference',
            ])->assertRedirect();

        $leave = DoctorLeave::withoutGlobalScopes()->where('doctor_id', $doctor->id)->latest('id')->firstOrFail();

        $this->actingAs($this->owner)
            ->delete(route('clinic.doctors.leaves.destroy', [$doctor, $leave]))
            ->assertRedirect();
        $this->assertDatabaseMissing('doctor_leaves', ['id' => $leave->id]);
    }

    public function test_patient_update_and_appointment_cancel(): void
    {
        $tenant = $this->owner->primaryTenant();
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->put(route('clinic.patients.update', $patient), [
                'full_name' => $patient->full_name,
                'mobile' => $patient->mobile,
                'blood_group' => 'B+',
                'emergency_contact_name' => 'Test Guardian',
                'emergency_contact_phone' => '9876543210',
            ])->assertRedirect();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'blood_group' => 'B+',
            'emergency_contact_name' => 'Test Guardian',
        ]);

        $appointment = Appointment::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->actingAs($this->owner)
            ->post(route('clinic.appointments.status', $appointment), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame('cancelled', $appointment->fresh()->status);
    }

    public function test_cross_tenant_cannot_edit_clinic_doctor_or_patient(): void
    {
        $tenant = $this->owner->primaryTenant();
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->otherTenantOwner)
            ->put(route('clinic.doctors.update', $doctor), ['name' => 'Hack'])
            ->assertNotFound();

        $this->actingAs($this->otherTenantOwner)
            ->put(route('clinic.patients.update', $patient), ['full_name' => 'Hack', 'mobile' => '000'])
            ->assertNotFound();
    }
}
