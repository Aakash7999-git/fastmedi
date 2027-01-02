<?php

namespace Tests\Feature\Security;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\TotpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class P0SecurityRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected array $labEndpoints = [
        '/api/v1/laboratory/tests',
        '/api/v1/laboratory/orders',
        '/api/v1/laboratory/samples',
        '/api/v1/laboratory/reports',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pending_tenant_cannot_access_laboratory_apis(): void
    {
        $pendingLabUser = User::where('email', 'lab@demo.fastmedi.local')->firstOrFail();
        $tenant = $pendingLabUser->primaryTenant();
        $this->assertSame(TenantStatus::PENDING_APPROVAL, $tenant->status);

        Sanctum::actingAs($pendingLabUser);

        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
        }
    }

    public function test_suspended_tenant_cannot_access_laboratory_apis(): void
    {
        $owner = User::where('email', 'apexlab@demo.fastmedi.local')->firstOrFail();
        $tenant = $owner->primaryTenant();
        $tenant->update(['status' => TenantStatus::SUSPENDED]);

        Sanctum::actingAs($owner);

        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
        }
    }

    public function test_unsupported_business_type_is_denied_on_laboratory_apis(): void
    {
        $pharmacyOwner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $clinicOwner = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();

        Sanctum::actingAs($pharmacyOwner);
        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
        }

        Sanctum::actingAs($clinicOwner);
        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
        }
    }

    public function test_user_without_laboratory_permissions_receives_403(): void
    {
        $cashier = User::where('email', 'cashier@demo.fastmedi.local')->firstOrFail();
        Sanctum::actingAs($cashier);

        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
        }

        // Also test a user belonging to an active lab tenant with zero lab permissions
        $lab = Tenant::where('code', 'FM-LAB-0002')->firstOrFail();
        $plainUser = User::factory()->create(['is_active' => true, 'user_type' => 'staff']);
        $lab->users()->attach($plainUser->id, ['status' => 'active', 'is_owner' => false]);

        Sanctum::actingAs($plainUser);
        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
        }
    }

    public function test_authorized_laboratory_user_can_access_permitted_endpoints(): void
    {
        $owner = User::where('email', 'apexlab@demo.fastmedi.local')->firstOrFail();
        Sanctum::actingAs($owner);

        foreach ($this->labEndpoints as $endpoint) {
            $this->getJson($endpoint)->assertOk()->assertJsonStructure(['data']);
        }
    }

    public function test_mfa_enabled_user_cannot_obtain_api_token_without_valid_otp(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
        ])->save();

        // Missing code
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
        ])->assertForbidden()
            ->assertJson(['mfa_required' => true])
            ->assertJsonMissingPath('token');

        // Invalid code
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
            'code' => '000000',
        ])->assertUnauthorized()
            ->assertJson(['mfa_required' => true])
            ->assertJsonMissingPath('token');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_valid_mfa_totp_allows_api_login_and_issues_token(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
        ])->save();

        $validCode = $totp->calculateCode($secret, (int) floor(time() / 30));

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
            'code' => $validCode,
        ])->assertOk()
            ->assertJsonStructure(['token', 'user' => ['uuid', 'email']]);

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_mfa_recovery_code_works_once_and_is_consumed(): void
    {
        $totp = app(TotpService::class);
        $user = User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
        $user->forceFill([
            'mfa_secret' => $totp->generateSecret(),
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => ['ABCD-1234', 'EFGH-5678'],
        ])->save();

        // First use succeeds (case-insensitive)
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
            'code' => 'abcd-1234',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->assertSame(['EFGH-5678'], $user->fresh()->mfa_recovery_codes);

        // Second use of consumed recovery code fails
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
            'code' => 'ABCD-1234',
        ])->assertUnauthorized()
            ->assertJson(['mfa_required' => true])
            ->assertJsonMissingPath('token');
    }

    public function test_api_login_locks_account_after_five_failed_attempts_and_does_not_enumerate(): void
    {
        $unknown = $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.test',
            'password' => 'WrongPass1',
        ])->assertUnauthorized()->assertJson(['message' => 'Invalid credentials.']);

        $user = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $max = (int) config('fastmedi.security.max_failed_login_attempts', 5);

        for ($i = 0; $i < $max; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'WrongPass1',
            ])->assertUnauthorized()->assertJson(['message' => $unknown->json('message')]);
        }

        $user->refresh();
        $this->assertSame($max, $user->failed_login_attempts);
        $this->assertTrue($user->isLocked());

        // Locked account cannot authenticate even with valid password
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
        ])->assertStatus(423)->assertJsonMissingPath('token');

        // Unlock & simulate prior failed attempts < max, verify successful login resets counter
        $user->forceFill(['failed_login_attempts' => 2, 'locked_until' => null])->save();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo@12345',
        ])->assertOk()->assertJsonStructure(['token']);

        $user->refresh();
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
    }
}
