<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\Sale;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyIsolationRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_other_tenant_cannot_access_pharmacy_module_or_data(): void
    {
        $clinicOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $pharmacyMed = Medicine::withoutGlobalScopes()->where('name', 'Paracetamol 650')->firstOrFail();
        $pharmacySale = Sale::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($clinicOwner)->get(route('pharmacy.dashboard'))->assertForbidden();
        // Route-model binding returns 404 before middleware sees another tenant's ID (anti-enumeration)
        $this->actingAs($clinicOwner)->get(route('pharmacy.medicines.show', $pharmacyMed))->assertNotFound();
        $this->actingAs($clinicOwner)->get(route('pharmacy.sales.invoice', $pharmacySale))->assertNotFound();
    }

    public function test_cashier_can_use_pos_but_cannot_access_finance_purchases_or_settings(): void
    {
        $cashier = User::where('email', 'cashier@demo.fastmedi.local')->firstOrFail();

        $this->actingAs($cashier)->get(route('pharmacy.pos.index'))->assertOk();
        $this->actingAs($cashier)->get(route('pharmacy.sales.index'))->assertOk();
        $this->actingAs($cashier)->get(route('pharmacy.finance.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('pharmacy.purchases.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('pharmacy.settings.index'))->assertForbidden();
    }

    public function test_stock_manager_can_access_inventory_and_purchases_but_not_pos_settings(): void
    {
        $stockManager = User::where('email', 'stock@demo.fastmedi.local')->firstOrFail();

        $this->actingAs($stockManager)->get(route('pharmacy.inventory.index'))->assertOk();
        $this->actingAs($stockManager)->get(route('pharmacy.purchases.index'))->assertOk();
        $this->actingAs($stockManager)->get(route('pharmacy.pos.index'))->assertForbidden();
        $this->actingAs($stockManager)->get(route('pharmacy.settings.index'))->assertForbidden();
    }

    public function test_all_pharmacy_pages_render_and_csv_exports_stream_for_owner(): void
    {
        $owner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();

        foreach ([
            'pharmacy.dashboard',
            'pharmacy.pos.index',
            'pharmacy.medicines.index',
            'pharmacy.inventory.index',
            'pharmacy.batches.index',
            'pharmacy.expiry.index',
            'pharmacy.purchases.index',
            'pharmacy.suppliers.index',
            'pharmacy.sales.index',
            'pharmacy.customers.index',
            'pharmacy.returns.index',
            'pharmacy.transfers.index',
            'pharmacy.finance.index',
            'pharmacy.reports.index',
            'pharmacy.settings.index',
            'pharmacy.barcodes.index',
        ] as $routeName) {
            $this->actingAs($owner)->get(route($routeName))->assertOk();
        }

        $export = $this->actingAs($owner)->get(route('pharmacy.reports.export', ['type' => 'gst']));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('content-type'));
    }

    public function test_second_medical_store_cannot_see_first_stores_medicines_or_invoices(): void
    {
        $tenantA = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $medA = Medicine::withoutGlobalScopes()->where('tenant_id', $tenantA->id)->firstOrFail();
        $saleA = Sale::withoutGlobalScopes()->where('tenant_id', $tenantA->id)->firstOrFail();

        $tenantB = Tenant::create([
            'code' => 'FM-MED-0002',
            'name' => 'Second Pharmacy',
            'business_type' => 'medical_store',
            'status' => 'active',
        ]);
        $ownerB = User::create([
            'name' => 'Owner Two',
            'email' => 'owner2@demo.fastmedi.local',
            'password' => bcrypt('Demo@12345'),
            'email_verified_at' => now(),
            'user_type' => 'owner',
            'is_active' => true,
        ]);
        $tenantB->users()->attach($ownerB->id, ['is_owner' => true, 'is_primary' => true, 'status' => 'active']);

        // Route-model binding returns 404 due to TenantScope prioritized before SubstituteBindings
        $this->actingAs($ownerB)->get(route('pharmacy.medicines.show', $medA))->assertNotFound();
        $this->actingAs($ownerB)->get(route('pharmacy.sales.invoice', $saleA))->assertNotFound();
        $this->actingAs($ownerB)->get(route('pharmacy.medicines.index'))->assertOk()->assertDontSee($medA->name);
    }
}
