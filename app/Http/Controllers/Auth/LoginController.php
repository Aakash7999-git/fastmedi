<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Auth\RedirectByRoleService;
use App\Services\Auth\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLog,
        protected RedirectByRoleService $redirector,
        protected TotpService $totp,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->auditLog->logLoginActivity('failed', null, null, $email, 'Account not found');

            return back()->withInput(['email' => $email])
                ->withErrors(['email' => 'Invalid email address or password.']);
        }

        if ($user->isLocked()) {
            $minutes = max(1, now()->diffInMinutes($user->locked_until));
            $this->auditLog->logLoginActivity('locked', $user->id, $user->primaryTenant()?->id, $email, 'Account temporarily locked');

            return back()->withInput(['email' => $email])
                ->withErrors(['email' => "Account temporarily locked due to repeated failed attempts. Try again in {$minutes} minute(s)."]);
        }

        if (! $user->is_active) {
            $this->auditLog->logLoginActivity('failed', $user->id, $user->primaryTenant()?->id, $email, 'Account deactivated');

            return back()->withInput(['email' => $email])
                ->withErrors(['email' => 'Your account has been deactivated. Please contact support or your administrator.']);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            $maxAttempts = (int) config('fastmedi.security.max_failed_login_attempts', 5);
            $lockMinutes = (int) config('fastmedi.security.lockout_minutes', 15);
            $attempts = $user->failed_login_attempts + 1;

            $updates = ['failed_login_attempts' => $attempts];
            if ($attempts >= $maxAttempts) {
                $updates['locked_until'] = now()->addMinutes($lockMinutes);
            }
            $user->forceFill($updates)->save();

            $this->auditLog->logLoginActivity('failed', $user->id, $user->primaryTenant()?->id, $email, 'Invalid password');

            return back()->withInput(['email' => $email])
                ->withErrors(['email' => 'Invalid email address or password.']);
        }

        // If optional MFA is enabled, challenge before finalizing authentication.
        if ($user->mfa_enabled && $user->mfa_secret) {
            $request->session()->put([
                'mfa.user_id' => $user->id,
                'mfa.remember' => $request->boolean('remember'),
            ]);

            $this->auditLog->logLoginActivity('mfa_required', $user->id, $user->primaryTenant()?->id, $email);

            return redirect()->route('mfa.challenge');
        }

        return $this->finalizeLogin($request, $user, $request->boolean('remember'));
    }

    public function showMfaChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('mfa.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.mfa-challenge');
    }

    public function verifyMfaChallenge(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $userId = $request->session()->get('mfa.user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);
        if (! $user || ! $user->mfa_secret) {
            return redirect()->route('login');
        }

        $code = trim($request->input('code'));
        $valid = $this->totp->verifyCode($user->mfa_secret, $code);

        if (! $valid) {
            $recoveryCodes = $user->mfa_recovery_codes ?? [];
            $normalized = strtoupper($code);
            if (in_array($normalized, $recoveryCodes, true)) {
                $remaining = array_values(array_diff($recoveryCodes, [$normalized]));
                $user->forceFill(['mfa_recovery_codes' => $remaining])->save();
                $valid = true;
            }
        }

        if (! $valid) {
            $this->auditLog->logLoginActivity('mfa_failed', $user->id, $user->primaryTenant()?->id, $user->email, 'Invalid MFA code');

            return back()->withErrors(['code' => 'Invalid authenticator or recovery code.']);
        }

        $remember = (bool) $request->session()->pull('mfa.remember', false);
        $request->session()->forget('mfa.user_id');

        return $this->finalizeLogin($request, $user, $remember);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->auditLog->logLoginActivity('logout', $user->id, $request->session()->get('active_tenant_id'), $user->email);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out securely.');
    }

    protected function finalizeLogin(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $tenant = $user->is_super_admin ? null : $user->primaryTenant();
        if ($tenant instanceof Tenant) {
            $request->session()->put('active_tenant_id', $tenant->id);
        } else {
            $request->session()->forget('active_tenant_id');
        }

        $this->auditLog->logLoginActivity('success', $user->id, $tenant?->id, $user->email);

        return redirect()->intended($this->redirector->routeFor($user));
    }
}
