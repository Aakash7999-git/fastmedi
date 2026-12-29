<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    public function index(): View
    {
        $plans = SubscriptionPlan::with(['features'])
            ->withCount(['subscriptions' => fn ($q) => $q->withoutGlobalScopes()->where('is_current', true)])
            ->orderBy('sort_order')
            ->get();

        return view('super-admin.plans.index', compact('plans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePlan($request);
        $data['slug'] = Str::slug($data['name']);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_custom'] = $request->boolean('is_custom');
        $data['is_active'] = $request->boolean('is_active', true);

        $plan = SubscriptionPlan::create($data);
        $this->syncDefaultFeatures($plan, $request->input('features_text', ''));

        $this->auditLog->log('plan.created', 'subscriptions', "Created subscription plan '{$plan->name}'.", $plan);

        return back()->with('status', "Plan '{$plan->name}' created.");
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $this->validatePlan($request, $plan->id);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_custom'] = $request->boolean('is_custom');
        $data['is_active'] = $request->boolean('is_active');

        $plan->update($data);

        if ($request->filled('features_text')) {
            $this->syncDefaultFeatures($plan, $request->input('features_text', ''));
        }

        $this->auditLog->log('plan.updated', 'subscriptions', "Updated subscription plan '{$plan->name}'.", $plan);

        return back()->with('status', "Plan '{$plan->name}' updated.");
    }

    protected function validatePlan(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:subscription_plans,code'.($ignoreId ? ','.$ignoreId : '')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', 'string', 'max:10'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'yearly_price' => ['required', 'numeric', 'min:0'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'max_users' => ['required', 'integer', 'min:-1'],
            'max_branches' => ['required', 'integer', 'min:-1'],
            'storage_limit_mb' => ['required', 'integer', 'min:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    protected function syncDefaultFeatures(SubscriptionPlan $plan, string $featuresText): void
    {
        $lines = collect(explode("\n", $featuresText))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        if ($lines->isEmpty()) {
            return;
        }

        foreach ($lines as $idx => $label) {
            $key = Str::slug($label, '_');
            SubscriptionFeature::updateOrCreate(
                [
                    'subscription_plan_id' => $plan->id,
                    'feature_key' => $key,
                ],
                [
                    'feature_label' => $label,
                    'is_enabled' => true,
                    'sort_order' => $idx + 1,
                ]
            );
        }
    }
}
