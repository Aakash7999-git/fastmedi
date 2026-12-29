<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $allPermissions = Permission::pluck('id', 'name');

        $roleDefinitions = [
            'super_admin' => [
                'name' => 'Super Admin',
                'description' => 'Central platform administrator with unrestricted governance access.',
                'permissions' => $allPermissions->keys()->all(),
            ],
            'business_owner' => [
                'name' => 'Business Owner',
                'description' => 'Full administrative control over their own healthcare business tenant.',
                'permissions' => $allPermissions->keys()->reject(
                    fn ($name) => str_starts_with($name, 'platform_settings.') || $name === 'businesses.approve'
                )->values()->all(),
            ],
            'branch_manager' => [
                'name' => 'Branch Manager',
                'description' => 'Manages branch operations, staff schedules, and operational reports.',
                'permissions' => [
                    'dashboard.view', 'branches.view', 'branches.edit', 'users.view', 'users.create',
                    'users.edit', 'reports.view', 'reports.export', 'reports.print', 'patients.view',
                    'documents.view', 'notifications.view', 'settings.view',
                    'medical_store.view', 'clinic.view', 'hospital.view', 'pathology.view',
                    'pharmacy_medicines.view', 'pharmacy_medicines.create', 'pharmacy_medicines.edit',
                    'pharmacy_inventory.view', 'pharmacy_inventory.create', 'pharmacy_inventory.edit',
                    'pharmacy_purchases.view', 'pharmacy_purchases.create', 'pharmacy_purchases.approve',
                    'pharmacy_suppliers.view', 'pharmacy_suppliers.create', 'pharmacy_suppliers.edit',
                    'pharmacy_pos.view', 'pharmacy_pos.create', 'pharmacy_sales.view', 'pharmacy_sales.approve',
                    'pharmacy_customers.view', 'pharmacy_customers.create', 'pharmacy_customers.edit',
                    'pharmacy_returns.view', 'pharmacy_returns.create', 'pharmacy_transfers.view', 'pharmacy_transfers.create',
                    'pharmacy_reports.view', 'pharmacy_reports.export',
                    'clinic_doctors.view', 'clinic_patients.view', 'clinic_patients.create', 'clinic_patients.edit',
                    'clinic_appointments.view', 'clinic_appointments.create', 'clinic_appointments.edit',
                    'clinic_billing.view', 'clinic_billing.create', 'clinic_reports.view',
                    'hospital_departments.view', 'hospital_wards.view', 'hospital_admissions.view', 'hospital_admissions.create',
                ],
            ],
            'doctor' => [
                'name' => 'Doctor',
                'description' => 'Medical practitioner access for clinic and hospital consultations.',
                'permissions' => [
                    'dashboard.view', 'patients.view', 'patients.create', 'patients.edit', 'patients.print',
                    'clinic.view', 'clinic.create', 'clinic.edit', 'clinic.print',
                    'hospital.view', 'pathology.view', 'reports.view', 'notifications.view',
                    'clinic_doctors.view', 'clinic_patients.view', 'clinic_patients.create', 'clinic_patients.edit',
                    'clinic_appointments.view', 'clinic_appointments.edit',
                    'clinic_emr.view', 'clinic_emr.create', 'clinic_emr.edit',
                    'clinic_prescriptions.view', 'clinic_prescriptions.create', 'clinic_prescriptions.edit', 'clinic_prescriptions.approve', 'clinic_prescriptions.print',
                    'hospital_admissions.view', 'hospital_admissions.create', 'hospital_admissions.edit', 'hospital_wards.view',
                ],
            ],
            'pharmacist' => [
                'name' => 'Pharmacist',
                'description' => 'Medical store inventory, prescription dispensing, and pharmacy billing access.',
                'permissions' => [
                    'dashboard.view', 'medical_store.view', 'medical_store.create', 'medical_store.edit',
                    'medical_store.print', 'patients.view', 'reports.view', 'notifications.view',
                    'pharmacy_medicines.view', 'pharmacy_inventory.view', 'pharmacy_pos.view', 'pharmacy_pos.create',
                    'pharmacy_sales.view', 'pharmacy_sales.print', 'pharmacy_customers.view', 'pharmacy_customers.create',
                    'pharmacy_returns.view', 'pharmacy_returns.create',
                ],
            ],
            'cashier' => [
                'name' => 'Cashier',
                'description' => 'POS billing, customer management, and invoice printing access.',
                'permissions' => [
                    'dashboard.view', 'medical_store.view', 'notifications.view',
                    'pharmacy_pos.view', 'pharmacy_pos.create', 'pharmacy_sales.view', 'pharmacy_sales.print',
                    'pharmacy_customers.view', 'pharmacy_customers.create', 'pharmacy_customers.edit',
                ],
            ],
            'stock_manager' => [
                'name' => 'Stock Manager',
                'description' => 'Inventory, batches, expiry, purchases, suppliers, and stock transfers.',
                'permissions' => [
                    'dashboard.view', 'medical_store.view', 'notifications.view',
                    'pharmacy_medicines.view', 'pharmacy_medicines.create', 'pharmacy_medicines.edit',
                    'pharmacy_inventory.view', 'pharmacy_inventory.create', 'pharmacy_inventory.edit',
                    'pharmacy_purchases.view', 'pharmacy_purchases.create', 'pharmacy_purchases.edit',
                    'pharmacy_suppliers.view', 'pharmacy_suppliers.create', 'pharmacy_suppliers.edit',
                    'pharmacy_transfers.view', 'pharmacy_transfers.create', 'pharmacy_reports.view',
                ],
            ],
            'receptionist' => [
                'name' => 'Receptionist',
                'description' => 'Front-desk patient registration, scheduling, and queue coordination.',
                'permissions' => [
                    'dashboard.view', 'patients.view', 'patients.create', 'patients.edit',
                    'clinic.view', 'clinic.create', 'hospital.view', 'pathology.view',
                    'branches.view', 'notifications.view',
                    'clinic_doctors.view', 'clinic_patients.view', 'clinic_patients.create', 'clinic_patients.edit',
                    'clinic_appointments.view', 'clinic_appointments.create', 'clinic_appointments.edit',
                    'clinic_billing.view', 'clinic_billing.create', 'clinic_billing.print',
                ],
            ],
            'nurse' => [
                'name' => 'Nurse',
                'description' => 'Clinical support and hospital ward coordination access.',
                'permissions' => [
                    'dashboard.view', 'patients.view', 'patients.edit', 'hospital.view',
                    'clinic.view', 'notifications.view',
                    'clinic_patients.view', 'clinic_emr.view', 'clinic_emr.create',
                    'hospital_wards.view', 'hospital_admissions.view', 'hospital_nursing.view', 'hospital_nursing.create',
                ],
            ],
            'lab_technician' => [
                'name' => 'Lab Technician',
                'description' => 'Diagnostic sample processing and pathology report preparation.',
                'permissions' => [
                    'dashboard.view', 'pathology.view', 'pathology.create', 'pathology.edit',
                    'pathology.print', 'patients.view', 'notifications.view',
                    'lab_catalogue.view', 'lab_orders.view', 'lab_samples.view', 'lab_samples.create', 'lab_samples.edit',
                    'lab_results.view', 'lab_results.create', 'lab_results.edit', 'lab_inventory.view',
                ],
            ],
            'pathologist' => [
                'name' => 'Pathologist',
                'description' => 'Authorized medical reviewer who approves and releases diagnostic reports.',
                'permissions' => [
                    'dashboard.view', 'pathology.view', 'pathology.approve', 'pathology.print', 'notifications.view',
                    'lab_catalogue.view', 'lab_orders.view', 'lab_samples.view', 'lab_results.view', 'lab_results.edit',
                    'lab_reports.view', 'lab_reports.approve', 'lab_reports.print', 'clinic_patients.view',
                ],
            ],
            'phlebotomist' => [
                'name' => 'Sample Collection Staff',
                'description' => 'Home and lab sample collection staff with barcode tracking.',
                'permissions' => [
                    'dashboard.view', 'pathology.view', 'notifications.view',
                    'lab_orders.view', 'lab_samples.view', 'lab_samples.create', 'lab_samples.edit',
                    'lab_home_collection.view', 'lab_home_collection.edit',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Accounting, double-entry journals, invoices, tax reports, and financial exports.',
                'permissions' => [
                    'dashboard.view', 'payments.view', 'payments.export', 'payments.print',
                    'reports.view', 'reports.export', 'reports.print',
                    'notifications.view', 'medical_store.view', 'clinic.view', 'hospital.view', 'pathology.view',
                    'pharmacy_sales.view', 'pharmacy_purchases.view', 'pharmacy_suppliers.view',
                    'pharmacy_customers.view', 'pharmacy_finance.view', 'pharmacy_finance.create',
                    'pharmacy_reports.view', 'pharmacy_reports.export',
                    'clinic_billing.view', 'clinic_reports.view',
                    'finance_dashboard.view', 'finance_expenses.view', 'finance_expenses.create',
                    'finance_accounting.view', 'finance_accounting.create', 'finance_accounting.edit',
                    'finance_banking.view', 'finance_banking.create', 'finance_banking.edit',
                    'finance_tax.view', 'finance_tax.create', 'finance_tax.export',
                    'finance_analytics.view', 'finance_reports.view', 'finance_reports.export', 'finance_reports.print',
                ],
            ],
            'finance_manager' => [
                'name' => 'Finance Manager',
                'description' => 'Approves expenses, posts/reverses journal entries, reconciles banks, and manages automation.',
                'permissions' => [
                    'dashboard.view', 'branches.view', 'payments.view', 'payments.export', 'payments.print',
                    'reports.view', 'reports.export', 'reports.print', 'notifications.view',
                    'finance_dashboard.view', 'finance_expenses.view', 'finance_expenses.create', 'finance_expenses.edit', 'finance_expenses.approve',
                    'finance_accounting.view', 'finance_accounting.create', 'finance_accounting.edit', 'finance_accounting.approve', 'finance_accounting.manage_settings',
                    'finance_banking.view', 'finance_banking.create', 'finance_banking.edit', 'finance_banking.approve',
                    'finance_tax.view', 'finance_tax.create', 'finance_tax.edit', 'finance_tax.export', 'finance_tax.manage_settings',
                    'finance_analytics.view', 'finance_analytics.export',
                    'finance_automation.view', 'finance_automation.create', 'finance_automation.edit', 'finance_automation.manage_settings',
                    'finance_reports.view', 'finance_reports.export', 'finance_reports.print',
                ],
            ],
            'auditor' => [
                'name' => 'Auditor',
                'description' => 'Read-only access to ledgers, financial statements, tax summaries, and audit trails.',
                'permissions' => [
                    'dashboard.view', 'reports.view', 'reports.export', 'reports.print', 'audit_logs.view',
                    'finance_dashboard.view', 'finance_expenses.view', 'finance_accounting.view',
                    'finance_banking.view', 'finance_tax.view', 'finance_analytics.view',
                    'finance_automation.view', 'finance_reports.view', 'finance_reports.export', 'finance_reports.print',
                ],
            ],
            'patient' => [
                'name' => 'Patient',
                'description' => 'Patient portal self-service access.',
                'permissions' => ['patients.view', 'notifications.view'],
            ],
        ];

        foreach ($roleDefinitions as $slug => $def) {
            $role = Role::updateOrCreate(
                ['tenant_id' => null, 'slug' => $slug],
                [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'scope' => 'global',
                    'is_system' => true,
                    'is_active' => true,
                ]
            );

            $permIds = collect($def['permissions'])
                ->map(fn ($name) => $allPermissions->get($name))
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($permIds);
        }
    }
}
