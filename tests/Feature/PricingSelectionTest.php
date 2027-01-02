<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_renders_all_plans_with_accessible_selection_and_separate_popular_badge(): void
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $this->assertCount(5, $plans);

        $response = $this->get('/')->assertOk();

        foreach ($plans as $plan) {
            $response->assertSee($plan->name);
            $response->assertSee('data-plan-id="'.$plan->id.'"', false);
        }

        $response->assertSee('Popular');
        $response->assertSee('Selected');
        $response->assertSee('1 Branch');
        $response->assertDontSee('1 Branches');
        $response->assertSee('custom-plan-modal', false);
    }

    public function test_registration_page_preserves_selected_plan_id_and_falls_back_for_custom(): void
    {
        $enterprise = SubscriptionPlan::where('code', 'enterprise')->firstOrFail();
        $custom = SubscriptionPlan::where('is_custom', true)->firstOrFail();
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $this->get(route('register', ['plan' => $enterprise->id]))
            ->assertOk()
            ->assertSee('value="'.$enterprise->id.'" selected', false);

        // Passing a custom plan ID should safely fall back to starter on the registration form
        $this->get(route('register', ['plan' => $custom->id]))
            ->assertOk()
            ->assertSee('value="'.$starter->id.'" selected', false);
    }

    public function test_registration_persists_chosen_plan_id_and_rejects_custom_plan_id(): void
    {
        $basic = SubscriptionPlan::where('code', 'basic')->firstOrFail();
        $custom = SubscriptionPlan::where('is_custom', true)->firstOrFail();

        $payload = [
            'business_name' => 'HealthPlus Clinic',
            'business_type' => 'clinic',
            'owner_name' => 'Dr. Meera',
            'email' => 'meera@clinic.test',
            'mobile' => '9876500111',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'address_line_1' => '22 MG Road',
            'state' => 'Karnataka',
            'district' => 'Bengaluru',
            'city' => 'Bengaluru',
            'pin_code' => '560001',
            'license_details' => [
                'clinical_establishment_reg' => 'KA-CLN-100',
                'doctor_reg_number' => 'KMC-500',
            ],
            'dpdp_consent' => '1',
        ];

        // Custom plan rejected server-side
        $this->post('/register', array_merge($payload, ['plan_id' => $custom->id]))
            ->assertSessionHasErrors('plan_id');

        // Valid Basic plan persisted to subscription
        $this->post('/register', array_merge($payload, ['plan_id' => $basic->id]))
            ->assertRedirect(route('onboarding.status'));

        $tenant = Tenant::where('name', 'HealthPlus Clinic')->firstOrFail();
        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $basic->id,
            'status' => 'trialing',
        ]);
    }

    public function test_custom_plan_enquiry_validates_logs_audit_and_notifies_super_admin(): void
    {
        $custom = SubscriptionPlan::where('is_custom', true)->firstOrFail();
        $admin = User::where('is_super_admin', true)->firstOrFail();
        $beforeCount = $admin->notifications()->count();

        $this->post(route('custom-plan.enquiry'), [
            'plan_id' => $custom->id,
            'organization_name' => 'Metro Care Group',
            'contact_name' => 'Sanjay Patel',
            'email' => 'sanjay@metrocare.in',
            'phone' => '9876543210',
            'business_type' => 'hospital',
            'branches_estimate' => 12,
            'message' => 'Dedicated DB with custom SLA.',
        ])->assertRedirect(route('home').'#pricing')
            ->assertSessionHas('custom_enquiry_success');

        $this->assertTrue(
            AuditLog::where('event', 'subscription.custom_enquiry')
                ->where('description', 'like', '%Metro Care Group%')
                ->exists()
        );
        $this->assertGreaterThan($beforeCount, $admin->fresh()->notifications()->count());
    }
}
