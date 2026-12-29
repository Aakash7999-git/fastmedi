<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Finance\Models\AutomationRule;
use App\Modules\Finance\Models\BankAccount;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\TaxConfiguration;
use App\Modules\Finance\Services\AccountingEngineService;
use App\Modules\Finance\Services\AutomationService;
use App\Modules\Finance\Services\FinanceOperationsService;
use Illuminate\Database\Seeder;

class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $accounting = app(AccountingEngineService::class);
        $ops = app(FinanceOperationsService::class);
        $automation = app(AutomationService::class);

        $tenants = Tenant::whereIn('code', ['FM-MED-0001', 'FM-CLN-0001', 'FM-HSP-0001', 'FM-LAB-0002'])->get();

        foreach ($tenants as $tenant) {
            $owner = User::find($tenant->owner_user_id);
            $branch = Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();
            if (! $owner) {
                continue;
            }

            $accounting->seedDefaultAccounts($tenant->id);
            $ops->syncModuleTransactionsToLedger($tenant->id, $owner);

            // Seed default bank account
            if (! BankAccount::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
                $bankGl = $accounting->accountByCode($tenant->id, '1020');
                $bank = BankAccount::create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch?->id,
                    'account_id' => $bankGl?->id,
                    'bank_name' => 'HDFC Bank',
                    'account_holder' => $tenant->name,
                    'account_number_last4' => '4821',
                    'ifsc_code' => 'HDFC0001234',
                    'opening_balance' => 50000.00,
                ]);

                BankTransaction::create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch?->id,
                    'bank_account_id' => $bank->id,
                    'transaction_date' => now()->subDays(2)->toDateString(),
                    'type' => 'deposit',
                    'amount' => 12500.00,
                    'payment_method' => 'upi',
                    'reference_number' => 'UTR-DEMO-'.str_replace('-', '', $tenant->code),
                    'description' => 'Merchant UPI settlement',
                    'is_reconciled' => true,
                    'reconciled_by' => $owner->id,
                    'reconciled_at' => now()->subDay(),
                    'recorded_by' => $owner->id,
                ]);
            }

            // Seed default GST rules
            if (! TaxConfiguration::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
                TaxConfiguration::create([
                    'tenant_id' => $tenant->id, 'name' => 'Essential Medicines 5%', 'hsn_sac_code' => '3004',
                    'module' => 'pharmacy', 'gst_rate' => 5, 'cgst_rate' => 2.5, 'sgst_rate' => 2.5, 'igst_rate' => 5,
                ]);
                TaxConfiguration::create([
                    'tenant_id' => $tenant->id, 'name' => 'Standard Medicines 12%', 'hsn_sac_code' => '3004',
                    'module' => 'pharmacy', 'gst_rate' => 12, 'cgst_rate' => 6, 'sgst_rate' => 6, 'igst_rate' => 12,
                ]);
                TaxConfiguration::create([
                    'tenant_id' => $tenant->id, 'name' => 'Healthcare Consultation (Exempt)', 'hsn_sac_code' => '999312',
                    'module' => 'clinic', 'gst_rate' => 0, 'cgst_rate' => 0, 'sgst_rate' => 0, 'igst_rate' => 0, 'is_exempt' => true,
                ]);
            }

            // Seed one approved+paid workflow expense
            if (! \App\Modules\Finance\Models\FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
                $utilAcc = $accounting->accountByCode($tenant->id, '5300');
                $exp = $ops->createExpense([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch?->id,
                    'expense_account_id' => $utilAcc?->id,
                    'department' => 'Administration',
                    'title' => 'Monthly Electricity & Utility Bill',
                    'vendor_name' => 'State Electricity Board',
                    'expense_date' => now()->subDays(3)->toDateString(),
                    'amount' => 4200,
                    'tax_amount' => 0,
                    'payment_method' => 'bank_transfer',
                    'reference_number' => 'EB-'.now()->format('Ym'),
                    'submit_now' => true,
                ], $owner);
                $ops->transitionExpense($exp, 'approve', $owner);
                $ops->transitionExpense($exp, 'pay', $owner);
            }

            // Seed automation rules & initial run
            if (! AutomationRule::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
                AutomationRule::create([
                    'tenant_id' => $tenant->id, 'name' => 'Overdue Invoices Reminder',
                    'trigger_event' => 'overdue_receivables', 'channel' => 'in_app',
                    'schedule_frequency' => 'daily', 'threshold_value' => 15, 'created_by' => $owner->id,
                ]);
                AutomationRule::create([
                    'tenant_id' => $tenant->id, 'name' => 'Pending Expense Approval Alert',
                    'trigger_event' => 'pending_expenses', 'channel' => 'in_app',
                    'schedule_frequency' => 'daily', 'threshold_value' => 1, 'created_by' => $owner->id,
                ]);
                if ($tenant->code === 'FM-MED-0001') {
                    AutomationRule::create([
                        'tenant_id' => $tenant->id, 'name' => 'Pharmacy Near-Expiry Check',
                        'trigger_event' => 'near_expiry', 'channel' => 'in_app',
                        'schedule_frequency' => 'daily', 'threshold_value' => 90, 'created_by' => $owner->id,
                    ]);
                }
                $automation->runRulesForTenant($tenant->id, $owner);
            }
        }
    }
}
