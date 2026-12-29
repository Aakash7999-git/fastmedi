<?php

namespace Tests\Feature\Laboratory;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Models\LaboratoryTestPackage;
use App\Modules\Laboratory\Services\LaboratoryWorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaboratoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $lab;

    protected Branch $branch;

    protected User $owner;

    protected User $pathologist;

    protected User $technician;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->lab = Tenant::where('code', 'FM-LAB-0002')->firstOrFail();
        $this->branch = Branch::withoutGlobalScopes()->where('tenant_id', $this->lab->id)->firstOrFail();
        $this->owner = User::where('email', 'apexlab@demo.fastmedi.local')->firstOrFail();
        $this->pathologist = User::where('email', 'pathologist@demo.fastmedi.local')->firstOrFail();
        $this->technician = User::where('email', 'labtech@demo.fastmedi.local')->firstOrFail();
    }

    public function test_package_booking_creates_invoice_samples_and_results(): void
    {
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->lab->id)->firstOrFail();
        $pkg = LaboratoryTestPackage::withoutGlobalScopes()->where('tenant_id', $this->lab->id)->firstOrFail();

        $order = app(LaboratoryWorkflowService::class)->createOrder([
            'tenant_id' => $this->lab->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'package_ids' => [$pkg->id],
            'booking_source' => 'walk_in',
            'paid_amount' => 850,
        ], $this->owner);

        $this->assertNotNull($order->invoice_id);
        $this->assertEqualsWithDelta(850.0, (float) $order->grand_total, 0.01);
        $this->assertGreaterThan(0, $order->samples->count());
        $this->assertGreaterThan(0, $order->results->count());
    }

    public function test_rejected_sample_cannot_proceed_to_testing(): void
    {
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->lab->id)->firstOrFail();
        $test = LaboratoryTest::withoutGlobalScopes()->where('code', 'CBC')->firstOrFail();
        $wf = app(LaboratoryWorkflowService::class);

        $order = $wf->createOrder([
            'tenant_id' => $this->lab->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'test_ids' => [$test->id],
        ], $this->owner);

        $sample = $order->samples->first();
        $wf->transitionSample($sample, 'rejected', $this->technician, 'Hemolyzed sample');

        $this->expectException(ValidationException::class);
        $wf->transitionSample($sample->fresh(), 'processing', $this->technician, 'Retry');
    }

    public function test_result_flagging_critical_alert_amendment_and_approval_authorization(): void
    {
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->lab->id)->firstOrFail();
        $test = LaboratoryTest::withoutGlobalScopes()->where('code', 'CBC')->firstOrFail();
        $wf = app(LaboratoryWorkflowService::class);

        $order = $wf->createOrder([
            'tenant_id' => $this->lab->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'test_ids' => [$test->id],
        ], $this->owner);

        $hbResult = $order->results->firstWhere('parameter_name', 'Hemoglobin');
        $wbcResult = $order->results->firstWhere('parameter_name', 'WBC Count');

        $order = $wf->saveResults($order, [
            $hbResult->id => ['value' => '6.2'], // critical_low <= 7.0!
            $wbcResult->id => ['value' => '14500'], // high > 11000
        ], $this->technician);

        $this->assertTrue($order->has_critical_result);
        $this->assertSame('critical', $hbResult->fresh()->flag);
        $this->assertSame('high', $wbcResult->fresh()->flag);

        // Amendment retains original value
        $wf->saveResults($order, [$hbResult->id => ['value' => '6.5']], $this->technician, 'Recheck confirmed');
        $this->assertSame('6.2', $hbResult->fresh()->previous_value);
        $this->assertSame(2, $hbResult->fresh()->version);

        // Technician MUST NOT approve/release report
        try {
            $wf->approveAndReleaseReport($order->report, $this->technician, 'Trying to self-approve', true);
            $this->fail('Expected unauthorized approver ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // Authorized Pathologist approves & releases
        $released = $wf->approveAndReleaseReport($order->report->fresh(), $this->pathologist, 'Critical Hb communicated to clinician.', true);
        $this->assertSame('released', $released->status);

        // Public verification page hides PII & values
        $this->get(route('laboratory.reports.verify', $released->verification_token))
            ->assertOk()
            ->assertSee($released->report_number)
            ->assertDontSee('Sneha Deshpande')
            ->assertDontSee('6.5');
    }

    public function test_home_collection_prevents_double_booking_same_staff_slot(): void
    {
        $patient = Patient::withoutGlobalScopes()->where('tenant_id', $this->lab->id)->firstOrFail();
        $test = LaboratoryTest::withoutGlobalScopes()->where('code', 'CBC')->firstOrFail();
        $wf = app(LaboratoryWorkflowService::class);
        $date = now()->addDay()->toDateString();

        $wf->createOrder([
            'tenant_id' => $this->lab->id, 'branch_id' => $this->branch->id, 'patient_id' => $patient->id,
            'test_ids' => [$test->id], 'booking_source' => 'home_collection',
            'hc_address' => '12 FC Road', 'preferred_date' => $date,
            'slot_start' => '07:00', 'slot_end' => '08:00', 'assigned_staff_id' => $this->technician->id,
        ], $this->owner);

        $this->expectException(ValidationException::class);
        $wf->createOrder([
            'tenant_id' => $this->lab->id, 'branch_id' => $this->branch->id, 'patient_id' => $patient->id,
            'test_ids' => [$test->id], 'booking_source' => 'home_collection',
            'hc_address' => '19 Baner Road', 'preferred_date' => $date,
            'slot_start' => '07:30', 'slot_end' => '08:30', 'assigned_staff_id' => $this->technician->id,
        ], $this->owner);
    }

    public function test_all_laboratory_pages_apis_and_isolation(): void
    {
        foreach ([
            'laboratory.dashboard', 'laboratory.catalogue.index', 'laboratory.orders.index',
            'laboratory.samples.index', 'laboratory.technician.index', 'laboratory.approvals.index',
            'laboratory.home-collections.index', 'laboratory.operations.index', 'laboratory.settings.index',
        ] as $route) {
            $this->actingAs($this->owner)->get(route($route))->assertOk();
        }

        // API authorization + tenant isolation
        Sanctum::actingAs($this->owner);
        $this->getJson('/api/v1/laboratory/tests')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/laboratory/reports')->assertOk()->assertJsonCount(1, 'data');

        // Unrelated vertical blocked & 404 anti-enumeration
        $pharmacyOwner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $report = LaboratoryReport::withoutGlobalScopes()->firstOrFail();
        $order = LaboratoryOrder::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($pharmacyOwner)->get(route('laboratory.dashboard'))->assertForbidden();
        $this->actingAs($pharmacyOwner)->get(route('laboratory.orders.show', $order))->assertNotFound();
        $this->actingAs($pharmacyOwner)->get(route('laboratory.reports.show', $report))->assertNotFound();
    }
}
