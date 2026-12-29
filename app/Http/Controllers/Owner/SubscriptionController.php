<?php

namespace App\Http\Controllers\Owner;

use App\Enums\BillingCycle;
use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\Subscription\SubscriptionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SubscriptionService $subscriptionService,
    ) {}

    public function index(): View
    {
        $tenant = $this->tenantContext->get();
        $tenant->load(['currentSubscription.plan.features']);

        $plans = SubscriptionPlan::with('features')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $history = $tenant->subscriptions()->with('plan')->take(10)->get();
        $payments = $tenant->payments()->with('plan')->take(15)->get();

        return view('owner.subscription.index', [
            'tenant' => $tenant,
            'currentSubscription' => $tenant->currentSubscription,
            'plans' => $plans,
            'history' => $history,
            'payments' => $payments,
            'gstRate' => (float) PlatformSetting::getValue('platform_gst_rate', 18),
            'userCount' => $tenant->users()->wherePivot('status', 'active')->count(),
            'branchCount' => $tenant->branches()->count(),
        ]);
    }

    public function submitPayment(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        $data = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'payment_method' => ['required', 'in:upi,bank_transfer,cheque,cash'],
            'reference_number' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $plan = SubscriptionPlan::where('id', $data['subscription_plan_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $payment = $this->subscriptionService->submitManualPayment(
            tenant: $tenant,
            plan: $plan,
            cycle: BillingCycle::from($data['billing_cycle']),
            paymentMethod: $data['payment_method'],
            referenceNumber: $data['reference_number'],
            submittedBy: $request->user(),
            notes: $data['notes'] ?? null,
            proofFile: $request->file('proof_file'),
        );

        return back()->with('status', "Payment request {$payment->invoice_number} submitted for Super Admin verification.");
    }

    public function invoice(SubscriptionPayment $payment): View
    {
        Gate::authorize('view', $payment);
        $payment->load(['tenant.profile', 'plan']);

        return view('owner.subscription.invoice', compact('payment'));
    }
}
