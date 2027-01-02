<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\BusinessType;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\BusinessProfile;
use App\Models\PatientProfile;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('SEED_ADMIN_EMAIL') ?: 'admin@fastmedi.local';
        $adminPassword = env('SEED_ADMIN_PASSWORD') ?: 'Admin@12345';

        $superAdmin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Platform Super Admin',
                'mobile' => '9000000001',
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
                'password' => Hash::make($adminPassword),
                'user_type' => 'super_admin',
                'is_super_admin' => true,
                'is_active' => true,
                'dpdp_consent_at' => now(),
                'dpdp_consent_version' => '2026.1',
            ]
        );

        $superAdminRole = Role::where('slug', 'super_admin')->whereNull('tenant_id')->first();
        if ($superAdminRole) {
            DB::table('user_roles')->updateOrInsert(
                ['tenant_id' => null, 'user_id' => $superAdmin->id, 'role_id' => $superAdminRole->id],
                ['assigned_by' => $superAdmin->id, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // Seed 4 demo healthcare businesses (only in non-production environments).
        if (app()->environment('production')) {
            return;
        }

        $demoBusinesses = [
            [
                'code' => 'FM-MED-0001',
                'name' => 'Aarogya Care Pharmacy',
                'type' => BusinessType::MEDICAL_STORE,
                'status' => TenantStatus::ACTIVE,
                'owner_name' => 'Amit Verma',
                'email' => 'pharmacy@demo.fastmedi.local',
                'mobile' => '9811000001',
                'city' => 'Pune',
                'district' => 'Pune',
                'state' => 'Maharashtra',
                'pin_code' => '411001',
                'plan_code' => 'professional',
                'staff_role' => 'pharmacist',
                'staff_email' => 'pharmacist@demo.fastmedi.local',
                'staff_name' => 'Neha Kulkarni',
                'license_details' => ['drug_license_number' => 'DL-MH-2026-44102', 'pharmacist_reg_number' => 'PCI-77412'],
                'sub_status' => SubscriptionStatus::ACTIVE,
            ],
            [
                'code' => 'FM-CLN-0001',
                'name' => 'LifeLine Family Clinic',
                'type' => BusinessType::CLINIC,
                'status' => TenantStatus::ACTIVE,
                'owner_name' => 'Dr. Priya Nair',
                'email' => 'clinic@demo.fastmedi.local',
                'mobile' => '9811000002',
                'city' => 'Bengaluru',
                'district' => 'Bengaluru Urban',
                'state' => 'Karnataka',
                'pin_code' => '560001',
                'plan_code' => 'basic',
                'staff_role' => 'receptionist',
                'staff_email' => 'reception@demo.fastmedi.local',
                'staff_name' => 'Kavya Rao',
                'license_details' => ['clinical_establishment_reg' => 'CEA-KA-2026-1091', 'doctor_reg_number' => 'KMC-55210'],
                'sub_status' => SubscriptionStatus::ACTIVE,
            ],
            [
                'code' => 'FM-HSP-0001',
                'name' => 'MedVista Multispeciality Hospital',
                'type' => BusinessType::HOSPITAL,
                'status' => TenantStatus::ACTIVE,
                'owner_name' => 'Dr. Vikram Mehta',
                'email' => 'hospital@demo.fastmedi.local',
                'mobile' => '9811000003',
                'city' => 'Jaipur',
                'district' => 'Jaipur',
                'state' => 'Rajasthan',
                'pin_code' => '302001',
                'plan_code' => 'enterprise',
                'staff_role' => 'doctor',
                'staff_email' => 'doctor@demo.fastmedi.local',
                'staff_name' => 'Dr. Rohan Gupta',
                'license_details' => ['hospital_license_number' => 'HOSP-CEA-RJ-908', 'bmw_authorization' => 'RSPCB-BMW-2026-77', 'bed_capacity' => '120'],
                'sub_status' => SubscriptionStatus::ACTIVE,
            ],
            [
                'code' => 'FM-LAB-0001',
                'name' => 'Precision Diagnostics Lab',
                'type' => BusinessType::PATHOLOGY_LAB,
                'status' => TenantStatus::PENDING_APPROVAL,
                'owner_name' => 'Dr. Sunita Joshi',
                'email' => 'lab@demo.fastmedi.local',
                'mobile' => '9811000004',
                'city' => 'Ahmedabad',
                'district' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pin_code' => '380009',
                'plan_code' => 'starter',
                'staff_role' => 'lab_technician',
                'staff_email' => 'tech@demo.fastmedi.local',
                'staff_name' => 'Manish Patel',
                'license_details' => ['lab_license_number' => 'LAB-CEA-GJ-331', 'pathologist_reg_number' => 'GMC-PATH-4419'],
                'sub_status' => SubscriptionStatus::TRIALING,
            ],
        ];

        $demoPassword = env('SEED_DEMO_PASSWORD', 'Demo@12345');
        $ownerRole = Role::where('slug', 'business_owner')->whereNull('tenant_id')->first();

        foreach ($demoBusinesses as $biz) {
            if (Tenant::where('code', $biz['code'])->exists()) {
                continue;
            }

            $owner = User::firstOrCreate(
                ['email' => $biz['email']],
                [
                    'name' => $biz['owner_name'],
                    'mobile' => $biz['mobile'],
                    'email_verified_at' => now(),
                    'mobile_verified_at' => now(),
                    'password' => Hash::make($demoPassword),
                    'user_type' => 'owner',
                    'is_active' => true,
                    'dpdp_consent_at' => now(),
                    'dpdp_consent_version' => '2026.1',
                ]
            );

            $tenant = Tenant::create([
                'code' => $biz['code'],
                'name' => $biz['name'],
                'business_type' => $biz['type'],
                'status' => $biz['status'],
                'owner_user_id' => $owner->id,
                'approved_at' => $biz['status'] === TenantStatus::ACTIVE ? now()->subDays(15) : null,
                'approved_by' => $biz['status'] === TenantStatus::ACTIVE ? $superAdmin->id : null,
                'verified_at' => now()->subDays(15),
            ]);

            BusinessProfile::create([
                'tenant_id' => $tenant->id,
                'legal_name' => $biz['name'],
                'display_name' => $biz['name'],
                'owner_name' => $biz['owner_name'],
                'email' => $biz['email'],
                'mobile' => $biz['mobile'],
                'address_line_1' => 'Healthcare Complex, MG Road',
                'city' => $biz['city'],
                'district' => $biz['district'],
                'state' => $biz['state'],
                'pin_code' => $biz['pin_code'],
                'country' => 'India',
                'license_number' => collect($biz['license_details'])->first(),
                'license_details' => $biz['license_details'],
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'code' => 'HQ-01',
                'name' => 'Main Branch',
                'is_main' => true,
                'is_active' => true,
                'phone' => $biz['mobile'],
                'email' => $biz['email'],
                'address_line_1' => 'Healthcare Complex, MG Road',
                'city' => $biz['city'],
                'district' => $biz['district'],
                'state' => $biz['state'],
                'pin_code' => $biz['pin_code'],
                'manager_name' => $biz['owner_name'],
            ]);

            $tenant->users()->attach($owner->id, [
                'branch_id' => $branch->id,
                'is_owner' => true,
                'is_primary' => true,
                'status' => 'active',
                'employee_code' => 'OWN-001',
                'designation' => 'Business Owner',
                'joined_at' => now()->toDateString(),
            ]);

            if ($ownerRole) {
                DB::table('user_roles')->updateOrInsert(
                    ['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role_id' => $ownerRole->id],
                    ['assigned_by' => $superAdmin->id, 'created_at' => now(), 'updated_at' => now()]
                );
            }

            // Staff member
            $staff = User::firstOrCreate(
                ['email' => $biz['staff_email']],
                [
                    'name' => $biz['staff_name'],
                    'email_verified_at' => now(),
                    'password' => Hash::make($demoPassword),
                    'user_type' => 'staff',
                    'is_active' => true,
                ]
            );
            $tenant->users()->attach($staff->id, [
                'branch_id' => $branch->id,
                'is_owner' => false,
                'is_primary' => true,
                'status' => 'active',
                'employee_code' => 'EMP-0001',
                'designation' => ucwords(str_replace('_', ' ', $biz['staff_role'])),
                'joined_at' => now()->toDateString(),
            ]);
            $staffRole = Role::where('slug', $biz['staff_role'])->whereNull('tenant_id')->first();
            if ($staffRole) {
                DB::table('user_roles')->updateOrInsert(
                    ['tenant_id' => $tenant->id, 'user_id' => $staff->id, 'role_id' => $staffRole->id],
                    ['assigned_by' => $owner->id, 'created_at' => now(), 'updated_at' => now()]
                );
            }

            // Default settings
            TenantSetting::create(['tenant_id' => $tenant->id, 'group' => 'general', 'key' => 'currency', 'value' => 'INR', 'type' => 'string']);
            TenantSetting::create(['tenant_id' => $tenant->id, 'group' => 'general', 'key' => 'timezone', 'value' => 'Asia/Kolkata', 'type' => 'string']);

            // Minimal patient profile foundation record
            PatientProfile::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'uhid' => $tenant->business_type->codePrefix().'-PAT-0001',
                'full_name' => 'Demo Patient — '.$tenant->business_type->shortLabel(),
                'mobile' => '9999900001',
                'dpdp_consent_given' => true,
                'dpdp_consent_at' => now(),
            ]);

            $plan = SubscriptionPlan::where('code', $biz['plan_code'])->first();
            if ($plan) {
                $sub = Subscription::create([
                    'tenant_id' => $tenant->id,
                    'subscription_plan_id' => $plan->id,
                    'billing_cycle' => BillingCycle::MONTHLY,
                    'status' => $biz['sub_status'],
                    'amount' => $biz['sub_status'] === SubscriptionStatus::ACTIVE ? $plan->monthly_price : 0,
                    'currency' => 'INR',
                    'starts_at' => now()->subDays(10),
                    'trial_ends_at' => $biz['sub_status'] === SubscriptionStatus::TRIALING ? now()->addDays(4) : null,
                    'ends_at' => now()->addDays(20),
                    'is_current' => true,
                    'created_by' => $superAdmin->id,
                ]);

                if ($biz['sub_status'] === SubscriptionStatus::ACTIVE) {
                    $subtotal = (float) $plan->monthly_price;
                    $tax = round($subtotal * 0.18, 2);
                    SubscriptionPayment::create([
                        'tenant_id' => $tenant->id,
                        'subscription_id' => $sub->id,
                        'subscription_plan_id' => $plan->id,
                        'billing_cycle' => BillingCycle::MONTHLY,
                        'subtotal' => $subtotal,
                        'tax_rate' => 18,
                        'tax_amount' => $tax,
                        'total_amount' => $subtotal + $tax,
                        'currency' => 'INR',
                        'gateway' => 'manual',
                        'payment_method' => 'upi',
                        'reference_number' => 'UPI-DEMO-'.rand(100000, 999999),
                        'status' => PaymentStatus::PAID,
                        'submitted_by' => $owner->id,
                        'approved_by' => $superAdmin->id,
                        'paid_at' => now()->subDays(10),
                        'approved_at' => now()->subDays(10),
                    ]);
                }
            }
        }
    }
}
