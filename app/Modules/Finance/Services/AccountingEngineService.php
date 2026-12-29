<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\FinancialPeriod;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalEntryLine;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Core Double-Entry Accounting Engine.
 * Guarantees balanced postings (debits === credits), closed-period locks,
 * idempotent source posting, and immutable reversal-based corrections.
 */
class AccountingEngineService
{
    public function __construct(protected AuditLogService $auditLog) {}

    public function seedDefaultAccounts(int $tenantId): void
    {
        $defaults = [
            // Assets
            ['1010', 'Cash in Hand', 'asset', 'Cash', 'debit'],
            ['1020', 'Bank Accounts', 'asset', 'Bank', 'debit'],
            ['1100', 'Accounts Receivable', 'asset', 'Accounts Receivable', 'debit'],
            ['1200', 'Pharmacy & Lab Inventory', 'asset', 'Inventory', 'debit'],
            ['1300', 'Input GST Receivable', 'asset', 'Other Current Assets', 'debit'],
            ['1500', 'Medical & Diagnostic Equipment', 'asset', 'Equipment', 'debit'],
            // Liabilities
            ['2010', 'Accounts Payable', 'liability', 'Accounts Payable', 'credit'],
            ['2100', 'Output GST Payable', 'liability', 'Taxes Payable', 'credit'],
            ['2200', 'Salaries & Bills Payable', 'liability', 'Other Liabilities', 'credit'],
            ['2500', 'Business Loans', 'liability', 'Loans', 'credit'],
            // Equity
            ['3010', 'Owner Capital / Equity', 'equity', 'Capital', 'credit'],
            ['3020', 'Retained Earnings', 'equity', 'Retained Earnings', 'credit'],
            // Income
            ['4010', 'Pharmacy Sales Revenue', 'income', 'Pharmacy Sales', 'credit'],
            ['4020', 'Clinic Consultation Revenue', 'income', 'Consultation Revenue', 'credit'],
            ['4030', 'Hospital IPD/OPD Revenue', 'income', 'Hospital Revenue', 'credit'],
            ['4040', 'Laboratory Diagnostic Revenue', 'income', 'Laboratory Revenue', 'credit'],
            ['4090', 'Other Operating Income', 'income', 'Other Income', 'credit'],
            // Expenses
            ['5010', 'Cost of Goods Sold (Medicines)', 'expense', 'Cost of Goods Sold', 'debit'],
            ['5100', 'Salaries & Wages', 'expense', 'Salaries', 'debit'],
            ['5200', 'Rent & Facility Charges', 'expense', 'Rent', 'debit'],
            ['5300', 'Electricity & Utilities', 'expense', 'Electricity', 'debit'],
            ['5400', 'Medical & Lab Supplies', 'expense', 'Medical Supplies', 'debit'],
            ['5500', 'Equipment Maintenance', 'expense', 'Equipment Maintenance', 'debit'],
            ['5600', 'Marketing & Outreach', 'expense', 'Marketing', 'debit'],
            ['5700', 'Transportation & Logistics', 'expense', 'Transportation', 'debit'],
            ['5900', 'Other Operating Expenses', 'expense', 'Other Expenses', 'debit'],
        ];

        foreach ($defaults as [$code, $name, $type, $group, $normal]) {
            ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                [
                    'name' => $name,
                    'account_type' => $type,
                    'account_group' => $group,
                    'normal_balance' => $normal,
                    'is_system' => true,
                    'is_active' => true,
                ]
            );
        }

        // Ensure current Indian financial year period exists (Apr 1 - Mar 31)
        $now = now();
        $fyStartYear = $now->month >= 4 ? $now->year : $now->year - 1;
        $fyName = "FY {$fyStartYear}-".substr((string) ($fyStartYear + 1), -2);
        FinancialPeriod::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => $fyName],
            [
                'start_date' => "{$fyStartYear}-04-01",
                'end_date' => ($fyStartYear + 1).'-03-31',
                'is_closed' => false,
            ]
        );
    }

    public function accountByCode(int $tenantId, string $code): ?ChartOfAccount
    {
        return ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();
    }

    /**
     * Create a journal entry (draft or immediately posted).
     * Strictly enforces balanced debits === credits when posting.
     */
    public function createEntry(array $header, array $lines, User $actor, bool $postImmediately = false): JournalEntry
    {
        return DB::transaction(function () use ($header, $lines, $actor, $postImmediately) {
            $tenantId = (int) $header['tenant_id'];
            $entryDate = $header['entry_date'];

            // Guard against duplicate auto-posted entries for the same source record
            if (! empty($header['source_type']) && ! empty($header['source_id'])) {
                $existing = JournalEntry::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('source_type', $header['source_type'])
                    ->where('source_id', $header['source_id'])
                    ->first();
                if ($existing) {
                    return $existing->load('lines.account');
                }
            }

            // Closed financial period check
            $period = FinancialPeriod::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereDate('start_date', '<=', $entryDate)
                ->whereDate('end_date', '>=', $entryDate)
                ->first();

            if ($period && $period->is_closed) {
                throw ValidationException::withMessages([
                    'entry_date' => "Financial period '{$period->name}' is closed. Posting is blocked.",
                ]);
            }

            $normalized = [];
            $totalDebit = 0.0;
            $totalCredit = 0.0;

            foreach ($lines as $line) {
                $debit = round(max(0, (float) ($line['debit'] ?? 0)), 2);
                $credit = round(max(0, (float) ($line['credit'] ?? 0)), 2);
                if ($debit == 0.0 && $credit == 0.0) {
                    continue;
                }
                if ($debit > 0 && $credit > 0) {
                    throw ValidationException::withMessages([
                        'lines' => 'A single journal line cannot contain both debit and credit values.',
                    ]);
                }

                $account = ChartOfAccount::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->findOrFail($line['account_id']);

                $totalDebit += $debit;
                $totalCredit += $credit;
                $normalized[] = [
                    'account_id' => $account->id,
                    'branch_id' => $line['branch_id'] ?? ($header['branch_id'] ?? null),
                    'description' => $line['description'] ?? null,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }

            $totalDebit = round($totalDebit, 2);
            $totalCredit = round($totalCredit, 2);

            if (count($normalized) < 2) {
                throw ValidationException::withMessages([
                    'lines' => 'A double-entry journal requires at least two non-zero lines.',
                ]);
            }

            if ($postImmediately && abs($totalDebit - $totalCredit) > 0.009) {
                throw ValidationException::withMessages([
                    'lines' => "Journal entry is unbalanced: Debits (₹{$totalDebit}) must equal Credits (₹{$totalCredit}).",
                ]);
            }

            $nextSeq = JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() + 1;
            $voucherNo = $header['voucher_number'] ?? ('JV-'.now()->format('ym').'-'.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT));
            // Guarantee uniqueness if concurrent
            while (JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('voucher_number', $voucherNo)->exists()) {
                $nextSeq++;
                $voucherNo = 'JV-'.now()->format('ym').'-'.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            }

            $entry = JournalEntry::create([
                'tenant_id' => $tenantId,
                'branch_id' => $header['branch_id'] ?? null,
                'financial_period_id' => $period?->id,
                'voucher_number' => $voucherNo,
                'entry_date' => $entryDate,
                'entry_type' => $header['entry_type'] ?? 'manual',
                'source_type' => $header['source_type'] ?? null,
                'source_id' => $header['source_id'] ?? null,
                'narration' => $header['narration'],
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => $postImmediately ? 'posted' : 'draft',
                'reverses_entry_id' => $header['reverses_entry_id'] ?? null,
                'created_by' => $actor->id,
                'posted_by' => $postImmediately ? $actor->id : null,
                'posted_at' => $postImmediately ? now() : null,
            ]);

            foreach ($normalized as $line) {
                JournalEntryLine::create(array_merge($line, [
                    'journal_entry_id' => $entry->id,
                    'tenant_id' => $tenantId,
                ]));
            }

            $this->auditLog->log(
                $postImmediately ? 'accounting.journal_posted' : 'accounting.journal_created',
                'finance_accounting',
                "Journal voucher {$voucherNo} ({$entry->status}) — Dr ₹{$totalDebit} / Cr ₹{$totalCredit}.",
                $entry,
                null,
                ['voucher_number' => $voucherNo, 'status' => $entry->status, 'total' => $totalDebit],
                $tenantId
            );

            return $entry->load('lines.account');
        });
    }

    public function postDraft(JournalEntry $entry, User $actor): JournalEntry
    {
        return DB::transaction(function () use ($entry, $actor) {
            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Only draft journal entries can be posted.']);
            }

            $debit = round((float) $entry->lines()->sum('debit'), 2);
            $credit = round((float) $entry->lines()->sum('credit'), 2);
            if ($debit <= 0 || abs($debit - $credit) > 0.009) {
                throw ValidationException::withMessages([
                    'lines' => "Cannot post unbalanced journal: Debits (₹{$debit}) must equal Credits (₹{$credit}).",
                ]);
            }

            $entry->update([
                'total_debit' => $debit,
                'total_credit' => $credit,
                'status' => 'posted',
                'posted_by' => $actor->id,
                'posted_at' => now(),
            ]);

            $this->auditLog->log('accounting.journal_posted', 'finance_accounting', "Posted draft journal {$entry->voucher_number}.", $entry, null, null, $entry->tenant_id);

            return $entry->fresh('lines.account');
        });
    }

    /**
     * Reverses a posted entry immutably by creating an opposite-sided reversal voucher.
     */
    public function reverseEntry(JournalEntry $entry, User $actor, string $reason): JournalEntry
    {
        return DB::transaction(function () use ($entry, $actor, $reason) {
            if ($entry->status !== 'posted') {
                throw ValidationException::withMessages(['status' => 'Only posted journal entries can be reversed.']);
            }
            if ($entry->reversed_by_entry_id) {
                throw ValidationException::withMessages(['status' => 'This journal entry has already been reversed.']);
            }

            $entry->loadMissing('lines');
            $reversalLines = $entry->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'branch_id' => $line->branch_id,
                'description' => "Reversal of {$entry->voucher_number}: {$line->description}",
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
            ])->all();

            $reversal = $this->createEntry([
                'tenant_id' => $entry->tenant_id,
                'branch_id' => $entry->branch_id,
                'entry_date' => now()->toDateString(),
                'entry_type' => 'reversal',
                'narration' => "Reversal of {$entry->voucher_number} — {$reason}",
                'reverses_entry_id' => $entry->id,
            ], $reversalLines, $actor, true);

            $entry->update([
                'status' => 'reversed',
                'reversed_by_entry_id' => $reversal->id,
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => $reason,
            ]);

            $this->auditLog->log('accounting.journal_reversed', 'finance_accounting', "Reversed {$entry->voucher_number} via {$reversal->voucher_number}: {$reason}", $entry, null, null, $entry->tenant_id);

            return $reversal;
        });
    }

    public function trialBalance(int $tenantId, ?string $from = null, ?string $to = null, ?int $branchId = null): array
    {
        $accounts = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $totals = JournalEntryLine::withoutGlobalScopes()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entry_lines.tenant_id', $tenantId)
            ->where('journal_entries.status', 'posted')
            ->when($from, fn ($q) => $q->whereDate('journal_entries.entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('journal_entries.entry_date', '<=', $to))
            ->when($branchId, fn ($q) => $q->where('journal_entry_lines.branch_id', $branchId))
            ->selectRaw('journal_entry_lines.account_id, SUM(journal_entry_lines.debit) as sum_debit, SUM(journal_entry_lines.credit) as sum_credit')
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        $rows = [];
        $grandDebit = 0.0;
        $grandCredit = 0.0;

        foreach ($accounts as $acc) {
            $t = $totals->get($acc->id);
            $opening = (float) $acc->opening_balance;
            $rawDr = (float) ($t?->sum_debit ?? 0) + ($acc->normal_balance === 'debit' && $opening > 0 ? $opening : 0);
            $rawCr = (float) ($t?->sum_credit ?? 0) + ($acc->normal_balance === 'credit' && $opening > 0 ? $opening : 0);
            $net = round($rawDr - $rawCr, 2);

            if ($rawDr == 0.0 && $rawCr == 0.0) {
                continue;
            }

            $drBal = $net > 0 ? $net : 0.0;
            $crBal = $net < 0 ? abs($net) : 0.0;
            $grandDebit += $drBal;
            $grandCredit += $crBal;

            $rows[] = [
                'account_id' => $acc->id,
                'code' => $acc->code,
                'name' => $acc->name,
                'account_type' => $acc->account_type,
                'account_group' => $acc->account_group,
                'debit_balance' => round($drBal, 2),
                'credit_balance' => round($crBal, 2),
            ];
        }

        return [
            'rows' => $rows,
            'total_debit' => round($grandDebit, 2),
            'total_credit' => round($grandCredit, 2),
            'is_balanced' => abs(round($grandDebit - $grandCredit, 2)) < 0.01,
        ];
    }

    public function generalLedger(int $tenantId, int $accountId, ?string $from = null, ?string $to = null, ?int $branchId = null): array
    {
        $account = ChartOfAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->findOrFail($accountId);

        $lines = JournalEntryLine::withoutGlobalScopes()
            ->with('entry')
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->whereHas('entry', fn ($q) => $q->where('status', 'posted')
                ->when($from, fn ($d) => $d->whereDate('entry_date', '>=', $from))
                ->when($to, fn ($d) => $d->whereDate('entry_date', '<=', $to)))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get()
            ->sortBy(fn ($l) => $l->entry->entry_date->format('Y-m-d').'-'.str_pad((string) $l->journal_entry_id, 8, '0', STR_PAD_LEFT))
            ->values();

        $running = (float) $account->opening_balance;
        $ledger = [];
        foreach ($lines as $line) {
            $dr = (float) $line->debit;
            $cr = (float) $line->credit;
            $running += $account->normal_balance === 'debit' ? ($dr - $cr) : ($cr - $dr);
            $ledger[] = [
                'date' => $line->entry->entry_date,
                'voucher_number' => $line->entry->voucher_number,
                'narration' => $line->description ?: $line->entry->narration,
                'debit' => $dr,
                'credit' => $cr,
                'balance' => round($running, 2),
            ];
        }

        return [
            'account' => $account,
            'opening_balance' => (float) $account->opening_balance,
            'closing_balance' => round($running, 2),
            'lines' => $ledger,
        ];
    }

    public function profitAndLoss(int $tenantId, ?string $from = null, ?string $to = null, ?int $branchId = null): array
    {
        $tb = $this->trialBalance($tenantId, $from, $to, $branchId);
        $incomes = collect($tb['rows'])->where('account_type', 'income')->values();
        $cogs = collect($tb['rows'])->where('account_type', 'expense')->where('code', '5010')->values();
        $opex = collect($tb['rows'])->where('account_type', 'expense')->where('code', '!=', '5010')->values();

        $totalIncome = round((float) $incomes->sum(fn ($r) => $r['credit_balance'] - $r['debit_balance']), 2);
        $totalCogs = round((float) $cogs->sum(fn ($r) => $r['debit_balance'] - $r['credit_balance']), 2);
        $grossProfit = round($totalIncome - $totalCogs, 2);
        $totalOpex = round((float) $opex->sum(fn ($r) => $r['debit_balance'] - $r['credit_balance']), 2);
        $netIncome = round($grossProfit - $totalOpex, 2);

        return compact('incomes', 'cogs', 'opex', 'totalIncome', 'totalCogs', 'grossProfit', 'totalOpex', 'netIncome');
    }

    public function balanceSheet(int $tenantId, ?string $asOf = null, ?int $branchId = null): array
    {
        $tb = $this->trialBalance($tenantId, null, $asOf, $branchId);
        $assets = collect($tb['rows'])->where('account_type', 'asset')->values();
        $liabilities = collect($tb['rows'])->where('account_type', 'liability')->values();
        $equity = collect($tb['rows'])->where('account_type', 'equity')->values();

        // Include current-period net profit/loss inside equity
        $pnl = $this->profitAndLoss($tenantId, null, $asOf, $branchId);
        $totalAssets = round((float) $assets->sum(fn ($r) => $r['debit_balance'] - $r['credit_balance']), 2);
        $totalLiabilities = round((float) $liabilities->sum(fn ($r) => $r['credit_balance'] - $r['debit_balance']), 2);
        $totalEquity = round((float) $equity->sum(fn ($r) => $r['credit_balance'] - $r['debit_balance']) + $pnl['netIncome'], 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'current_earnings' => $pnl['netIncome'],
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'is_balanced' => abs(round($totalAssets - ($totalLiabilities + $totalEquity), 2)) < 0.01,
        ];
    }
}
