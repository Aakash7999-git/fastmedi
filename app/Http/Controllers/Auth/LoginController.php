<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Auth\AuthSecurityService;
use App\Services\Auth\RedirectByRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Local-development-only demo accounts (no passwords stored or exposed).
     *
     * @var array<int, array{email: string, label: string, role: string, icon: string, tone: string, badge?: string}>
     */
    public const DEMO_ACCOUNTS = [
        [
            'email' => 'admin@fastmedi.local',
            'label' => 'Super Admin',
            'role' => 'Platform Console',
            'icon' => 'shield',
            'tone' => 'slate',
        ],
        [
            'email' => 'pharmacy@demo.fastmedi.local',
            'label' => 'Pharmacy Owner',
            'role' => 'Aarogya Care Pharmacy',
            'icon' => 'pill',
            'tone' => 'teal',
        ],
        [
            'email' => 'cashier@demo.fastmedi.local',
            'label' => 'Pharmacy Cashier',
            'role' => 'POS Billing Staff',
            'icon' => 'receipt',
            'tone' => 'emerald',
        ],
        [
            'email' => 'clinic@demo.fastmedi.local',
            'label' => 'Clinic Owner / Doctor',
            'role' => 'LifeLine Family Clinic',
            'icon' => 'heart',
            'tone' => 'sky',
        ],
        [
            'email' => 'hospital@demo.fastmedi.local',
            'label' => 'Hospital Owner',
            'role' => 'MedVista Hospital',
            'icon' => 'building',
            'tone' => 'indigo',
        ],
        [
            'email' => 'apexlab@demo.fastmedi.local',
            'label' => 'Laboratory Owner',
            'role' => 'Apex Pathology',
            'icon' => 'beaker',
            'tone' => 'cyan',
        ],
        [
            'email' => 'lab@demo.fastmedi.local',
            'label' => 'Lab Owner',
            'role' => 'Precision Diagnostics',
            'icon' => 'beaker',
            'tone' => 'amber',
            'badge' => 'Pending',
        ],
        [
            'email' => 'patient@demo.fastmedi.local',
            'label' => 'Patient',
            'role' => 'Patient Health Portal',
            'icon' => 'user',
            'tone' => 'teal',
        ],
    ];

    public function __construct(
        protected AuditLogService $auditLog,
        protected RedirectByRoleService $redirector,
        protected AuthSecurityService $authSecurity,
    ) {}

    public function create(): View
    {
        $quickLoginEnabled = $this->quickLoginEnabled();
        $quickAccounts = $quickLoginEnabled ? $this->availableDemoAccounts() : [];

        return view('auth.login', compact('quickLoginEnabled', 'quickAccounts'));
    }

    public function quickLogin(Request $request): RedirectResponse
    {
        abort_unless($this->quickLoginEnabled(), 404);

        $allowedEmails = array_column(self::DEMO_ACCOUNTS, 'email');
        $validated = $request->validate([
            'email' => ['required', 'email', Rule::in($allowedEmails)],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->auditLog->logLoginActivity('failed', null, null, $email, 'Quick login account not found');

            return redirect()->route('login')->withErrors(['email' => 'Selected demo account is not available in the database.']);
        }

        if ($user->isLocked()) {
            $minutes = $this->authSecurity->lockedMinutesRemaining($user);
            $this->auditLog->logLoginActivity('locked', $user->id, $user->primaryTenant()?->id, $email, 'Quick login account locked');

            return redirect()->route('login')->withErrors([
                'email' => "Account temporarily locked due to repeated failed attempts. Try again in {$minutes} minute(s).",
            ]);
        }

        if (! $user->is_active) {
            $this->auditLog->logLoginActivity('failed', $user->id, $user->primaryTenant()?->id, $email, 'Quick login account deactivated');

            return redirect()->route('login')->withErrors([
                'email' => 'This demo account has been deactivated.',
            ]);
        }

        // Preserve MFA enforcement even on local quick login.
        if ($user->mfa_enabled && $user->mfa_secret) {
            $request->session()->put([
                'mfa.user_id' => $user->id,
                'mfa.remember' => false,
            ]);

            $this->auditLog->logLoginActivity('mfa_required', $user->id, $user->primaryTenant()?->id, $email, 'Quick login MFA challenge');

            return redirect()->route('mfa.challenge');
        }

        return $this->finalizeLogin($request, $user, false);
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
            $minutes = $this->authSecurity->lockedMinutesRemaining($user);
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
            $this->authSecurity->recordFailedAttempt($user);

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

        $valid = $this->authSecurity->verifyMfaCode($user, (string) $request->input('code'));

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

        $this->authSecurity->resetLoginSecurity($user, $request->ip());

        $tenant = $user->is_super_admin ? null : $user->primaryTenant();
        if ($tenant instanceof Tenant) {
            $request->session()->put('active_tenant_id', $tenant->id);
        } else {
            $request->session()->forget('active_tenant_id');
        }

        $this->auditLog->logLoginActivity('success', $user->id, $tenant?->id, $user->email);

        return redirect()->intended($this->redirector->routeFor($user));
    }

    protected function quickLoginEnabled(): bool
    {
        return app()->environment('local') && (bool) config('app.debug');
    }

    /**
     * @return array<int, array{email: string, label: string, role: string, icon: string, tone: string, name: string, is_active: bool, badge?: string}>
     */
    protected function availableDemoAccounts(): array
    {
        $emails = array_column(self::DEMO_ACCOUNTS, 'email');
        $users = User::whereIn('email', $emails)->get()->keyBy('email');

        $accounts = [];
        foreach (self::DEMO_ACCOUNTS as $item) {
            $user = $users->get($item['email']);
            if (! $user) {
                continue;
            }
            $accounts[] = array_merge($item, [
                'name' => $user->name,
                'is_active' => (bool) $user->is_active,
            ]);
        }

        return $accounts;
    }
}
