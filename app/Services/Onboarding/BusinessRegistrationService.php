<?php

namespace App\Services\Onboarding;

use App\Enums\BillingCycle;
use App\Enums\BusinessType;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\BusinessProfile;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\RBAC\PermissionService;
use App\Services\Storage\TenantFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BusinessRegistrationService
{
    public function __construct(
        protected AuditLogService $auditLog,
        protected PermissionService $permissions,
        protected TenantFileService $fileService,
    ) {}

    /**
     * Atomically creates owner user, unique tenant, business profile, default branch,
     * RBAC owner role assignment, default settings, and trial subscription.
     *
     * @return array{user: User, tenant: Tenant, branch: Branch, subscription: ?Subscription}
     */
    public function register(array $data, ?UploadedFile $logo = null): array
    {
        return DB::transaction(function () use ($data, $logo) {
            $businessType = $data['business_type'] instanceof BusinessType
                ? $data['business_type']
                : BusinessType::from($data['business_type']);

            $user = User::create([
                'name' => $data['owner_name'],
                'email' => strtolower(trim($data['email'])),
                'mobile' => trim($data['mobile']),
                'password' => Hash::make($data['password']),
                'user_type' => 'owner',
                'is_super_admin' => false,
                'is_active' => true,
                'dpdp_consent_at' => now(),
                'dpdp_consent_version' => (string) PlatformSetting::getValue('dpdp_policy_version', config('fastmedi.dpdp_policy_version', '2026.1')),
            ]);

            $tenantCode = $this->generateUniqueTenantCode($businessType);

            $tenant = Tenant::create([
                'code' => $tenantCode,
                'name' => trim($data['business_name']),
                'business_type' => $businessType,
                'status' => TenantStatus::PENDING_VERIFICATION,
                'owner_user_id' => $user->id,
                'primary_color' => '#0d9488',
                'secondary_color' => '#0284c7',
            ]);

            if ($logo) {
                $logoPath = $this->fileService->storeLogo($logo, $tenant);
                $tenant->update(['logo_path' => $logoPath]);
            }

            $licenseDetails = $data['license_details'] ?? [];
            $primaryLicense = collect($licenseDetails)->filter()->first();

            BusinessProfile::create([
                'tenant_id' => $tenant->id,
                'legal_name' => $data['business_name'],
                'display_name' => $data['business_name'],
                'owner_name' => $data['owner_name'],
                'email' => strtolower(trim($data['email'])),
                'mobile' => trim($data['mobile']),
                'address_line_1' => $data['address_line_1'],
                'address_line_2' => $data['address_line_2'] ?? null,
                'state' => $data['state'],
                'district' => $data['district'],
                'city' => $data['city'],
                'pin_code' => trim($data['pin_code']),
                'country' => 'India',
                'gstin' => ! empty($data['gstin']) ? strtoupper(trim($data['gstin'])) : null,
                'registration_number' => $data['registration_number'] ?? null,
                'license_number' => is_string($primaryLicense) ? $primaryLicense : ($data['license_number'] ?? null),
                'license_details' => $licenseDetails,
                'working_hours' => $this->defaultWorkingHours(),
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'code' => 'HQ-01',
                'name' => 'Main Branch',
                'is_main' => true,
                'is_active' => true,
                'phone' => trim($data['mobile']),
                'email' => strtolower(trim($data['email'])),
                'address_line_1' => $data['address_line_1'],
                'address_line_2' => $data['address_line_2'] ?? null,
                'city' => $data['city'],
                'district' => $data['district'],
                'state' => $data['state'],
                'pin_code' => trim($data['pin_code']),
                'manager_name' => $data['owner_name'],
                'working_hours' => $this->defaultWorkingHours(),
            ]);

            $tenant->users()->attach($user->id, [
                'branch_id' => $branch->id,
                'is_owner' => true,
                'is_primary' => true,
                'status' => 'active',
                'employee_code' => 'OWN-001',
                'designation' => 'Business Owner',
                'joined_at' => now()->toDateString(),
            ]);

            $ownerRole = Role::where('slug', 'business_owner')->whereNull('tenant_id')->first();
            if ($ownerRole) {
                $this->permissions->assignRole($user, $ownerRole, $tenant->id, $user->id);
            }

            $this->seedDefaultSettings($tenant);

            $subscription = $this->createInitialTrialSubscription($tenant, $user, $data['plan_id'] ?? null);

            $this->auditLog->log(
                event: 'business.registered',
                module: 'businesses',
                description: "Registered new {$businessType->shortLabel()}: {$tenant->name} ({$tenant->code})",
                auditable: $tenant,
                newValues: [
                    'code' => $tenant->code,
                    'business_type' => $businessType->value,
                    'status' => $tenant->status->value,
                ],
                tenantId: $tenant->id
            );

            return [
                'user' => $user,
                'tenant' => $tenant,
                'branch' => $branch,
                'subscription' => $subscription,
            ];
        });
    }

    protected function generateUniqueTenantCode(BusinessType $type): string
    {
        $prefix = 'FM-'.$type->codePrefix();
        $count = Tenant::withTrashed()->where('business_type', $type->value)->count() + 1;

        do {
            $code = sprintf('%s-%04d', $prefix, $count);
            $count++;
        } while (Tenant::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    protected function seedDefaultSettings(Tenant $tenant): void
    {
        $defaults = [
            ['group' => 'general', 'key' => 'currency', 'value' => config('fastmedi.default_currency', 'INR'), 'type' => 'string'],
            ['group' => 'general', 'key' => 'timezone', 'value' => config('fastmedi.default_timezone', 'Asia/Kolkata'), 'type' => 'string'],
            ['group' => 'general', 'key' => 'date_format', 'value' => 'd-m-Y', 'type' => 'string'],
            ['group' => 'general', 'key' => 'time_format', 'value' => 'h:i A', 'type' => 'string'],
            ['group' => 'invoice', 'key' => 'prefix', 'value' => 'INV-', 'type' => 'string'],
            ['group' => 'invoice', 'key' => 'next_number', 'value' => '1001', 'type' => 'integer'],
            ['group' => 'invoice', 'key' => 'footer_note', 'value' => 'Thank you for choosing our healthcare services.', 'type' => 'string'],
            ['group' => 'tax', 'key' => 'tax_enabled', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'tax', 'key' => 'default_gst_rate', 'value' => '18', 'type' => 'float'],
            ['group' => 'tax', 'key' => 'tax_inclusive', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'notifications', 'key' => 'email_alerts', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'notifications', 'key' => 'sms_alerts', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'notifications', 'key' => 'renewal_alerts', 'value' => '1', 'type' => 'boolean'],
        ];

        foreach ($defaults as $setting) {
            TenantSetting::create(array_merge(['tenant_id' => $tenant->id], $setting));
        }
    }

    protected function createInitialTrialSubscription(Tenant $tenant, User $user, ?int $planId = null): ?Subscription
    {
        $plan = $planId
            ? SubscriptionPlan::where('id', $planId)->where('is_active', true)->first()
            : SubscriptionPlan::where('code', 'starter')->where('is_active', true)->first();

        if (! $plan) {
            $plan = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->first();
        }

        if (! $plan) {
            return null;
        }

        $trialDays = $plan->trial_days > 0
            ? $plan->trial_days
            : (int) PlatformSetting::getValue('default_trial_days', config('fastmedi.default_trial_days', 14));

        return Subscription::create([
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $plan->id,
            'billing_cycle' => BillingCycle::MONTHLY,
            'status' => SubscriptionStatus::TRIALING,
            'amount' => 0,
            'currency' => $plan->currency ?? 'INR',
            'starts_at' => now(),
            'trial_ends_at' => now()->addDays($trialDays),
            'ends_at' => now()->addDays($trialDays),
            'is_current' => true,
            'notes' => "Automatic {$trialDays}-day free trial upon business registration.",
            'created_by' => $user->id,
        ]);
    }

    protected function defaultWorkingHours(): array
    {
        return [
            'monday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'tuesday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'wednesday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'thursday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'friday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'saturday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'sunday' => ['open' => '10:00', 'close' => '14:00', 'closed' => true],
        ];
    }
}
