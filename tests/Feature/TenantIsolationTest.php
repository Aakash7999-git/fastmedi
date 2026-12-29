<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BusinessDocument;
use App\Models\PatientProfile;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenant\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $ownerA;

    protected User $ownerB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->tenantA = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $this->tenantB = Tenant::where('code', 'FM-CLN-0001')->firstOrFail();
        $this->ownerA = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $this->ownerB = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
    }

    public function test_global_scope_isolates_tenant_queries(): void
    {
        $context = app(TenantContext::class);

        $expectedA = PatientProfile::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->count();
        $expectedB = PatientProfile::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->count();

        $context->runFor($this->tenantA, function () use ($expectedA) {
            $profiles = PatientProfile::all();
            $this->assertCount(1, Branch::all());
            $this->assertGreaterThanOrEqual(1, $expectedA);
            $this->assertCount($expectedA, $profiles);
            $this->assertTrue($profiles->every(fn ($p) => $p->tenant_id === $this->tenantA->id));
        });

        $context->runFor($this->tenantB, function () use ($expectedB) {
            $profiles = PatientProfile::all();
            $this->assertCount(1, Branch::all());
            $this->assertGreaterThanOrEqual(1, $expectedB);
            $this->assertCount($expectedB, $profiles);
            $this->assertTrue($profiles->every(fn ($p) => $p->tenant_id === $this->tenantB->id));
        });
    }

    public function test_owner_cannot_modify_or_delete_another_tenants_branch(): void
    {
        $branchB = Branch::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->firstOrFail();

        $this->actingAs($this->ownerA)
            ->put(route('owner.branches.update', $branchB), [
                'name' => 'Hacked Branch',
                'code' => 'HACK-01',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('branches', ['name' => 'Hacked Branch']);
    }

    public function test_owner_cannot_view_another_tenants_payment_invoice(): void
    {
        $paymentB = SubscriptionPayment::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->firstOrFail();

        $this->actingAs($this->ownerA)
            ->get(route('owner.subscription.payments.invoice', $paymentB))
            ->assertNotFound();
    }

    public function test_owner_cannot_download_another_tenants_private_document(): void
    {
        $docB = BusinessDocument::create([
            'tenant_id' => $this->tenantB->id,
            'uploaded_by' => $this->ownerB->id,
            'document_type' => 'clinical_establishment',
            'document_label' => 'Secret License',
            'file_path' => 'tenants/'.$this->tenantB->uuid.'/documents/secret.pdf',
            'original_name' => 'secret.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => 'pending',
        ]);

        $this->actingAs($this->ownerA)
            ->get(route('owner.settings.documents.download', $docB))
            ->assertNotFound();
    }

    public function test_spoofed_tenant_id_in_request_is_ignored(): void
    {
        $this->actingAs($this->ownerA)
            ->get(route('owner.branches.index', ['tenant_id' => $this->tenantB->id]))
            ->assertOk()
            ->assertDontSee('LifeLine Family Clinic')
            ->assertSee('Main Branch');

        $this->actingAs($this->ownerA)
            ->post(route('owner.branches.store'), [
                'tenant_id' => $this->tenantB->id,
                'name' => 'Isolated Branch',
                'code' => 'ISO-02',
            ])
            ->assertRedirect();

        $created = Branch::withoutGlobalScopes()->where('code', 'ISO-02')->firstOrFail();
        $this->assertSame($this->tenantA->id, $created->tenant_id);
    }

    public function test_api_returns_only_authenticated_tenants_branches(): void
    {
        Sanctum::actingAs($this->ownerA);

        $response = $this->getJson('/api/v1/tenant/branches?tenant_id='.$this->tenantB->id);
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.code', 'HQ-01');
    }

    public function test_business_type_middleware_blocks_cross_vertical_module_access(): void
    {
        // Medical Store owner cannot open Hospital or Clinic module panel
        $this->actingAs($this->ownerA)
            ->get(route('modules.hospital.dashboard'))
            ->assertForbidden();

        $this->actingAs($this->ownerA)
            ->get(route('modules.medical-store.dashboard'))
            ->assertOk();
    }
}
