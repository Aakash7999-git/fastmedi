<?php

namespace Tests\Feature\Finance;

use App\Models\Tenant;
use App\Models\User;
use App\Modules\Finance\Models\BankAccount;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\FinanceExpense;
use App\Modules\Finance\Models\FinancialPeriod;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Services\AccountingEngineService;
use App\Modules\Finance\Services\FinanceOperationsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceAccountingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function pharmacyOwner(): User
    {
        return User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
    }

    private function clinicOwner(): User
    {
        return User::where('email', 'clinic@demo.fastmedi.local')->firstOrFail();
    }

    public function test_all_finance_and_accounting_pages_render_for_authorized_owner(): void
    {
        $owner = $this->pharmacyOwner();

        foreach ([
            'finance.dashboard',
            'finance.expenses.index',
            'finance.banking.index',
            'finance.rp.index',
            'finance.tax.index',
            'finance.analytics.index',
            'finance.automation.index',
            'accounting.accounts.index',
            'accounting.journals.index',
            'accounting.ledger.index',
            'accounting.statements.index',
        ] as $routeName) {
            $this->actingAs($owner)->get(route($routeName))->assertOk();
        }
    }

    public function test_double_entry_rejects_unbalanced_posts_balanced_and_reverses_immutably(): void
    {
        $owner = $this->pharmacyOwner();
        $tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $engine = app(AccountingEngineService::class);
        $cash = $engine->accountByCode($tenant->id, '1010');
        $capital = $engine->accountByCode($tenant->id, '3010');

        // Unbalanced entry MUST fail
        try {
            $engine->createEntry([
                'tenant_id' => $tenant->id,
                'entry_date' => now()->toDateString(),
                'narration' => 'Unbalanced test entry',
            ], [
                ['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0],
                ['account_id' => $capital->id, 'debit' => 0, 'credit' => 950],
            ], $owner, true);
            $this->fail('Expected ValidationException for unbalanced journal entry.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Balanced entry posts cleanly
        $entry = $engine->createEntry([
            'tenant_id' => $tenant->id,
            'entry_date' => now()->toDateString(),
            'narration' => 'Owner capital infusion',
        ], [
            ['account_id' => $cash->id, 'debit' => 5000, 'credit' => 0],
            ['account_id' => $capital->id, 'debit' => 0, 'credit' => 5000],
        ], $owner, true);

        $this->assertSame('posted', $entry->status);
        $this->assertEquals(5000.00, (float) $entry->total_debit);

        // Reversal creates opposite voucher & preserves original record
        $reversal = $engine->reverseEntry($entry, $owner, 'Correction of duplicate entry');
        $this->assertSame('posted', $reversal->status);
        $this->assertSame('reversed', $entry->fresh()->status);
        $this->assertSame($reversal->id, $entry->fresh()->reversed_by_entry_id);

        // Trial Balance stays balanced
        $tb = $engine->trialBalance($tenant->id);
        $this->assertTrue($tb['is_balanced']);
        $this->assertEquals($tb['total_debit'], $tb['total_credit']);
    }

    public function test_closed_financial_period_blocks_posting(): void
    {
        $owner = $this->pharmacyOwner();
        $tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $period = FinancialPeriod::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $period->update(['is_closed' => true, 'closed_by' => $owner->id, 'closed_at' => now()]);

        $engine = app(AccountingEngineService::class);
        $cash = $engine->accountByCode($tenant->id, '1010');
        $equity = $engine->accountByCode($tenant->id, '3010');

        $this->expectException(ValidationException::class);
        $engine->createEntry([
            'tenant_id' => $tenant->id,
            'entry_date' => now()->toDateString(),
            'narration' => 'Backdated posting in closed period',
        ], [
            ['account_id' => $cash->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $equity->id, 'debit' => 0, 'credit' => 100],
        ], $owner, true);
    }

    public function test_sync_module_transactions_is_idempotent_and_balances_statements(): void
    {
        $owner = $this->pharmacyOwner();
        $tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $ops = app(FinanceOperationsService::class);
        $engine = app(AccountingEngineService::class);

        $beforeCount = JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();
        $addedOnSecondRun = $ops->syncModuleTransactionsToLedger($tenant->id, $owner);
        $this->assertSame(0, $addedOnSecondRun);
        $this->assertSame($beforeCount, JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());

        $bs = $engine->balanceSheet($tenant->id);
        $this->assertTrue($bs['is_balanced']);
    }

    public function test_expense_approval_workflow_auto_posts_balanced_journal(): void
    {
        $owner = $this->pharmacyOwner();
        $tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();

        $this->actingAs($owner)->post(route('finance.expenses.store'), [
            'title' => 'Generator Diesel Refill',
            'vendor_name' => 'Indian Oil Pump',
            'expense_date' => now()->toDateString(),
            'amount' => 2000,
            'tax_amount' => 360,
            'payment_method' => 'bank_transfer',
            'submit_now' => '1',
        ])->assertRedirect();

        $expense = FinanceExpense::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('title', 'Generator Diesel Refill')
            ->firstOrFail();
        $this->assertSame('submitted', $expense->status);

        $this->actingAs($owner)->post(route('finance.expenses.transition', [$expense, 'approve']))->assertRedirect();
        $this->assertSame('approved', $expense->fresh()->status);

        $this->actingAs($owner)->post(route('finance.expenses.transition', [$expense, 'pay']))->assertRedirect();
        $expense->refresh();
        $this->assertSame('paid', $expense->status);
        $this->assertNotNull($expense->journal_entry_id);

        $je = JournalEntry::withoutGlobalScopes()->findOrFail($expense->journal_entry_id);
        $this->assertSame('posted', $je->status);
        $this->assertEquals(2360.00, (float) $je->total_debit);
        $this->assertEquals(2360.00, (float) $je->total_credit);
    }

    public function test_bank_account_transaction_and_reconciliation_flow(): void
    {
        $owner = $this->pharmacyOwner();
        $tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $bank = BankAccount::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $initial = $bank->currentBalance();

        $this->actingAs($owner)->post(route('finance.banking.transactions.store'), [
            'bank_account_id' => $bank->id,
            'transaction_date' => now()->toDateString(),
            'type' => 'deposit',
            'amount' => 7500,
            'payment_method' => 'neft',
            'reference_number' => 'NEFT-TEST-99',
            'description' => 'Insurance settlement credit',
        ])->assertRedirect();

        $tx = BankTransaction::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('reference_number', 'NEFT-TEST-99')
            ->firstOrFail();

        $this->assertEquals($initial + 7500, $bank->fresh()->currentBalance());
        $this->assertFalse($tx->is_reconciled);

        $this->actingAs($owner)->post(route('finance.banking.transactions.reconcile', $tx))->assertRedirect();
        $this->assertTrue($tx->fresh()->is_reconciled);
    }

    public function test_gst_export_and_automation_command(): void
    {
        $owner = $this->pharmacyOwner();

        $response = $this->actingAs($owner)->get(route('finance.exports.csv', 'gst'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $this->actingAs($owner)->post(route('finance.automation.run'))->assertRedirect();

        $exit = Artisan::call('fastmedi:run-finance-automation');
        $this->assertSame(0, $exit);
    }

    public function test_cross_tenant_isolation_and_rbac_for_finance(): void
    {
        $pharmacyOwner = $this->pharmacyOwner();
        $clinicOwner = $this->clinicOwner();
        $clinicTenant = Tenant::where('code', 'FM-CLN-0001')->firstOrFail();
        $clinicExpense = FinanceExpense::withoutGlobalScopes()->where('tenant_id', $clinicTenant->id)->firstOrFail();
        $clinicJournal = JournalEntry::withoutGlobalScopes()->where('tenant_id', $clinicTenant->id)->where('status', 'posted')->firstOrFail();

        // Pharmacy owner cannot touch clinic expense or journal (404 anti-enumeration)
        $this->actingAs($pharmacyOwner)
            ->post(route('finance.expenses.transition', [$clinicExpense, 'approve']))
            ->assertNotFound();

        $this->actingAs($pharmacyOwner)
            ->post(route('accounting.journals.reverse', $clinicJournal), ['reason' => 'Cross-tenant attempt'])
            ->assertNotFound();

        // Patient cannot access finance dashboard
        $patient = User::where('email', 'patient@demo.fastmedi.local')->firstOrFail();
        $this->actingAs($patient)->get(route('finance.dashboard'))->assertRedirect();

        // Sanctum Finance API works for authorized owner & is tenant-scoped
        Sanctum::actingAs($patient);
        $this->getJson('/api/v1/finance/overview')->assertForbidden();

        Sanctum::actingAs($pharmacyOwner);
        $this->getJson('/api/v1/finance/overview')->assertOk()->assertJsonStructure(['total_revenue', 'total_expenses', 'net_operating_income', 'receivables', 'payables']);
        $this->getJson('/api/v1/finance/trial-balance')->assertOk()->assertJsonFragment(['is_balanced' => true]);
        $this->getJson('/api/v1/finance/profit-loss')->assertOk()->assertJsonStructure(['totalIncome', 'grossProfit', 'netIncome']);
        $this->getJson('/api/v1/finance/analytics')->assertOk()->assertJsonStructure(['pharmacy', 'clinic', 'hospital', 'laboratory']);
    }
}
