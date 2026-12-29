<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->superAdmin = User::where('is_super_admin', true)->firstOrFail();
    }

    public function test_super_admin_dashboard_and_tenant_switch_with_audit_log(): void
    {
        $tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Aarogya Care Pharmacy');

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.businesses.switch', $tenant))
            ->assertRedirect(route('owner.dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'tenant.switch_entered',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.exit-switch'))
            ->assertRedirect(route('super-admin.dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'tenant.switch_exited',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_super_admin_can_approve_pending_business(): void
    {
        $lab = Tenant::where('code', 'FM-LAB-0001')->firstOrFail();
        $this->assertSame(TenantStatus::PENDING_APPROVAL, $lab->status);

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.businesses.approve', $lab))
            ->assertRedirect();

        $this->assertSame(TenantStatus::ACTIVE, $lab->fresh()->status);
    }

    public function test_manual_payment_submission_and_super_admin_approval(): void
    {
        $owner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $clinic = Tenant::where('code', 'FM-CLN-0001')->firstOrFail();
        $proPlan = SubscriptionPlan::where('code', 'professional')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('owner.subscription.payments.store'), [
                'subscription_plan_id' => $proPlan->id,
                'billing_cycle' => 'monthly',
                'payment_method' => 'upi',
                'reference_number' => 'UTR-TEST-998877',
            ])
            ->assertRedirect();

        $payment = SubscriptionPayment::withoutGlobalScopes()
            ->where('reference_number', 'UTR-TEST-998877')
            ->firstOrFail();

        $this->assertSame(PaymentStatus::SUBMITTED, $payment->status);

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.payments.approve', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::PAID, $payment->fresh()->status);
        $this->assertSame($proPlan->id, $clinic->fresh()->currentSubscription->subscription_plan_id);
        $this->assertSame(SubscriptionStatus::ACTIVE, $clinic->fresh()->currentSubscription->status);
    }

    public function test_subscription_expiry_command_marks_overdue_subscriptions_expired(): void
    {
        $sub = Subscription::withoutGlobalScopes()->firstOrFail();
        $sub->update([
            'status' => SubscriptionStatus::ACTIVE,
            'ends_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:check-expiries')->assertExitCode(0);

        $this->assertSame(SubscriptionStatus::EXPIRED, $sub->fresh()->status);
    }
}
