<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyCrudCompletenessTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $otherTenantOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $this->otherTenantOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
    }

    public function test_supplier_search_update_and_delete_protection(): void
    {
        $tenant = $this->owner->primaryTenant();

        // Create unused supplier
        $unused = Supplier::create([
            'tenant_id' => $tenant->id,
            'name' => 'Temp Pharma Dist',
            'city' => 'Pune',
            'is_active' => true,
        ]);

        // Search filter
        $this->actingAs($this->owner)
            ->get(route('pharmacy.suppliers.index', ['search' => 'Temp Pharma']))
            ->assertOk()
            ->assertSee('Temp Pharma Dist');

        // Update
        $this->actingAs($this->owner)
            ->put(route('pharmacy.suppliers.update', $unused), [
                'name' => 'Updated Pharma Dist',
                'city' => 'Mumbai',
                'payment_terms_days' => 45,
                'is_active' => '1',
            ])->assertRedirect();

        $this->assertDatabaseHas('suppliers', ['id' => $unused->id, 'name' => 'Updated Pharma Dist', 'city' => 'Mumbai']);

        // Delete unused succeeds
        $this->actingAs($this->owner)
            ->delete(route('pharmacy.suppliers.destroy', $unused))
            ->assertRedirect(route('pharmacy.suppliers.index'));

        $this->assertSoftDeleted('suppliers', ['id' => $unused->id]);

        // Seeded supplier with purchases cannot be deleted
        $withPurchases = Supplier::withoutGlobalScopes()->where('tenant_id', $tenant->id)->has('purchases')->first();
        if ($withPurchases) {
            $this->actingAs($this->owner)
                ->delete(route('pharmacy.suppliers.destroy', $withPurchases))
                ->assertSessionHas('error');

            $this->assertDatabaseHas('suppliers', ['id' => $withPurchases->id]);
        }
    }

    public function test_customer_search_update_and_delete_protection(): void
    {
        $tenant = $this->owner->primaryTenant();

        $unused = Customer::create([
            'tenant_id' => $tenant->id,
            'name' => 'Walkin Test Person',
            'mobile' => '9998887776',
            'is_active' => true,
        ]);

        $this->actingAs($this->owner)
            ->get(route('pharmacy.customers.index', ['search' => 'Walkin Test']))
            ->assertOk()
            ->assertSee('Walkin Test Person');

        $this->actingAs($this->owner)
            ->put(route('pharmacy.customers.update', $unused), [
                'name' => 'Updated Customer Name',
                'mobile' => '9998887776',
                'credit_limit' => 5000,
                'is_active' => '1',
            ])->assertRedirect();

        $this->assertDatabaseHas('customers', ['id' => $unused->id, 'name' => 'Updated Customer Name', 'credit_limit' => 5000]);

        $this->actingAs($this->owner)
            ->delete(route('pharmacy.customers.destroy', $unused))
            ->assertRedirect(route('pharmacy.customers.index'));

        $this->assertSoftDeleted('customers', ['id' => $unused->id]);

        $withSales = Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->has('sales')->first();
        if ($withSales) {
            $this->actingAs($this->owner)
                ->delete(route('pharmacy.customers.destroy', $withSales))
                ->assertSessionHas('error');

            $this->assertDatabaseHas('customers', ['id' => $withSales->id]);
        }
    }

    public function test_batch_quarantine_activate_and_expired_block(): void
    {
        $tenant = $this->owner->primaryTenant();

        $activeBatch = MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->firstOrFail();

        $this->actingAs($this->owner)
            ->post(route('pharmacy.batches.status', $activeBatch), ['status' => 'quarantined'])
            ->assertRedirect();
        $this->assertSame('quarantined', $activeBatch->fresh()->status);

        $this->actingAs($this->owner)
            ->post(route('pharmacy.batches.status', $activeBatch), ['status' => 'active'])
            ->assertRedirect();
        $this->assertSame('active', $activeBatch->fresh()->status);

        $expiredBatch = MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->first();

        if ($expiredBatch) {
            $this->actingAs($this->owner)
                ->post(route('pharmacy.batches.status', $expiredBatch), ['status' => 'active'])
                ->assertSessionHas('error');
            $this->assertNotSame('active', $expiredBatch->fresh()->status);
        }
    }

    public function test_other_vertical_cannot_modify_pharmacy_suppliers_customers_or_batches(): void
    {
        $tenant = $this->owner->primaryTenant();
        $supplier = Supplier::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $customer = Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $batch = MedicineBatch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        // ResolveTenant runs before SubstituteBindings, returning 404 anti-enumeration.
        $this->actingAs($this->otherTenantOwner)
            ->put(route('pharmacy.suppliers.update', $supplier), ['name' => 'Hack'])
            ->assertNotFound();

        $this->actingAs($this->otherTenantOwner)
            ->delete(route('pharmacy.customers.destroy', $customer))
            ->assertNotFound();

        $this->actingAs($this->otherTenantOwner)
            ->post(route('pharmacy.batches.status', $batch), ['status' => 'quarantined'])
            ->assertNotFound();
    }
}
