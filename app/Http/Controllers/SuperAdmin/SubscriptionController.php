<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\BillingCycle;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    public function index(Request $request): View
    {
        $query = Subscription::withoutGlobalScopes()
            ->with(['tenant', 'plan'])
            ->where('is_current', true);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $subscriptions = $query->latest()->paginate(15)->withQueryString();
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $tenants = Tenant::orderBy('name')->get(['id', 'name', 'code']);

        return view('super-admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'plans' => $plans,
            'tenants' => $tenants,
            'statuses' => SubscriptionStatus::cases(),
        ]);
    }

    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'status' => ['required', 'in:trialing,active,expired,cancelled'],
            'custom_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tenant = Tenant::findOrFail($data['tenant_id']);
        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);

        $this->subscriptionService->activatePlan(
            tenant: $tenant,
            plan: $plan,
            cycle: BillingCycle::from($data['billing_cycle']),
            actor: $request->user(),
            status: SubscriptionStatus::from($data['status']),
            customDays: $data['custom_days'] ? (int) $data['custom_days'] : null,
            notes: $data['notes'] ?? null,
        );

        return back()->with('status', "Assigned {$plan->name} plan to {$tenant->name}.");
    }

    public function payments(Request $request): View
    {
        $query = SubscriptionPayment::withoutGlobalScopes()
            ->with(['tenant', 'plan', 'submitter', 'approver']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('super-admin.payments.index', [
            'payments' => $query->latest()->paginate(15)->withQueryString(),
            'statuses' => PaymentStatus::cases(),
        ]);
    }

    public function approvePayment(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        if ($payment->status === PaymentStatus::PAID) {
            return back()->with('info', 'This payment has already been approved.');
        }

        $this->subscriptionService->approvePayment($payment, $request->user());

        return back()->with('status', "Payment {$payment->invoice_number} approved and subscription activated.");
    }

    public function rejectPayment(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->subscriptionService->rejectPayment($payment, $request->user(), $data['reason']);

        return back()->with('status', "Payment {$payment->invoice_number} rejected.");
    }
}
