<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Expense;
use App\Models\Pharmacy\ExpenseCategory;
use App\Models\Pharmacy\Manufacturer;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\MedicineCategory;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\Supplier;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pharmacy\PosBillingService;
use App\Services\Pharmacy\PurchaseService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PharmacyDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $tenant = Tenant::where('code', 'FM-MED-0001')->first();
        if (! $tenant) {
            return;
        }

        $branch = Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();
        $owner = User::find($tenant->owner_user_id);
        if (! $branch || ! $owner) {
            return;
        }

        // Seed Pharmacy Settings
        $settings = PharmacySetting::forTenant($tenant->id);
        $settings->update([
            'drug_license_number' => 'DL-MH-2026-44102',
            'pharmacist_name' => 'Neha Kulkarni',
            'pharmacist_reg_number' => 'PCI-77412',
        ]);

        // Add Cashier & Stock Manager demo accounts
        $demoPassword = env('SEED_DEMO_PASSWORD', 'Demo@12345');
        foreach ([
            ['cashier@demo.fastmedi.local', 'Ritu Deshmukh', 'cashier', 'Cashier'],
            ['stock@demo.fastmedi.local', 'Sandeep Joshi', 'stock_manager', 'Stock Manager'],
        ] as [$email, $name, $roleSlug, $designation]) {
            $u = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'email_verified_at' => now(), 'password' => Hash::make($demoPassword), 'user_type' => 'staff', 'is_active' => true]
            );
            $tenant->users()->syncWithoutDetaching([
                $u->id => ['branch_id' => $branch->id, 'is_owner' => false, 'is_primary' => true, 'status' => 'active', 'designation' => $designation, 'joined_at' => now()->toDateString()],
            ]);
            $role = Role::where('slug', $roleSlug)->whereNull('tenant_id')->first();
            if ($role) {
                DB::table('user_roles')->updateOrInsert(
                    ['tenant_id' => $tenant->id, 'user_id' => $u->id, 'role_id' => $role->id],
                    ['assigned_by' => $owner->id, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        if (Medicine::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
            return;
        }

        $categories = collect(['Analgesics', 'Antibiotics', 'Cardiac Care', 'Vitamins & Supplements', 'Antacids'])
            ->mapWithKeys(fn ($name) => [$name => MedicineCategory::create([
                'tenant_id' => $tenant->id, 'name' => $name, 'slug' => Str::slug($name),
            ])]);

        $mfgs = collect(['Cipla', 'Sun Pharma', 'Dr. Reddy\'s', 'Abbott India'])
            ->mapWithKeys(fn ($name) => [$name => Manufacturer::create([
                'tenant_id' => $tenant->id, 'name' => $name,
            ])]);

        $supplier = Supplier::create([
            'tenant_id' => $tenant->id,
            'name' => 'MedLink Distributors',
            'company_name' => 'MedLink Pharma Pvt. Ltd.',
            'contact_person' => 'Anil Pawar',
            'mobile' => '9822001122',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'gstin' => '27AABCM1234F1Z5',
            'drug_license_number' => 'DL-MH-WH-9910',
        ]);

        $medDefs = [
            ['Paracetamol 650', 'Paracetamol', 'Dolo-650', 'Analgesics', 'Sun Pharma', 'Tablet', '650mg', 'Strip', '3004', 12, 34, 20, 30, 'OTC', '8901001001'],
            ['Amoxicillin + Clavulanate', 'Amoxycillin Clavulanate', 'Augmentin', 'Antibiotics', 'Cipla', 'Tablet', '625mg', 'Strip', '3004', 12, 223, 155, 205, 'H', '8901001002'],
            ['Azithromycin 500', 'Azithromycin', 'Azithral', 'Antibiotics', 'Abbott India', 'Tablet', '500mg', 'Strip', '3004', 12, 132, 85, 118, 'H', '8901001003'],
            ['Pantoprazole 40', 'Pantoprazole', 'Pan-40', 'Antacids', 'Dr. Reddy\'s', 'Tablet', '40mg', 'Strip', '3004', 12, 155, 92, 138, 'Rx', '8901001004'],
            ['Vitamin D3 Cholecalciferol', 'Cholecalciferol', 'Uprise-D3', 'Vitamins & Supplements', 'Sun Pharma', 'Capsule', '60K IU', 'Strip', '2106', 18, 135, 80, 120, 'OTC', '8901001005'],
            ['Atorvastatin 10', 'Atorvastatin', 'Atorva', 'Cardiac Care', 'Sun Pharma', 'Tablet', '10mg', 'Strip', '3004', 5, 96, 58, 86, 'H', '8901001006'],
        ];

        $meds = [];
        foreach ($medDefs as [$name, $gen, $brand, $cat, $mfg, $form, $str, $unit, $hsn, $gst, $mrp, $cost, $sell, $rx, $bc]) {
            $meds[$name] = Medicine::create([
                'tenant_id' => $tenant->id,
                'category_id' => $categories[$cat]->id,
                'manufacturer_id' => $mfgs[$mfg]->id,
                'name' => $name,
                'generic_name' => $gen,
                'brand_name' => $brand,
                'dosage_form' => $form,
                'strength' => $str,
                'unit_type' => $unit,
                'hsn_code' => $hsn,
                'gst_rate' => $gst,
                'mrp' => $mrp,
                'purchase_price' => $cost,
                'selling_price' => $sell,
                'barcode' => $bc,
                'prescription_category' => $rx,
                'is_restricted' => in_array($rx, ['H', 'H1', 'X'], true),
                'low_stock_threshold' => 15,
            ]);
        }

        // Confirmed Purchase (creates fresh active batches)
        $purchaseService = app(PurchaseService::class);
        $purchaseItems = [];
        foreach ($meds as $name => $med) {
            $purchaseItems[] = [
                'medicine_id' => $med->id,
                'batch_number' => 'B'.strtoupper(substr(md5($name), 0, 5)).'26',
                'expiry_date' => now()->addMonths(10)->toDateString(),
                'quantity' => $name === 'Atorvastatin 10' ? 8 : 60, // Low stock demo item
                'purchase_price' => $med->purchase_price,
                'mrp' => $med->mrp,
                'selling_price' => $med->selling_price,
                'gst_rate' => $med->gst_rate,
            ];
        }

        $purchaseService->createPurchase([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'supplier_invoice_number' => 'MLD-2026-001',
            'invoice_date' => now()->subDays(5)->toDateString(),
            'initial_paid_amount' => 15000,
            'payment_method' => 'bank_transfer',
        ], $purchaseItems, $owner, true);

        // Add one Near-Expiry batch (45 days left) and one Expired batch (blocked from POS!)
        MedicineBatch::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'medicine_id' => $meds['Paracetamol 650']->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'DOLO-NEAR',
            'expiry_date' => now()->addDays(45)->toDateString(),
            'purchase_quantity' => 12,
            'available_quantity' => 12,
            'purchase_price' => 20,
            'mrp' => 34,
            'selling_price' => 30,
            'gst_rate' => 12,
            'status' => 'active',
        ]);

        MedicineBatch::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'medicine_id' => $meds['Vitamin D3 Cholecalciferol']->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'VIT-EXP01',
            'expiry_date' => now()->subDays(20)->toDateString(),
            'purchase_quantity' => 5,
            'available_quantity' => 5,
            'purchase_price' => 80,
            'mrp' => 135,
            'selling_price' => 120,
            'gst_rate' => 18,
            'status' => 'expired',
        ]);

        $customer = Customer::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Rahul Kulkarni',
            'mobile' => '9890123456',
            'credit_limit' => 5000,
            'dpdp_consent' => true,
            'dpdp_consent_at' => now(),
        ]);

        $pos = app(PosBillingService::class);
        $pos->createSale([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'payment_method' => 'upi',
            'items' => [
                ['medicine_id' => $meds['Paracetamol 650']->id, 'quantity' => 3],
                ['medicine_id' => $meds['Pantoprazole 40']->id, 'quantity' => 2],
            ],
        ], $owner);

        $expCat = ExpenseCategory::create(['tenant_id' => $tenant->id, 'name' => 'Utilities']);
        Expense::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'expense_category_id' => $expCat->id,
            'title' => 'Store Electricity Bill',
            'expense_date' => now()->toDateString(),
            'amount' => 1850,
            'payment_method' => 'upi',
            'recorded_by' => $owner->id,
        ]);
    }
}
