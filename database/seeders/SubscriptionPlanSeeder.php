<?php

namespace Database\Seeders;

use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'starter',
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Ideal for solo clinics and single-counter pharmacies starting digitally.',
                'currency' => 'INR',
                'monthly_price' => 499,
                'yearly_price' => 4990,
                'trial_days' => 14,
                'max_users' => 3,
                'max_branches' => 1,
                'storage_limit_mb' => 512,
                'is_featured' => false,
                'is_custom' => false,
                'sort_order' => 1,
                'features' => [
                    ['multi_branch', 'Multi-Branch Support', false],
                    ['custom_roles', 'Custom RBAC Roles', false],
                    ['audit_logs', 'Activity & Audit Logs', true],
                    ['api_access', 'REST API Access (Sanctum)', false],
                    ['priority_support', 'Priority Support', false],
                ],
            ],
            [
                'code' => 'basic',
                'name' => 'Basic',
                'slug' => 'basic',
                'description' => 'For growing medical stores, polyclinics, and diagnostic centres.',
                'currency' => 'INR',
                'monthly_price' => 999,
                'yearly_price' => 9990,
                'trial_days' => 14,
                'max_users' => 8,
                'max_branches' => 2,
                'storage_limit_mb' => 1024,
                'is_featured' => false,
                'is_custom' => false,
                'sort_order' => 2,
                'features' => [
                    ['multi_branch', 'Multi-Branch Support', true],
                    ['custom_roles', 'Custom RBAC Roles', false],
                    ['audit_logs', 'Activity & Audit Logs', true],
                    ['api_access', 'REST API Access (Sanctum)', false],
                    ['priority_support', 'Priority Support', false],
                ],
            ],
            [
                'code' => 'professional',
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Full control for multi-branch healthcare chains and mid-size hospitals.',
                'currency' => 'INR',
                'monthly_price' => 2499,
                'yearly_price' => 24990,
                'trial_days' => 14,
                'max_users' => 25,
                'max_branches' => 5,
                'storage_limit_mb' => 5120,
                'is_featured' => true,
                'is_custom' => false,
                'sort_order' => 3,
                'features' => [
                    ['multi_branch', 'Multi-Branch Support', true],
                    ['custom_roles', 'Custom RBAC Roles', true],
                    ['audit_logs', 'Activity & Audit Logs', true],
                    ['api_access', 'REST API Access (Sanctum)', true],
                    ['priority_support', 'Priority Support', true],
                ],
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'Unlimited scale with advanced governance for large hospital networks.',
                'currency' => 'INR',
                'monthly_price' => 5999,
                'yearly_price' => 59990,
                'trial_days' => 30,
                'max_users' => -1,
                'max_branches' => -1,
                'storage_limit_mb' => 51200,
                'is_featured' => false,
                'is_custom' => false,
                'sort_order' => 4,
                'features' => [
                    ['multi_branch', 'Multi-Branch Support', true],
                    ['custom_roles', 'Custom RBAC Roles', true],
                    ['audit_logs', 'Activity & Audit Logs', true],
                    ['api_access', 'REST API Access (Sanctum)', true],
                    ['priority_support', 'Priority Support', true],
                ],
            ],
            [
                'code' => 'custom',
                'name' => 'Custom',
                'slug' => 'custom',
                'description' => 'Dedicated DB-per-tenant, custom SLAs, and tailored onboarding.',
                'currency' => 'INR',
                'monthly_price' => 0,
                'yearly_price' => 0,
                'trial_days' => 30,
                'max_users' => -1,
                'max_branches' => -1,
                'storage_limit_mb' => 102400,
                'is_featured' => false,
                'is_custom' => true,
                'sort_order' => 5,
                'features' => [
                    ['multi_branch', 'Multi-Branch Support', true],
                    ['custom_roles', 'Custom RBAC Roles', true],
                    ['audit_logs', 'Activity & Audit Logs', true],
                    ['api_access', 'REST API Access (Sanctum)', true],
                    ['dedicated_db', 'Dedicated DB Option', true],
                ],
            ],
        ];

        foreach ($plans as $data) {
            $features = $data['features'];
            unset($data['features']);

            $plan = SubscriptionPlan::updateOrCreate(
                ['code' => $data['code']],
                array_merge($data, ['is_active' => true])
            );

            foreach ($features as $index => [$key, $label, $enabled]) {
                SubscriptionFeature::updateOrCreate(
                    [
                        'subscription_plan_id' => $plan->id,
                        'feature_key' => $key,
                    ],
                    [
                        'feature_label' => $label,
                        'is_enabled' => $enabled,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
