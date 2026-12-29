<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Pharmacy\ExpenseCategory;
use App\Modules\Finance\Models\AutomationLog;
use App\Modules\Finance\Models\AutomationRule;
use App\Modules\Finance\Models\BankAccount;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\FinanceExpense;
use App\Modules\Finance\Models\FinancialReportExport;
use App\Modules\Finance\Models\TaxConfiguration;
use App\Modules\Finance\Services\AccountingEngineService;
use App\Modules\Finance\Services\AutomationService;
use App\Modules\Finance\Services\BusinessAnalyticsService;
use App\Modules\Finance\Services\FinanceOperationsService;
use App\Services\Pharmacy\CsvExportService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function __construct(
        protected FinanceOperationsService $ops,
        protected AccountingEngineService $accounting,
        protected BusinessAnalyticsService $analytics,
        protected AutomationService $automation,
        protected TenantContext $tenantContext,
    ) {}

    protected function resolveDateRange(Request $request): array
    {
        $preset = $request->query('preset', 'this_month');
        $now = now();
        [$from, $to] = match ($preset) {
            'today' => [$now->toDateString(), $now->toDateString()],
            'yesterday' => [$now->copy()->subDay()->toDateString(), $now->copy()->subDay()->toDateString()],
            'last_7' => [$now->copy()->subDays(6)->toDateString(), $now->toDateString()],
            'last_30' => [$now->copy()->subDays(29)->toDateString(), $now->toDateString()],
            'prev_month' => [$now->copy()->subMonth()->startOfMonth()->toDateString(), $now->copy()->subMonth()->endOfMonth()->toDateString()],
            'fy' => [
                ($now->month >= 4 ? $now->year : $now->year - 1).'-04-01',
                ($now->month >= 4 ? $now->year + 1 : $now->year).'-03-31',
            ],
            'custom' => [
                $request->query('from', $now->copy()->startOfMonth()->toDateString()),
                $request->query('to', $now->toDateString()),
            ],
            default => [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()],
        };

        return [$from, $to, $preset];
    }

    public function dashboard(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        [$from, $to, $preset] = $this->resolveDateRange($request);
        $branchId = $request->integer('branch_id') ?: null;

        $overview = $this->ops->overview($tenantId, $from, $to, $branchId);
        $trend = $this->analytics->monthlyTrend($tenantId, $branchId);
        $branches = Branch::where('tenant_id', $tenantId)->orderBy('name')->get();
        $recentExpenses = FinanceExpense::with(['category', 'branch'])->latest('expense_date')->take(5)->get();
        $pendingApprovals = FinanceExpense::where('status', 'submitted')->count();

        return view('modules.finance.dashboard', compact('overview', 'trend', 'branches', 'recentExpenses', 'pendingApprovals', 'from', 'to', 'preset', 'branchId'));
    }

    public function expenses(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        $status = $request->query('status');
        $expenses = FinanceExpense::with(['category', 'branch', 'account', 'creator', 'approver'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('expense_date')->latest('id')->paginate(15);
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $accounts = ChartOfAccount::where('account_type', 'expense')->where('is_active', true)->orderBy('code')->get();
        $branches = Branch::orderBy('name')->get();

        return view('modules.finance.expenses', compact('expenses', 'categories', 'accounts', 'branches', 'status'));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $tenantId = $this->tenantContext->id();
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'expense_account_id' => ['nullable', 'integer', 'exists:chart_of_accounts,id'],
            'department' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,bank_transfer,upi,card'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('tenants/'.$this->tenantContext->get()->uuid.'/expenses', 'local')
            : null;

        $exp = $this->ops->createExpense(array_merge($data, ['tenant_id' => $tenantId]), $request->user(), $path);

        return back()->with('status', "Expense {$exp->expense_number} saved ({$exp->status}).");
    }

    public function transitionExpense(Request $request, FinanceExpense $expense, string $action): RedirectResponse
    {
        abort_unless(in_array($action, ['submit', 'approve', 'reject', 'pay'], true), 404);
        if (in_array($action, ['approve', 'reject', 'pay'], true)) {
            abort_unless($request->user()->hasPermission('finance_expenses.approve') || $this->tenantContext->isImpersonating(), 403);
        }
        $reason = $request->input('reason');
        $this->ops->transitionExpense($expense, $action, $request->user(), $reason);

        return back()->with('status', "Expense {$expense->expense_number} updated ({$action}).");
    }

    public function banking(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        $accounts = BankAccount::with('branch')->orderBy('bank_name')->get();
        $transactions = BankTransaction::with(['bankAccount', 'reconciler'])->latest('transaction_date')->latest('id')->paginate(20);
        $glBankAccounts = ChartOfAccount::where('account_type', 'asset')->where('account_group', 'Bank')->get();
        $branches = Branch::orderBy('name')->get();

        return view('modules.finance.banking', compact('accounts', 'transactions', 'glBankAccounts', 'branches'));
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        $tenantId = $this->tenantContext->id();
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'account_id' => ['nullable', 'integer', 'exists:chart_of_accounts,id'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_holder' => ['required', 'string', 'max:150'],
            'account_number_last4' => ['required', 'regex:/^\d{4}$/'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
        ]);

        BankAccount::create(array_merge($data, ['tenant_id' => $tenantId]));

        return back()->with('status', 'Bank account added successfully.');
    }

    public function storeBankTransaction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bank_account_id' => ['required', 'integer', 'exists:bank_accounts,id'],
            'transaction_date' => ['required', 'date'],
            'type' => ['required', 'in:deposit,withdrawal,transfer_in,transfer_out'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:30'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
        ]);
        $this->ops->recordBankTransaction(array_merge($data, ['tenant_id' => $this->tenantContext->id()]), $request->user());

        return back()->with('status', 'Bank transaction recorded.');
    }

    public function reconcileBankTransaction(Request $request, BankTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance_banking.approve') || $this->tenantContext->isImpersonating(), 403);
        $this->ops->reconcileTransaction($transaction, $request->user(), $request->input('matched_source_type'), $request->integer('matched_source_id') ?: null);

        return back()->with('status', 'Transaction marked as reconciled.');
    }

    public function receivablesPayables(): View
    {
        $tenantId = $this->tenantContext->id();
        $receivables = $this->ops->receivablesAgeing($tenantId);
        $payables = $this->ops->payablesAgeing($tenantId);

        return view('modules.finance.receivables-payables', compact('receivables', 'payables'));
    }

    public function tax(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        [$from, $to, $preset] = $this->resolveDateRange($request);
        $summary = $this->ops->gstSummary($tenantId, $from, $to);
        $configs = TaxConfiguration::orderBy('module')->orderBy('gst_rate')->get();

        return view('modules.finance.tax', compact('summary', 'configs', 'from', 'to', 'preset'));
    }

    public function storeTaxConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'hsn_sac_code' => ['nullable', 'string', 'max:20'],
            'module' => ['required', 'in:pharmacy,clinic,hospital,laboratory,general'],
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'is_exempt' => ['nullable', 'boolean'],
            'is_tax_inclusive' => ['nullable', 'boolean'],
        ]);
        $rate = $request->boolean('is_exempt') ? 0 : round((float) $data['gst_rate'], 2);

        TaxConfiguration::create([
            'tenant_id' => $this->tenantContext->id(),
            'name' => $data['name'],
            'hsn_sac_code' => $data['hsn_sac_code'] ?? null,
            'module' => $data['module'],
            'gst_rate' => $rate,
            'cgst_rate' => round($rate / 2, 2),
            'sgst_rate' => round($rate / 2, 2),
            'igst_rate' => $rate,
            'is_exempt' => $request->boolean('is_exempt'),
            'is_tax_inclusive' => $request->boolean('is_tax_inclusive'),
        ]);

        return back()->with('status', 'Tax configuration saved.');
    }

    public function analytics(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        [$from, $to, $preset] = $this->resolveDateRange($request);
        $branchId = $request->integer('branch_id') ?: null;
        $data = $this->analytics->summary($tenantId, $from, $to, $branchId);
        $branches = Branch::orderBy('name')->get();

        return view('modules.finance.analytics', compact('data', 'branches', 'from', 'to', 'preset', 'branchId'));
    }

    public function automation(): View
    {
        $rules = AutomationRule::withCount('logs')->latest()->get();
        $logs = AutomationLog::with('rule')->latest('executed_at')->take(30)->get();

        return view('modules.finance.automation', compact('rules', 'logs'));
    }

    public function storeAutomationRule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'trigger_event' => ['required', 'in:low_stock,near_expiry,overdue_receivables,upcoming_payables,pending_expenses,pending_lab_approvals'],
            'channel' => ['required', 'in:in_app,email,sms,whatsapp'],
            'schedule_frequency' => ['required', 'in:daily,weekly,monthly,realtime'],
            'threshold_value' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        AutomationRule::create(array_merge($data, [
            'tenant_id' => $this->tenantContext->id(),
            'created_by' => $request->user()->id,
        ]));

        return back()->with('status', 'Automation rule created.');
    }

    public function toggleAutomationRule(AutomationRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('status', 'Automation rule updated.');
    }

    public function runAutomation(Request $request): RedirectResponse
    {
        $logs = $this->automation->runRulesForTenant($this->tenantContext->id(), $request->user());

        return back()->with('status', 'Evaluated '.count($logs).' automation rule(s). Alerts logged.');
    }

    public function syncLedger(Request $request): RedirectResponse
    {
        $count = $this->ops->syncModuleTransactionsToLedger($this->tenantContext->id(), $request->user());

        return back()->with('status', "Synced {$count} new source transaction(s) to the double-entry ledger.");
    }

    public function exportCsv(Request $request, string $type, CsvExportService $csv): StreamedResponse
    {
        $tenantId = $this->tenantContext->id();
        [$from, $to] = $this->resolveDateRange($request);
        $branchId = $request->integer('branch_id') ?: null;

        FinancialReportExport::create([
            'tenant_id' => $tenantId, 'branch_id' => $branchId,
            'report_type' => $type, 'format' => 'csv',
            'period_from' => $from, 'period_to' => $to, 'generated_by' => $request->user()->id,
        ]);

        return match ($type) {
            'trial-balance' => $csv->stream(
                "trial-balance-{$to}.csv",
                ['Code', 'Account', 'Type', 'Group', 'Debit', 'Credit'],
                collect($this->accounting->trialBalance($tenantId, $from, $to, $branchId)['rows'])
                    ->map(fn ($r) => [$r['code'], $r['name'], $r['account_type'], $r['account_group'], $r['debit_balance'], $r['credit_balance']])
            ),
            'expenses' => $csv->stream(
                "expenses-{$from}-to-{$to}.csv",
                ['Number', 'Date', 'Title', 'Vendor', 'Department', 'Status', 'Subtotal', 'Tax', 'Total'],
                FinanceExpense::whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->get()
                    ->map(fn ($e) => [$e->expense_number, $e->expense_date->toDateString(), $e->title, $e->vendor_name, $e->department, $e->status, $e->amount, $e->tax_amount, $e->total_amount])
            ),
            default => $csv->stream(
                "gst-summary-{$from}-to-{$to}.csv",
                ['Metric', 'Amount (INR)'],
                collect($this->ops->gstSummary($tenantId, $from, $to))->map(fn ($v, $k) => [ucwords(str_replace('_', ' ', $k)), $v])
            ),
        };
    }
}
