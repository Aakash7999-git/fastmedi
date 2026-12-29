<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndBranchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_staff_without_permission_cannot_access_super_admin_or_settings(): void
    {
        $pharmacist = User::where('email', 'pharmacist@demo.fastmedi.local')->firstOrFail();

        $this->actingAs($pharmacist)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($pharmacist)
            ->get(route('owner.settings.index'))
            ->assertForbidden();

        $this->actingAs($pharmacist)
            ->get(route('owner.staff.index'))
            ->assertForbidden();

        $this->actingAs($pharmacist)
            ->get(route('modules.medical-store.dashboard'))
            ->assertOk();
    }

    public function test_owner_cannot_access_super_admin_panel(): void
    {
        $owner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('super-admin.settings.index'))
            ->assertForbidden();
    }

    public function test_branch_management_crud_and_limit_enforcement(): void
    {
        // Clinic is on Basic plan (max_branches = 2), starts with 1 main branch
        $clinicOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $clinic = Tenant::where('code', 'FM-CLN-0001')->firstOrFail();

        // Create 2nd branch (allowed)
        $this->actingAs($clinicOwner)
            ->post(route('owner.branches.store'), [
                'name' => 'Indiranagar Branch',
                'code' => 'BLR-02',
                'city' => 'Bengaluru',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('branches', ['tenant_id' => $clinic->id, 'code' => 'BLR-02']);

        // Attempt 3rd branch (exceeds Basic plan limit of 2)
        $this->actingAs($clinicOwner)
            ->post(route('owner.branches.store'), [
                'name' => 'Koramangala Branch',
                'code' => 'BLR-03',
                'city' => 'Bengaluru',
            ])
            ->assertSessionHasErrors('branch');

        $this->assertDatabaseMissing('branches', ['code' => 'BLR-03']);

        // Deleting non-main branch works
        $branch = Branch::withoutGlobalScopes()->where('code', 'BLR-02')->firstOrFail();
        $this->actingAs($clinicOwner)
            ->delete(route('owner.branches.destroy', $branch))
            ->assertRedirect();

        $this->assertSoftDeleted('branches', ['id' => $branch->id]);
    }
}
