<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\FinancialPeriod;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Services\AccountingEngineService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function __construct(
        protected AccountingEngineService $accounting,
        protected TenantContext $tenantContext,
    ) {}

    public function accounts(): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        $accounts = ChartOfAccount::orderBy('code')->get()->groupBy('account_type');
        $periods = FinancialPeriod::orderByDesc('start_date')->get();

        return view('modules.accounting.accounts', compact('accounts', 'periods'));
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'account_type' => ['required', 'in:asset,liability,equity,income,expense'],
            'account_group' => ['required', 'string', 'max:80'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $normal = in_array($data['account_type'], ['asset', 'expense'], true) ? 'debit' : 'credit';

        ChartOfAccount::create([
            'tenant_id' => $this->tenantContext->id(),
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'account_type' => $data['account_type'],
            'account_group' => $data['account_group'],
            'normal_balance' => $normal,
            'opening_balance' => (float) ($data['opening_balance'] ?? 0),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('status', 'Account added to Chart of Accounts.');
    }

    public function closePeriod(Request $request, FinancialPeriod $period): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance_accounting.manage_settings') || $this->tenantContext->isImpersonating(), 403);
        $period->update(['is_closed' => true, 'closed_by' => $request->user()->id, 'closed_at' => now()]);

        return back()->with('status', "Financial period {$period->name} closed. Back-dated postings are now locked.");
    }

    public function journals(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        $entries = JournalEntry::with(['lines.account', 'creator', 'poster', 'branch'])
            ->latest('entry_date')->latest('id')->paginate(15);
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        $branches = Branch::orderBy('name')->get();

        return view('modules.accounting.journals', compact('entries', 'accounts', 'branches'));
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'narration' => ['required', 'string', 'max:1000'],
            'post_now' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $entry = $this->accounting->createEntry([
            'tenant_id' => $this->tenantContext->id(),
            'branch_id' => $data['branch_id'] ?? null,
            'entry_date' => $data['entry_date'],
            'narration' => $data['narration'],
        ], $data['lines'], $request->user(), $request->boolean('post_now'));

        return back()->with('status', "Journal voucher {$entry->voucher_number} saved ({$entry->status}).");
    }

    public function postJournal(Request $request, JournalEntry $entry): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance_accounting.approve') || $this->tenantContext->isImpersonating(), 403);
        $this->accounting->postDraft($entry, $request->user());

        return back()->with('status', "Journal voucher {$entry->voucher_number} posted.");
    }

    public function reverseJournal(Request $request, JournalEntry $entry): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance_accounting.approve') || $this->tenantContext->isImpersonating(), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $rev = $this->accounting->reverseEntry($entry, $request->user(), $data['reason']);

        return back()->with('status', "Reversed {$entry->voucher_number} via adjustment voucher {$rev->voucher_number}.");
    }

    public function ledger(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        $accounts = ChartOfAccount::orderBy('code')->get();
        $accountId = $request->integer('account_id') ?: $accounts->first()?->id;
        $from = $request->query('from');
        $to = $request->query('to');

        $ledger = $accountId ? $this->accounting->generalLedger($tenantId, $accountId, $from ?: null, $to ?: null) : null;

        return view('modules.accounting.ledger', compact('accounts', 'accountId', 'ledger', 'from', 'to'));
    }

    public function statements(Request $request): View
    {
        $tenantId = $this->tenantContext->id();
        $this->accounting->seedDefaultAccounts($tenantId);
        $from = $request->query('from', now()->startOfYear()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $branchId = $request->integer('branch_id') ?: null;

        $trialBalance = $this->accounting->trialBalance($tenantId, $from, $to, $branchId);
        $pnl = $this->accounting->profitAndLoss($tenantId, $from, $to, $branchId);
        $balanceSheet = $this->accounting->balanceSheet($tenantId, $to, $branchId);
        $branches = Branch::orderBy('name')->get();

        return view('modules.accounting.statements', compact('trialBalance', 'pnl', 'balanceSheet', 'branches', 'from', 'to', 'branchId'));
    }
}
