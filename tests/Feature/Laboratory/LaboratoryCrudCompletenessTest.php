<?php

namespace Tests\Feature\Laboratory;

use App\Models\User;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Models\LaboratoryTestParameter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoryCrudCompletenessTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $otherTenantOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'apexlab@demo.fastmedi.local')->firstOrFail();
        $this->otherTenantOwner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
    }

    public function test_catalogue_test_update_and_parameter_delete(): void
    {
        $tenant = $this->owner->primaryTenant();
        $test = LaboratoryTest::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->put(route('laboratory.catalogue.tests.update', $test), [
                'name' => $test->name.' (Updated)',
                'category' => $test->category,
                'sample_type' => $test->sample_type,
                'container_type' => $test->container_type,
                'turnaround_hours' => 6,
                'price' => 450,
                'is_active' => '1',
            ])->assertRedirect();

        $this->assertDatabaseHas('laboratory_tests', ['id' => $test->id, 'turnaround_hours' => 6, 'price' => 450]);

        $param = LaboratoryTestParameter::create([
            'tenant_id' => $tenant->id,
            'test_id' => $test->id,
            'name' => 'Temp Parameter',
            'result_type' => 'numeric',
        ]);

        $this->actingAs($this->owner)
            ->delete(route('laboratory.catalogue.parameters.destroy', [$test, $param]))
            ->assertRedirect();

        $this->assertDatabaseMissing('laboratory_test_parameters', ['id' => $param->id]);
    }

    public function test_orders_and_samples_filters_and_isolation(): void
    {
        $this->actingAs($this->owner)
            ->get(route('laboratory.orders.index', ['search' => 'LAB-']))
            ->assertOk();

        $this->actingAs($this->owner)
            ->get(route('laboratory.samples.index', ['status' => 'collected']))
            ->assertOk();

        $tenant = $this->owner->primaryTenant();
        $test = LaboratoryTest::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->otherTenantOwner)
            ->put(route('laboratory.catalogue.tests.update', $test), ['name' => 'Hack', 'category' => 'X', 'sample_type' => 'X', 'container_type' => 'X', 'turnaround_hours' => 1, 'price' => 1])
            ->assertNotFound();
    }
}
