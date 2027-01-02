<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterBusinessRequest;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use App\Services\Auth\OtpService;
use App\Services\Onboarding\BusinessRegistrationService;
use App\Services\Onboarding\BusinessRequirementService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterBusinessController extends Controller
{
    public function __construct(
        protected BusinessRequirementService $requirements,
        protected BusinessRegistrationService $registration,
        protected OtpService $otpService,
    ) {}

    public function create(Request $request): View
    {
        $plans = SubscriptionPlan::where('is_active', true)->where('is_custom', false)->orderBy('sort_order')->get();
        $requestedPlanId = $request->integer('plan');
        $selectedPlanId = $plans->contains('id', $requestedPlanId)
            ? $requestedPlanId
            : ($plans->firstWhere('code', 'starter')?->id ?? $plans->first()?->id);

        return view('auth.register', [
            'businessSchemas' => $this->requirements->allSchemas(),
            'states' => config('fastmedi.indian_states', []),
            'plans' => $plans,
            'selectedPlanId' => $selectedPlanId,
        ]);
    }

    public function store(RegisterBusinessRequest $request): RedirectResponse
    {
        $result = $this->registration->register(
            $request->validated(),
            $request->file('logo')
        );

        $user = $result['user'];
        $tenant = $result['tenant'];

        event(new Registered($user));

        $otpResult = $this->otpService->sendOtp($user, $user->mobile, 'mobile', 'registration');

        // Notify Super Admins about new registration pending review.
        User::where('is_super_admin', true)->each(function (User $admin) use ($tenant) {
            $admin->notify(new SystemAlertNotification(
                title: 'New Business Registration',
                message: "{$tenant->name} ({$tenant->business_type->shortLabel()}) registered with code {$tenant->code}.",
                actionUrl: route('super-admin.businesses.show', $tenant),
                category: 'onboarding',
                tenantId: $tenant->id,
            ));
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_tenant_id', $tenant->id);

        if ($otpResult['dev_code']) {
            $request->session()->flash('dev_otp_hint', $otpResult['dev_code']);
        }

        return redirect()->route('onboarding.status')
            ->with('status', "Registration successful! Your business ID is {$tenant->code}. Please verify your email and mobile number.");
    }
}
