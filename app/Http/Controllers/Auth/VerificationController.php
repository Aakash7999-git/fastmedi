<?php

namespace App\Http\Controllers\Auth;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Services\Auth\OtpService;
use App\Services\Onboarding\BusinessRequirementService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected BusinessRequirementService $requirements,
    ) {}

    public function status(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->is_super_admin) {
            return redirect()->route('super-admin.dashboard');
        }

        $tenant = $user->primaryTenant();
        if ($tenant && $tenant->status === TenantStatus::ACTIVE) {
            return redirect()->route('owner.dashboard');
        }

        $checklist = $tenant ? $this->requirements->documentChecklistFor($tenant->business_type) : [];
        $documents = $tenant ? $tenant->documents()->latest()->get() : collect();

        return view('auth.onboarding-status', [
            'user' => $user,
            'tenant' => $tenant,
            'checklist' => $checklist,
            'documents' => $documents,
        ]);
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();
        $this->promoteIfFullyVerified($request->user());

        return redirect()->route('onboarding.status')->with('status', 'Email address verified successfully.');
    }

    public function resendEmail(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return back()->with('status', 'Your email is already verified.');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A fresh email verification link has been sent.');
    }

    public function sendMobileOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->mobile) {
            return back()->withErrors(['otp' => 'No mobile number is associated with your account.']);
        }

        $result = $this->otpService->sendOtp($user, $user->mobile, 'mobile', 'registration');

        $redirect = back()->with('status', 'Verification OTP sent to your registered mobile number.');
        if ($result['dev_code']) {
            $redirect->with('dev_otp_hint', $result['dev_code']);
        }

        return $redirect;
    }

    public function verifyMobileOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $user = $request->user();
        if (! $this->otpService->verifyOtp($user, $request->input('otp'), 'mobile', 'registration')) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP code. Please try again.']);
        }

        $this->promoteIfFullyVerified($user);

        return back()->with('status', 'Mobile number verified successfully!');
    }

    protected function promoteIfFullyVerified($user): void
    {
        $tenant = $user->primaryTenant();
        if ($tenant && $tenant->status === TenantStatus::PENDING_VERIFICATION) {
            if ($user->hasVerifiedEmail() && $user->hasVerifiedMobile()) {
                $tenant->update(['status' => TenantStatus::PENDING_APPROVAL]);
            }
        }
    }
}
