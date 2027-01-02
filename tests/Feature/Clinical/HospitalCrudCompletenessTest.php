<?php

namespace Tests\Feature\Clinical;

use App\Models\User;
use App\Modules\Clinical\Models\Department;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\HospitalWard;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HospitalCrudCompletenessTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $otherTenantOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
        $this->otherTenantOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
    }

    public function test_department_update_and_delete_protection(): void
    {
        $tenant = $this->owner->primaryTenant();

        $unused = Department::create([
            'tenant_id' => $tenant->id,
            'name' => 'Temp Dept',
            'code' => 'TMP',
            'is_active' => true,
        ]);

        $this->actingAs($this->owner)
            ->put(route('hospital.departments.update', $unused), [
                'name' => 'Cardiology',
                'code' => 'card',
                'head_name' => 'Dr. Rao',
            ])->assertRedirect();

        $this->assertDatabaseHas('departments', ['id' => $unused->id, 'name' => 'Cardiology', 'code' => 'CARD']);

        $this->actingAs($this->owner)
            ->delete(route('hospital.departments.destroy', $unused))
            ->assertRedirect();
        $this->assertSoftDeleted('departments', ['id' => $unused->id]);

        $used = Department::withoutGlobalScopes()->where('tenant_id', $tenant->id)->has('doctors')->first();
        if ($used) {
            $this->actingAs($this->owner)
                ->delete(route('hospital.departments.destroy', $used))
                ->assertSessionHas('error');
        }
    }

    public function test_ward_add_bed_and_bed_maintenance_toggle(): void
    {
        $tenant = $this->owner->primaryTenant();
        $ward = HospitalWard::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->post(route('hospital.wards.beds.store', $ward), [
                'bed_number' => 'EXTRA-99',
                'daily_charge' => 2000,
            ])->assertRedirect();

        $bed = HospitalBed::withoutGlobalScopes()->where('ward_id', $ward->id)->where('bed_number', 'EXTRA-99')->firstOrFail();

        // Duplicate rejected
        $this->actingAs($this->owner)
            ->post(route('hospital.wards.beds.store', $ward), ['bed_number' => 'EXTRA-99'])
            ->assertSessionHasErrors('bed_number');

        // Toggle maintenance -> available
        $this->actingAs($this->owner)
            ->post(route('hospital.beds.status', $bed), ['status' => 'maintenance'])
            ->assertRedirect();
        $this->assertSame('maintenance', $bed->fresh()->status);

        $this->actingAs($this->owner)
            ->post(route('hospital.beds.status', $bed), ['status' => 'available'])
            ->assertRedirect();
        $this->assertSame('available', $bed->fresh()->status);

        // Occupied bed cannot be changed directly
        $occupied = HospitalBed::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('status', 'occupied')->first();
        if ($occupied) {
            $this->actingAs($this->owner)
                ->post(route('hospital.beds.status', $occupied), ['status' => 'maintenance'])
                ->assertSessionHas('error');
            $this->assertSame('occupied', $occupied->fresh()->status);
        }
    }

    public function test_admissions_filter_and_cross_tenant_block(): void
    {
        $this->actingAs($this->owner)
            ->get(route('hospital.admissions.index', ['status' => 'admitted']))
            ->assertOk();

        $tenant = $this->owner->primaryTenant();
        $dept = Department::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->otherTenantOwner)
            ->put(route('hospital.departments.update', $dept), ['name' => 'Hack', 'code' => 'HCK'])
            ->assertNotFound();
    }
}
