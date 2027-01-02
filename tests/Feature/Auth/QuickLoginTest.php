<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\TotpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Changing app env away from 'testing' activates real CSRF middleware in unit tests.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    protected function enableLocalMode(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['app.debug' => true]);
    }

    public function test_quick_login_is_hidden_and_blocked_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Quick Login')
            ->assertDontSee('login/quick');

        $this->post('/login/quick', ['email' => 'admin@fastmedi.local'])
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_quick_login_is_blocked_when_debug_is_disabled(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['app.debug' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Quick Login');

        $this->post('/login/quick', ['email' => 'admin@fastmedi.local'])
            ->assertNotFound();
    }

    public function test_quick_login_does_not_expose_passwords_in_html(): void
    {
        $this->enableLocalMode();

        $response = $this->get('/login')->assertOk();
        $response->assertSee('Quick Login');
        $response->assertDontSee('Admin@12345');
        $response->assertDontSee('Demo@12345');
    }

    public function test_all_eligible_demo_accounts_login_and_redirect_correctly(): void
    {
        $this->enableLocalMode();

        $cases = [
            ['admin@fastmedi.local', route('super-admin.dashboard')],
            ['pharmacy@demo.fastmedi.local', route('owner.dashboard')],
            ['cashier@demo.fastmedi.local', route('staff.dashboard')],
            ['clinic@demo.fastmedi.local', route('owner.dashboard')],
            ['hospital@demo.fastmedi.local', route('owner.dashboard')],
            ['apexlab@demo.fastmedi.local', route('owner.dashboard')],
            ['lab@demo.fastmedi.local', route('onboarding.status')],
            ['patient@demo.fastmedi.local', route('patient.dashboard')],
        ];

        foreach ($cases as [$email, $expectedRedirect]) {
            $user = User::where('email', $email)->firstOrFail();

            $this->post('/login/quick', ['email' => $email])
                ->assertRedirect($expectedRedirect);

            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_quick_login_still_requires_mfa_when_enabled(): void
    {
        $this->enableLocalMode();

        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = User::where('email', 'hospital@demo.fastmedi.local')->firstOrFail();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
        ])->save();

        $this->post('/login/quick', ['email' => $user->email])
            ->assertRedirect(route('mfa.challenge'));

        $this->assertGuest();

        $validCode = $totp->calculateCode($secret, (int) floor(time() / 30));
        $this->post('/mfa/challenge', ['code' => $validCode])
            ->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_quick_login_blocks_locked_and_non_allowlisted_accounts(): void
    {
        $this->enableLocalMode();

        $this->post('/login/quick', ['email' => 'arbitrary@example.test'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $user = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
        $user->forceFill(['locked_until' => now()->addMinutes(10)])->save();

        $this->post('/login/quick', ['email' => $user->email])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
