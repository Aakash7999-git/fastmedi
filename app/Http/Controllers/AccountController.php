<?php

namespace App\Http\Controllers;

use App\Services\Audit\AuditLogService;
use App\Services\Auth\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        protected TotpService $totp,
        protected AuditLogService $auditLog,
    ) {}

    public function security(Request $request): View
    {
        $user = $request->user();

        if (! $user->mfa_enabled && ! $request->session()->has('mfa_setup_secret')) {
            $request->session()->put('mfa_setup_secret', $this->totp->generateSecret());
        }

        $setupSecret = $request->session()->get('mfa_setup_secret');
        $otpAuthUri = $setupSecret ? $this->totp->getOtpAuthUri($setupSecret, $user->email) : null;

        $sessions = collect();
        if (config('session.driver') === 'database') {
            $sessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
                ->map(function ($session) use ($request) {
                    $session->is_current = $session->id === $request->session()->getId();

                    return $session;
                });
        }

        $loginActivities = $user->loginActivities()->take(15)->get();

        return view('account.security', compact('user', 'setupSecret', 'otpAuthUri', 'sessions', 'loginActivities'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);
        $this->auditLog->log('account.password_changed', 'users', 'User updated their account password.', $request->user());

        return back()->with('status', 'Password updated successfully.');
    }

    public function enableMfa(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $secret = $request->session()->get('mfa_setup_secret');
        if (! $secret || ! $this->totp->verifyCode($secret, $request->input('code'))) {
            return back()->withErrors(['mfa_code' => 'Invalid 6-digit authenticator code. Please try again.']);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();
        $request->user()->forceFill([
            'mfa_secret' => $secret,
            'mfa_recovery_codes' => $recoveryCodes,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('mfa_setup_secret');
        $this->auditLog->log('account.mfa_enabled', 'users', 'Enabled two-factor authentication (TOTP).', $request->user());

        return back()->with('status', 'Two-factor authentication enabled successfully.')
            ->with('recovery_codes', $recoveryCodes);
    }

    public function disableMfa(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
            'mfa_enabled' => false,
            'mfa_confirmed_at' => null,
        ])->save();

        $this->auditLog->log('account.mfa_disabled', 'users', 'Disabled two-factor authentication.', $request->user());

        return back()->with('status', 'Two-factor authentication has been disabled.');
    }

    public function revokeSession(Request $request, string $sessionId): RedirectResponse
    {
        if (config('session.driver') === 'database') {
            DB::table('sessions')
                ->where('id', $sessionId)
                ->where('user_id', $request->user()->id)
                ->delete();
        }

        return back()->with('status', 'Selected session has been terminated.');
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        if (config('session.driver') === 'database') {
            DB::table('sessions')
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', 'All other active sessions have been signed out.');
    }
}
