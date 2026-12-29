<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Branch;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pharmacy\BarcodeService;
use App\Services\Pharmacy\InventoryService;
use App\Services\Pharmacy\PosBillingService;
use App\Services\Tenant\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MedicineBatchFefoTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected Branch $branch;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $this->branch = Branch::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $this->owner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
    }

    public function test_medicine_creation_and_duplicate_detection(): void
    {
        $this->actingAs($this->owner)
            ->post(route('pharmacy.medicines.store'), [
                'name' => 'Cetirizine 10',
                'generic_name' => 'Cetirizine',
                'dosage_form' => 'Tablet',
                'strength' => '10mg',
                'unit_type' => 'Strip',
                'gst_rate' => 12,
                'mrp' => 25,
                'purchase_price' => 12,
                'selling_price' => 20,
                'prescription_category' => 'OTC',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('medicines', ['tenant_id' => $this->tenant->id, 'name' => 'Cetirizine 10']);

        // Duplicate name + strength + dosage_form rejected
        $this->actingAs($this->owner)
            ->post(route('pharmacy.medicines.store'), [
                'name' => 'cetirizine 10',
                'dosage_form' => 'Tablet',
                'strength' => '10mg',
                'unit_type' => 'Strip',
                'gst_rate' => 12,
                'mrp' => 25,
                'purchase_price' => 12,
                'selling_price' => 20,
                'prescription_category' => 'OTC',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_fefo_allocates_earliest_non_expired_batch_first(): void
    {
        $med = Medicine::withoutGlobalScopes()->where('name', 'Paracetamol 650')->firstOrFail();
        // Paracetamol has DOLO-NEAR (expiring +45d, qty 12) and a later batch (+10m, qty 57 after demo sale)
        $inventory = app(InventoryService::class);
        $allocations = $inventory->allocateFefo($this->tenant->id, $this->branch->id, $med->id, 5);

        $this->assertCount(1, $allocations);
        $this->assertSame('DOLO-NEAR', $allocations[0]['batch']->batch_number);
        $this->assertSame(5, $allocations[0]['quantity']);
    }

    public function test_expired_batch_cannot_be_sold_through_pos(): void
    {
        $med = Medicine::withoutGlobalScopes()->where('name', 'Vitamin D3 Cholecalciferol')->firstOrFail();
        $expiredBatch = MedicineBatch::withoutGlobalScopes()->where('batch_number', 'VIT-EXP01')->firstOrFail();

        $this->expectException(ValidationException::class);

        app(PosBillingService::class)->createSale([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'payment_method' => 'cash',
            'items' => [
                ['medicine_id' => $med->id, 'batch_id' => $expiredBatch->id, 'quantity' => 1],
            ],
        ], $this->owner);
    }

    public function test_negative_stock_is_prevented_by_default(): void
    {
        $med = Medicine::withoutGlobalScopes()->where('name', 'Atorvastatin 10')->firstOrFail();

        $this->expectException(ValidationException::class);

        app(InventoryService::class)->allocateFefo($this->tenant->id, $this->branch->id, $med->id, 999);
    }

    public function test_barcode_search_and_svg_generation(): void
    {
        $this->actingAs($this->owner)
            ->getJson(route('pharmacy.pos.search', ['q' => '8901001001', 'branch_id' => $this->branch->id]))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Paracetamol 650')
            ->assertJsonPath('data.0.batches.0.batch_number', 'DOLO-NEAR');

        $svg = app(BarcodeService::class)->generateSvg('8901001001');
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('8901001001', $svg);
    }

    public function test_inter_branch_stock_transfer_updates_both_branches_and_ledger(): void
    {
        $branch2 = Branch::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-02',
            'name' => 'Kothrud Branch',
            'is_main' => false,
            'is_active' => true,
        ]);

        $sourceBatch = MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)
            ->where('batch_number', 'DOLO-NEAR')
            ->firstOrFail();

        $beforeQty = $sourceBatch->available_quantity;

        app(InventoryService::class)->transferBetweenBranches($sourceBatch, $branch2, 4, $this->owner, 'Branch replenishment');

        $this->assertSame($beforeQty - 4, $sourceBatch->fresh()->available_quantity);

        $destBatch = MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant->id)
            ->where('branch_id', $branch2->id)
            ->where('batch_number', 'DOLO-NEAR')
            ->firstOrFail();
        $this->assertSame(4, $destBatch->available_quantity);

        $this->assertDatabaseHas('inventory_transactions', ['batch_id' => $sourceBatch->id, 'type' => 'transfer_out', 'quantity_change' => -4]);
        $this->assertDatabaseHas('inventory_transactions', ['batch_id' => $destBatch->id, 'type' => 'transfer_in', 'quantity_change' => 4]);
    }
}
