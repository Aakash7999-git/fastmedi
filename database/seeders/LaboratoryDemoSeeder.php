<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\BusinessType;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\BusinessProfile;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Laboratory\Models\LaboratoryEquipment;
use App\Modules\Laboratory\Models\LaboratoryInventoryItem;
use App\Modules\Laboratory\Models\LaboratoryProfile;
use App\Modules\Laboratory\Models\LaboratoryQualityControl;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Models\LaboratoryTestPackage;
use App\Modules\Laboratory\Models\LaboratoryTestParameter;
use App\Modules\Laboratory\Services\LaboratoryWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LaboratoryDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        if (Tenant::where('code', 'FM-LAB-0002')->exists()) {
            return;
        }

        $demoPassword = env('SEED_DEMO_PASSWORD', 'Demo@12345');
        $superAdmin = User::where('is_super_admin', true)->first();

        $owner = User::firstOrCreate(
            ['email' => 'apexlab@demo.fastmedi.local'],
            [
                'name' => 'Dr. Arjun Kulkarni',
                'mobile' => '9811000099',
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
            'code' => 'FM-LAB-0002',
            'name' => 'Apex Pathology Diagnostics',
            'business_type' => BusinessType::PATHOLOGY_LAB,
            'status' => TenantStatus::ACTIVE,
            'owner_user_id' => $owner->id,
            'approved_at' => now()->subDays(10),
            'approved_by' => $superAdmin?->id,
            'verified_at' => now()->subDays(10),
        ]);

        BusinessProfile::create([
            'tenant_id' => $tenant->id, 'legal_name' => $tenant->name, 'display_name' => $tenant->name,
            'owner_name' => $owner->name, 'email' => $owner->email, 'mobile' => $owner->mobile,
            'address_line_1' => '14 Diagnostic Avenue, Shivaji Nagar', 'city' => 'Pune', 'district' => 'Pune',
            'state' => 'Maharashtra', 'pin_code' => '411005', 'country' => 'India',
            'license_number' => 'LAB-MH-2026-8812',
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id, 'code' => 'HQ-01', 'name' => 'Central Diagnostic Lab',
            'is_main' => true, 'is_active' => true, 'city' => 'Pune', 'state' => 'Maharashtra', 'manager_name' => $owner->name,
        ]);

        $tenant->users()->attach($owner->id, ['branch_id' => $branch->id, 'is_owner' => true, 'is_primary' => true, 'status' => 'active', 'designation' => 'Lab Director', 'joined_at' => now()->toDateString()]);
        $ownerRole = Role::where('slug', 'business_owner')->whereNull('tenant_id')->first();
        if ($ownerRole) {
            DB::table('user_roles')->updateOrInsert(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role_id' => $ownerRole->id], ['created_at' => now(), 'updated_at' => now()]);
        }

        // Staff: Pathologist & Lab Technician
        foreach ([
            ['pathologist@demo.fastmedi.local', 'Dr. Meenal Rao', 'pathologist', 'Chief Pathologist'],
            ['labtech@demo.fastmedi.local', 'Kiran Patil', 'lab_technician', 'Senior Lab Technician'],
        ] as [$email, $name, $roleSlug, $desig]) {
            $u = User::firstOrCreate(['email' => $email], ['name' => $name, 'email_verified_at' => now(), 'password' => Hash::make($demoPassword), 'user_type' => 'staff', 'is_active' => true]);
            $tenant->users()->syncWithoutDetaching([$u->id => ['branch_id' => $branch->id, 'is_owner' => false, 'is_primary' => true, 'status' => 'active', 'designation' => $desig, 'joined_at' => now()->toDateString()]]);
            $r = Role::where('slug', $roleSlug)->whereNull('tenant_id')->first();
            if ($r) {
                DB::table('user_roles')->updateOrInsert(['tenant_id' => $tenant->id, 'user_id' => $u->id, 'role_id' => $r->id], ['created_at' => now(), 'updated_at' => now()]);
            }
        }

        $plan = SubscriptionPlan::where('code', 'professional')->first();
        if ($plan) {
            Subscription::create([
                'tenant_id' => $tenant->id, 'subscription_plan_id' => $plan->id,
                'billing_cycle' => BillingCycle::MONTHLY, 'status' => SubscriptionStatus::ACTIVE,
                'amount' => $plan->monthly_price, 'starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(25), 'is_current' => true,
            ]);
        }

        LaboratoryProfile::forTenant($tenant->id)->update([
            'license_number' => 'LAB-MH-2026-8812',
            'nabl_number' => 'MC-9910',
            'authorized_signatory_name' => 'Dr. Meenal Rao',
            'authorized_signatory_reg' => 'MMC-PATH-66321',
        ]);

        // Catalogue Tests + Parameters + Package
        $cbc = LaboratoryTest::create(['tenant_id' => $tenant->id, 'code' => 'CBC', 'name' => 'Complete Blood Count (CBC)', 'category' => 'Hematology', 'sample_type' => 'Blood (EDTA)', 'container_type' => 'Purple Top', 'turnaround_hours' => 6, 'price' => 450]);
        $hb = LaboratoryTestParameter::create(['tenant_id' => $tenant->id, 'test_id' => $cbc->id, 'name' => 'Hemoglobin', 'unit' => 'g/dL', 'ref_min' => 12.0, 'ref_max' => 17.0, 'ref_male_min' => 13.5, 'ref_male_max' => 17.5, 'ref_female_min' => 12.0, 'ref_female_max' => 15.5, 'critical_low' => 7.0, 'critical_high' => 20.0, 'sort_order' => 1]);
        LaboratoryTestParameter::create(['tenant_id' => $tenant->id, 'test_id' => $cbc->id, 'name' => 'WBC Count', 'unit' => 'cells/mcL', 'ref_min' => 4000, 'ref_max' => 11000, 'critical_low' => 2000, 'critical_high' => 30000, 'sort_order' => 2]);

        $hba1c = LaboratoryTest::create(['tenant_id' => $tenant->id, 'code' => 'HBA1C', 'name' => 'HbA1c (Glycated Hemoglobin)', 'category' => 'Biochemistry', 'sample_type' => 'Blood (EDTA)', 'container_type' => 'Purple Top', 'turnaround_hours' => 12, 'price' => 550]);
        LaboratoryTestParameter::create(['tenant_id' => $tenant->id, 'test_id' => $hba1c->id, 'name' => 'HbA1c', 'unit' => '%', 'ref_min' => 4.0, 'ref_max' => 5.6, 'critical_high' => 10.0, 'sort_order' => 1]);

        $pkg = LaboratoryTestPackage::create(['tenant_id' => $tenant->id, 'code' => 'BASICCHK', 'name' => 'Basic Wellness Checkup', 'price' => 850]);
        $pkg->tests()->sync([$cbc->id, $hba1c->id]);

        $patient = Patient::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'patient_code' => 'PAT-00001',
            'full_name' => 'Sneha Deshpande', 'gender' => 'Female', 'mobile' => '9822990011',
            'date_of_birth' => '1989-11-04', 'dpdp_consent' => true, 'dpdp_consent_at' => now(),
        ]);

        $workflow = app(LaboratoryWorkflowService::class);
        $order = $workflow->createOrder([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'patient_id' => $patient->id,
            'booking_source' => 'walk_in', 'priority' => 'normal', 'test_ids' => [$cbc->id, $hba1c->id],
            'paid_amount' => 1000, 'payment_method' => 'upi',
        ], $owner);

        $sample = $order->samples->first();
        $workflow->transitionSample($sample, 'collected', $owner, 'Collected at reception');
        $workflow->transitionSample($sample, 'received', $owner, 'Received in Hematology');

        $resultInput = [];
        foreach ($order->results as $res) {
            $resultInput[$res->id] = ['value' => match ($res->parameter_name) {
                'Hemoglobin' => '13.2',
                'WBC Count' => '7400',
                default => '5.4',
            }];
        }
        $order = $workflow->saveResults($order, $resultInput, $owner);
        $workflow->approveAndReleaseReport($order->report, $owner, 'All parameters within reference range.', true);

        $eq = LaboratoryEquipment::create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'equipment_code' => 'EQ-HEM01', 'name' => 'Automated 5-Part Hematology Analyzer', 'department' => 'Hematology', 'status' => 'operational']);
        LaboratoryQualityControl::create(['tenant_id' => $tenant->id, 'equipment_id' => $eq->id, 'test_id' => $cbc->id, 'control_lot' => 'QC-2026-A', 'expected_range' => '12.0–15.5', 'observed_value' => '13.6', 'status' => 'passed', 'recorded_by' => $owner->id]);
        LaboratoryInventoryItem::create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'code' => 'TUBE-EDTA', 'name' => 'EDTA Vacutainer Tubes (Pack of 100)', 'category' => 'Collection Tube', 'quantity' => 25, 'expiry_date' => now()->addMonths(18), 'unit_cost' => 420]);
    }
}
