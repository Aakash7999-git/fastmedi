<?php

namespace Tests\Feature\Clinical;

use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAdmission;
use App\Modules\Clinical\Models\Prescription;
use App\Modules\Clinical\Services\ClinicalBillingService;
use App\Modules\Clinical\Services\HospitalAdmissionService;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HospitalAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $hospital;

    protected User $hospitalOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->hospital = Tenant::where('code', 'FM-HSP-0001')->firstOrFail();
        $this->hospitalOwner = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
    }

    public function test_admission_bed_occupation_transfer_and_discharge(): void
    {
        $service = app(HospitalAdmissionService::class);
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->hospital->id)->firstOrFail();
        $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $this->hospital->id)->firstOrFail();
        $occupiedBed = HospitalBed::withoutGlobalScopes()->where('tenant_id', $this->hospital->id)->where('status', 'occupied')->firstOrFail();
        $freeBeds = HospitalBed::withoutGlobalScopes()->where('tenant_id', $this->hospital->id)->where('status', 'available')->get();

        // Cannot double-allocate occupied bed
        try {
            $service->admit([
                'tenant_id' => $this->hospital->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'bed_id' => $occupiedBed->id,
            ], $this->hospitalOwner);
            $this->fail('Expected occupied bed ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bed_id', $e->errors());
        }

        // Admit into free bed -> transfer -> discharge
        $admission = $service->admit([
            'tenant_id' => $this->hospital->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'bed_id' => $freeBeds[0]->id,
        ], $this->hospitalOwner);
        $this->assertSame('occupied', $freeBeds[0]->fresh()->status);

        $service->transferBed($admission, $freeBeds[1], $this->hospitalOwner, 'Upgrade request');
        $this->assertSame('available', $freeBeds[0]->fresh()->status);
        $this->assertSame('occupied', $freeBeds[1]->fresh()->status);

        $service->discharge($admission->fresh(), [
            'final_diagnosis' => 'Recovered',
            'treatment_summary' => 'Conservative management completed.',
            'condition_at_discharge' => 'Stable',
        ], $this->hospitalOwner);

        $this->assertSame('discharged', $admission->fresh()->status);
        $this->assertSame('available', $freeBeds[1]->fresh()->status);
    }

    public function test_unified_clinical_billing_and_partial_payments(): void
    {
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->hospital->id)->firstOrFail();
        $branch = Branch::withoutGlobalScopes()->where('tenant_id', $this->hospital->id)->firstOrFail();
        $billing = app(ClinicalBillingService::class);

        $invoice = $billing->createInvoice([
            'tenant_id' => $this->hospital->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'paid_amount' => 1000,
            'payment_method' => 'upi',
        ], [
            ['category' => 'room', 'description' => 'General Ward (2 days)', 'quantity' => 2, 'unit_price' => 1800, 'tax_rate' => 0],
        ], $this->hospitalOwner);

        $this->assertEqualsWithDelta(3600.0, (float) $invoice->grand_total, 0.01);
        $this->assertEqualsWithDelta(2600.0, (float) $invoice->due_amount, 0.01);
        $this->assertSame('partial', $invoice->payment_status);

        $billing->recordPayment($invoice, 2600, 'cash', $this->hospitalOwner);
        $this->assertSame('paid', $invoice->fresh()->payment_status);
        $this->assertEqualsWithDelta(0.0, (float) $invoice->fresh()->due_amount, 0.01);
    }

    public function test_tenant_and_vertical_isolation_for_clinic_and_hospital(): void
    {
        $clinicOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $pharmacyOwner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $clinicPatient = Patient::withoutGlobalScopes()->whereHas('branch', fn ($q) => $q->where('tenant_id', Tenant::where('code', 'FM-CLN-0001')->value('id')))->firstOrFail();
        $clinicRx = Prescription::withoutGlobalScopes()->firstOrFail();
        $clinicInv = ClinicInvoice::withoutGlobalScopes()->firstOrFail();
        $hospitalAdm = PatientAdmission::withoutGlobalScopes()->firstOrFail();

        // Clinic cannot access hospital IPD module
        $this->actingAs($clinicOwner)->get(route('hospital.dashboard'))->assertForbidden();
        $this->actingAs($clinicOwner)->get(route('hospital.admissions.show', $hospitalAdm))->assertNotFound();

        // Pharmacy cannot access clinic module
        $this->actingAs($pharmacyOwner)->get(route('clinic.dashboard'))->assertForbidden();

        // Hospital cannot access clinic's patient, Rx, or invoice (404 anti-enumeration)
        $this->actingAs($this->hospitalOwner)->get(route('clinic.patients.show', $clinicPatient))->assertNotFound();
        $this->actingAs($this->hospitalOwner)->get(route('clinic.prescriptions.show', $clinicRx))->assertNotFound();
        $this->actingAs($this->hospitalOwner)->get(route('clinic.billing.show', $clinicInv))->assertNotFound();
    }

    public function test_all_clinic_and_hospital_pages_render_cleanly(): void
    {
        $clinicOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        foreach ([
            'clinic.dashboard', 'clinic.doctors.index', 'clinic.patients.index',
            'clinic.appointments.index', 'clinic.queue.index', 'clinic.queue.display',
            'clinic.prescriptions.index', 'clinic.billing.index', 'clinic.settings.index',
        ] as $route) {
            $this->actingAs($clinicOwner)->get(route($route))->assertOk();
        }

        foreach ([
            'hospital.dashboard', 'hospital.departments.index',
            'hospital.wards.index', 'hospital.admissions.index',
        ] as $route) {
            $this->actingAs($this->hospitalOwner)->get(route($route))->assertOk();
        }
    }
}
