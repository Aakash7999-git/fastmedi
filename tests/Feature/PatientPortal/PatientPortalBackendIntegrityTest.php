<?php

namespace Tests\Feature\PatientPortal;

use App\Enums\TenantStatus;
use App\Models\User;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Laboratory\Models\LaboratoryTest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientPortalBackendIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected User $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->patient = User::where('email', 'patient@demo.fastmedi.local')->firstOrFail();
    }

    public function test_patient_portal_loads_doctor_names_across_tenant_scopes(): void
    {
        $doctor = Doctor::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($this->patient)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee($doctor->name)
            ->assertDontSee('Dr. —');

        $this->actingAs($this->patient)
            ->get(route('patient.appointments.index'))
            ->assertOk()
            ->assertSee($doctor->name);

        $this->actingAs($this->patient)
            ->get(route('patient.prescriptions.index'))
            ->assertOk()
            ->assertSee($doctor->name);
    }

    public function test_patient_cannot_book_inactive_doctor_or_pending_tenant(): void
    {
        $doctor = Doctor::withoutGlobalScopes()->firstOrFail();
        $tenant = $doctor->tenant;

        // Inactive doctor blocked
        $doctor->update(['is_active' => false]);
        $this->actingAs($this->patient)
            ->post(route('patient.appointments.store'), [
                'doctor_id' => $doctor->id,
                'appointment_date' => now()->addDays(2)->toDateString(),
                'slot_start' => '10:30',
            ])->assertNotFound();

        // Active doctor in pending/suspended tenant blocked
        $doctor->update(['is_active' => true]);
        $tenant->update(['status' => TenantStatus::PENDING_APPROVAL]);
        $this->actingAs($this->patient)
            ->post(route('patient.appointments.store'), [
                'doctor_id' => $doctor->id,
                'appointment_date' => now()->addDays(2)->toDateString(),
                'slot_start' => '10:30',
            ])->assertNotFound();
    }

    public function test_patient_reports_hide_tests_from_pending_lab_tenants(): void
    {
        $pendingLabUser = User::where('email', 'lab@demo.fastmedi.local')->firstOrFail();
        $pendingLab = $pendingLabUser->primaryTenant();

        $hiddenTest = LaboratoryTest::withoutGlobalScopes()->create([
            'tenant_id' => $pendingLab->id,
            'code' => 'PEND-TEST-01',
            'name' => 'Unapproved Lab Test XYZ',
            'category' => 'General',
            'sample_type' => 'Blood',
            'price' => 500,
            'is_active' => true,
        ]);

        $this->actingAs($this->patient)
            ->get(route('patient.reports.index'))
            ->assertOk()
            ->assertDontSee($hiddenTest->name);
    }

    public function test_api_health_returns_version_field(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonStructure(['status', 'platform', 'version', 'timestamp'])
            ->assertJson(['status' => 'ok', 'platform' => 'FastMedi']);
    }
}
