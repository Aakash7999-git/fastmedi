<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\TotpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_loads_with_dynamic_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Starter');
        $response->assertSee('Professional');
        $response->assertSee('Enterprise');
    }

    public function test_medical_store_registration_creates_tenant_branch_settings_and_trial(): void
    {
        $response = $this->post('/register', [
            'business_name' => 'Wellness Pharma',
            'business_type' => 'medical_store',
            'owner_name' => 'Ramesh Kumar',
            'email' => 'wellness@example.test',
            'mobile' => '9876501234',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'address_line_1' => '12 Station Road',
            'state' => 'Maharashtra',
            'district' => 'Mumbai',
            'city' => 'Mumbai',
            'pin_code' => '400001',
            'license_details' => [
                'drug_license_number' => 'DL-MH-9988',
                'pharmacist_reg_number' => 'PCI-5566',
            ],
            'dpdp_consent' => '1',
        ]);

        $response->assertRedirect(route('onboarding.status'));

        $this->assertDatabaseHas('tenants', [
            'name' => 'Wellness Pharma',
            'business_type' => 'medical_store',
            'status' => TenantStatus::PENDING_VERIFICATION->value,
        ]);

        $tenant = Tenant::where('name', 'Wellness Pharma')->firstOrFail();
        $this->assertDatabaseHas('branches', ['tenant_id' => $tenant->id, 'is_main' => true]);
        $this->assertDatabaseHas('subscriptions', ['tenant_id' => $tenant->id, 'status' => 'trialing']);
        $this->assertDatabaseHas('tenant_settings', ['tenant_id' => $tenant->id, 'key' => 'currency', 'value' => 'INR']);
    }

    public function test_registration_enforces_business_specific_license_requirements(): void
    {
        // Hospital requires hospital_license_number, bmw_authorization, bed_capacity
        $response = $this->post('/register', [
            'business_name' => 'City General Hospital',
            'business_type' => 'hospital',
            'owner_name' => 'Dr. A. Sen',
            'email' => 'cityhosp@example.test',
            'mobile' => '9876509999',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'address_line_1' => '10 Park Street',
            'state' => 'West Bengal',
            'district' => 'Kolkata',
            'city' => 'Kolkata',
            'pin_code' => '700016',
            'license_details' => [],
            'dpdp_consent' => '1',
        ]);

        $response->assertSessionHasErrors([
            'license_details.hospital_license_number',
            'license_details.bmw_authorization',
            'license_details.bed_capacity',
        ]);
    }

    public function test_login_logout_and_failed_login_lockout(): void
    {
        $user = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();

        // Wrong password locks account after configured max attempts
        $max = (int) config('fastmedi.security.max_failed_login_attempts', 5);
        for ($i = 0; $i < $max; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'WrongPass1',
            ])->assertSessionHasErrors('email');
        }

        $user->refresh();
        $this->assertTrue($user->isLocked());

        // Even with valid password, locked account cannot sign in
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
        ])->assertSessionHasErrors('email');

        // Unlock and verify clean login + logout
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
        ])->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_reset_flow(): void
    {
        $user = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewPass1234', $user->fresh()->password));
    }

    public function test_mfa_challenge_protects_login(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
        ])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
        ])->assertRedirect(route('mfa.challenge'));

        $this->assertGuest();

        $validCode = $totp->calculateCode($secret, (int) floor(time() / 30));
        $this->post('/mfa/challenge', ['code' => $validCode])
            ->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
