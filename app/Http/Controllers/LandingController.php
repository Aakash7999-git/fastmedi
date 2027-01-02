<?php

namespace App\Http\Controllers;

use App\Enums\BusinessType;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::with('features')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('landing', compact('plans'));
    }

    public function submitCustomEnquiry(Request $request, AuditLogService $auditLog): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('subscription_plans', 'id')->where(fn ($q) => $q->where('is_active', true)->where('is_custom', true)),
            ],
            'organization_name' => ['required', 'string', 'max:180'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'business_type' => ['required', Rule::in(BusinessType::values())],
            'branches_estimate' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $typeLabel = BusinessType::from($data['business_type'])->shortLabel();

        $auditLog->log(
            event: 'subscription.custom_enquiry',
            module: 'subscriptions',
            description: "Custom plan enquiry ({$plan->name}) from {$data['organization_name']} ({$typeLabel}) — {$data['contact_name']} <{$data['email']}>.",
            auditable: $plan,
            newValues: [
                'organization_name' => $data['organization_name'],
                'contact_name' => $data['contact_name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => trim($data['phone']),
                'business_type' => $data['business_type'],
                'branches_estimate' => $data['branches_estimate'] ?? null,
                'message' => $data['message'] ?? null,
            ],
        );

        User::where('is_super_admin', true)->each(function (User $admin) use ($data, $plan, $typeLabel) {
            $admin->notify(new SystemAlertNotification(
                title: "Custom Plan Enquiry: {$data['organization_name']}",
                message: "{$data['contact_name']} ({$typeLabel}, {$data['email']}) requested the {$plan->name} plan.",
                actionUrl: route('super-admin.plans.index'),
                category: 'subscription',
            ));
        });

        return redirect(route('home').'#pricing')
            ->with('custom_enquiry_success', "Thank you, {$data['contact_name']}! Your {$plan->name} plan enquiry for {$data['organization_name']} has been received. Our team will contact you shortly.");
    }
}
