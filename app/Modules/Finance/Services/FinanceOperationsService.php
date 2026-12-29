<?php

namespace App\Modules\Finance\Services;

use App\Models\Pharmacy\CashRegister;
use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Expense;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\SalePayment;
use App\Models\Pharmacy\SalesReturn;
use App\Models\Pharmacy\Supplier;
use App\Models\User;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\ClinicPayment;
use App\Modules\Finance\Models\BankAccount;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\FinanceExpense;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Unified operational finance service connecting existing Pharmacy, Clinic, Hospital,
 * and Laboratory records into one centralized financial cockpit without duplication.
 */
class FinanceOperationsService
{
    public function __construct(
        protected AccountingEngineService $accounting,
        protected AuditLogService $auditLog
    ) {}

    public function overview(int $tenantId, string $from, string $to, ?int $branchId = null): array
    {
        $salesQ = Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'completed')
            ->whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $pharmacyRev = (float) (clone $salesQ)->sum('grand_total');
        $pharmacyTaxOut = (float) (clone $salesQ)->sum('tax_amount');
        $pharmacyCost = (float) (clone $salesQ)->sum('cost_total');
        $pharmacyReturns = (float) SalesReturn::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('return_date', '>=', $from)->whereDate('return_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('refund_amount');

        // Clinical invoices include Lab orders linked via invoice_id — separate them to avoid double counting!
        $labInvoiceIds = LaboratoryOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereNotNull('invoice_id')->pluck('invoice_id')->all();

        $clinicalBaseQ = ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $labRev = empty($labInvoiceIds) ? 0.0 : (float) (clone $clinicalBaseQ)->whereIn('id', $labInvoiceIds)->sum('grand_total');
        $clinicalRev = (float) (clone $clinicalBaseQ)
            ->when(! empty($labInvoiceIds), fn ($q) => $q->whereNotIn('id', $labInvoiceIds))
            ->sum('grand_total');
        $clinicalTaxOut = (float) (clone $clinicalBaseQ)->sum('tax_amount');

        $legacyExpenses = (float) Expense::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('amount');

        $financeExpenses = (float) FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereIn('status', ['approved', 'paid'])
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('total_amount');

        $totalRevenue = round($pharmacyRev + $clinicalRev + $labRev - $pharmacyReturns, 2);
        $totalExpenses = round($legacyExpenses + $financeExpenses, 2);
        $netOperatingIncome = round($totalRevenue - $pharmacyCost - $totalExpenses, 2);

        // Payment collections by method
        $salePay = SalePayment::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
            ->selectRaw('LOWER(payment_method) as method, SUM(amount) as total')
            ->groupBy('method')->pluck('total', 'method');

        $clinicPay = ClinicPayment::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
            ->selectRaw('LOWER(payment_method) as method, SUM(amount) as total')
            ->groupBy('method')->pluck('total', 'method');

        $byMethod = [];
        foreach (['cash', 'upi', 'card', 'bank_transfer', 'online'] as $m) {
            $byMethod[$m] = round((float) ($salePay[$m] ?? 0) + (float) ($clinicPay[$m] ?? 0), 2);
        }

        // Receivables & Payables balances
        $receivables = round(
            (float) Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'completed')->sum('due_amount')
            + (float) ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)->sum('due_amount'),
            2
        );
        $payables = round(
            (float) Purchase::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'confirmed')->sum('due_amount'),
            2
        );

        // Cash & Bank live balances
        $cashBalance = round((float) CashRegister::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('opened_at')->value('expected_cash'), 2);
        $bankAccounts = BankAccount::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $bankBalance = round((float) $bankAccounts->sum(fn (BankAccount $b) => $b->currentBalance()), 2);

        $todayStr = now()->toDateString();
        $todayCollections = round(
            (float) SalePayment::withoutGlobalScopes()->where('tenant_id', $tenantId)->whereDate('paid_at', $todayStr)->sum('amount')
            + (float) ClinicPayment::withoutGlobalScopes()->where('tenant_id', $tenantId)->whereDate('paid_at', $todayStr)->sum('amount'),
            2
        );

        return [
            'total_revenue' => $totalRevenue,
            'pharmacy_revenue' => round($pharmacyRev, 2),
            'clinical_revenue' => round($clinicalRev, 2),
            'laboratory_revenue' => round($labRev, 2),
            'refunds' => round($pharmacyReturns, 2),
            'total_expenses' => $totalExpenses,
            'net_operating_income' => $netOperatingIncome,
            'receivables' => $receivables,
            'payables' => $payables,
            'cash_balance' => $cashBalance,
            'bank_balance' => $bankBalance,
            'upi_collections' => $byMethod['upi'] ?? 0.0,
            'today_collections' => $todayCollections,
            'output_gst' => round($pharmacyTaxOut + $clinicalTaxOut, 2),
            'payment_methods' => $byMethod,
        ];
    }

    public function createExpense(array $data, User $actor, ?string $attachmentPath = null): FinanceExpense
    {
        return DB::transaction(function () use ($data, $actor, $attachmentPath) {
            $tenantId = (int) $data['tenant_id'];
            if (! empty($data['idempotency_key'])) {
                $dup = FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenantId)
                    ->where('idempotency_key', $data['idempotency_key'])->first();
                if ($dup) {
                    return $dup;
                }
            }

            $amount = round((float) $data['amount'], 2);
            $tax = round((float) ($data['tax_amount'] ?? 0), 2);
            $total = round($amount + $tax, 2);
            $seq = FinanceExpense::withoutGlobalScopes()->withTrashed()->where('tenant_id', $tenantId)->count() + 1;
            $expNo = 'EXP-'.now()->format('ym').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $exp = FinanceExpense::create([
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'] ?? null,
                'expense_category_id' => $data['expense_category_id'] ?? null,
                'expense_account_id' => $data['expense_account_id'] ?? null,
                'expense_number' => $expNo,
                'department' => $data['department'] ?? null,
                'title' => $data['title'],
                'vendor_name' => $data['vendor_name'] ?? null,
                'expense_date' => $data['expense_date'],
                'amount' => $amount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'reference_number' => $data['reference_number'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'description' => $data['description'] ?? null,
                'attachment_path' => $attachmentPath,
                'status' => ($data['submit_now'] ?? false) ? 'submitted' : 'draft',
                'created_by' => $actor->id,
            ]);

            $this->auditLog->log('finance.expense_created', 'finance_expenses', "Created expense {$expNo} (₹{$total}).", $exp, null, null, $tenantId);

            return $exp;
        });
    }

    public function transitionExpense(FinanceExpense $expense, string $action, User $actor, ?string $reason = null): FinanceExpense
    {
        return DB::transaction(function () use ($expense, $action, $actor, $reason) {
            if ($action === 'submit') {
                if ($expense->status !== 'draft') {
                    throw ValidationException::withMessages(['status' => 'Only draft expenses can be submitted.']);
                }
                $expense->update(['status' => 'submitted']);
            } elseif ($action === 'approve') {
                if (! in_array($expense->status, ['draft', 'submitted'], true)) {
                    throw ValidationException::withMessages(['status' => 'Expense cannot be approved from current status.']);
                }
                $expense->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()]);
            } elseif ($action === 'reject') {
                if (! in_array($expense->status, ['draft', 'submitted'], true)) {
                    throw ValidationException::withMessages(['status' => 'Expense cannot be rejected from current status.']);
                }
                $expense->update(['status' => 'rejected', 'rejection_reason' => $reason ?? 'Rejected by reviewer.']);
            } elseif ($action === 'pay') {
                if ($expense->status !== 'approved') {
                    throw ValidationException::withMessages(['status' => 'Expense must be approved before payment & ledger posting.']);
                }
                $this->accounting->seedDefaultAccounts($expense->tenant_id);
                $expAcc = $expense->expense_account_id
                    ? \App\Modules\Finance\Models\ChartOfAccount::withoutGlobalScopes()->find($expense->expense_account_id)
                    : $this->accounting->accountByCode($expense->tenant_id, '5900');
                $payAccCode = $expense->payment_method === 'cash' ? '1010' : '1020';
                $payAcc = $this->accounting->accountByCode($expense->tenant_id, $payAccCode);

                $lines = [
                    ['account_id' => $expAcc->id, 'description' => $expense->title, 'debit' => (float) $expense->amount, 'credit' => 0],
                ];
                if ((float) $expense->tax_amount > 0) {
                    $inputGst = $this->accounting->accountByCode($expense->tenant_id, '1300');
                    $lines[] = ['account_id' => $inputGst->id, 'description' => "Input GST on {$expense->expense_number}", 'debit' => (float) $expense->tax_amount, 'credit' => 0];
                }
                $lines[] = ['account_id' => $payAcc->id, 'description' => "Paid via {$expense->payment_method}", 'debit' => 0, 'credit' => (float) $expense->total_amount];

                $je = $this->accounting->createEntry([
                    'tenant_id' => $expense->tenant_id,
                    'branch_id' => $expense->branch_id,
                    'entry_date' => now()->toDateString(),
                    'entry_type' => 'auto',
                    'source_type' => FinanceExpense::class,
                    'source_id' => $expense->id,
                    'narration' => "Expense payment {$expense->expense_number}: {$expense->title}",
                ], $lines, $actor, true);

                $expense->update([
                    'status' => 'paid',
                    'paid_by' => $actor->id,
                    'paid_at' => now(),
                    'journal_entry_id' => $je->id,
                ]);
            }

            $this->auditLog->log("finance.expense_{$action}", 'finance_expenses', "Expense {$expense->expense_number} action: {$action}.", $expense, null, null, $expense->tenant_id);

            return $expense->fresh();
        });
    }

    public function recordBankTransaction(array $data, User $actor): BankTransaction
    {
        $account = BankAccount::withoutGlobalScopes()->where('tenant_id', $data['tenant_id'])->findOrFail($data['bank_account_id']);

        $tx = BankTransaction::create([
            'tenant_id' => $account->tenant_id,
            'branch_id' => $data['branch_id'] ?? $account->branch_id,
            'bank_account_id' => $account->id,
            'transaction_date' => $data['transaction_date'],
            'type' => $data['type'],
            'amount' => round((float) $data['amount'], 2),
            'payment_method' => $data['payment_method'] ?? 'bank_transfer',
            'reference_number' => $data['reference_number'] ?? null,
            'description' => $data['description'],
            'recorded_by' => $actor->id,
        ]);

        $this->auditLog->log('finance.bank_tx_recorded', 'finance_banking', "Bank {$tx->type} of ₹{$tx->amount} on {$account->bank_name}.", $tx, null, null, $account->tenant_id);

        return $tx;
    }

    public function reconcileTransaction(BankTransaction $tx, User $actor, ?string $sourceType = null, ?int $sourceId = null): BankTransaction
    {
        $tx->update([
            'is_reconciled' => true,
            'matched_source_type' => $sourceType,
            'matched_source_id' => $sourceId,
            'reconciled_by' => $actor->id,
            'reconciled_at' => now(),
        ]);

        $this->auditLog->log('finance.bank_tx_reconciled', 'finance_banking', "Reconciled bank transaction #{$tx->id} ({$tx->reference_number}).", $tx, null, null, $tx->tenant_id);

        return $tx->fresh();
    }

    public function receivablesAgeing(int $tenantId): array
    {
        $buckets = ['current' => 0.0, '1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, 'over_90' => 0.0];
        $items = [];

        $assign = function (Carbon $date, float $due, string $party, string $ref, string $module) use (&$buckets, &$items) {
            $days = max(0, (int) $date->diffInDays(now()));
            $key = match (true) {
                $days === 0 => 'current',
                $days <= 30 => '1_30',
                $days <= 60 => '31_60',
                $days <= 90 => '61_90',
                default => 'over_90',
            };
            $buckets[$key] = round($buckets[$key] + $due, 2);
            $items[] = ['module' => $module, 'reference' => $ref, 'party' => $party, 'date' => $date, 'days_overdue' => $days, 'bucket' => $key, 'due' => round($due, 2)];
        };

        Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'completed')->where('due_amount', '>', 0)->get()
            ->each(fn ($s) => $assign($s->sale_date, (float) $s->due_amount, $s->customer_name ?: 'Walk-in Customer', $s->invoice_number, 'Pharmacy'));

        ClinicInvoice::withoutGlobalScopes()->with('patient')->where('tenant_id', $tenantId)->where('due_amount', '>', 0)->get()
            ->each(fn ($i) => $assign($i->invoice_date, (float) $i->due_amount, $i->patient?->full_name ?: 'Patient', $i->invoice_number, 'Clinic/Hospital/Lab'));

        return ['buckets' => $buckets, 'items' => collect($items)->sortByDesc('days_overdue')->values()];
    }

    public function payablesAgeing(int $tenantId): array
    {
        $buckets = ['current' => 0.0, '1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, 'over_90' => 0.0];
        $items = [];

        Purchase::withoutGlobalScopes()->with('supplier')->where('tenant_id', $tenantId)->where('status', 'confirmed')->where('due_amount', '>', 0)->get()
            ->each(function ($p) use (&$buckets, &$items) {
                $days = max(0, (int) $p->invoice_date->diffInDays(now()));
                $key = match (true) {
                    $days === 0 => 'current',
                    $days <= 30 => '1_30',
                    $days <= 60 => '31_60',
                    $days <= 90 => '61_90',
                    default => 'over_90',
                };
                $buckets[$key] = round($buckets[$key] + (float) $p->due_amount, 2);
                $items[] = [
                    'reference' => $p->purchase_number,
                    'supplier' => $p->supplier?->name ?: 'Supplier',
                    'date' => $p->invoice_date,
                    'days_overdue' => $days,
                    'bucket' => $key,
                    'due' => round((float) $p->due_amount, 2),
                ];
            });

        return ['buckets' => $buckets, 'items' => collect($items)->sortByDesc('days_overdue')->values()];
    }

    public function gstSummary(int $tenantId, string $from, string $to): array
    {
        $sales = Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'completed')
            ->whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)->get();
        $clinic = ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->get();
        $purchases = Purchase::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'confirmed')
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->get();
        $expenses = FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereIn('status', ['approved', 'paid'])
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->get();

        $taxableSales = round((float) $sales->sum(fn ($s) => (float) $s->grand_total - (float) $s->tax_amount)
            + (float) $clinic->where('tax_amount', '>', 0)->sum(fn ($c) => (float) $c->grand_total - (float) $c->tax_amount), 2);
        $exemptSales = round((float) $clinic->where('tax_amount', '==', 0)->sum('grand_total'), 2);
        $outputGst = round((float) $sales->sum('tax_amount') + (float) $clinic->sum('tax_amount'), 2);

        $inputPurchases = round((float) $purchases->sum('tax_amount'), 2);
        $inputExpenses = round((float) $expenses->sum('tax_amount'), 2);
        $inputGst = round($inputPurchases + $inputExpenses, 2);

        return [
            'taxable_sales' => $taxableSales,
            'exempt_sales' => $exemptSales,
            'output_gst' => $outputGst,
            'cgst_output' => round($outputGst / 2, 2),
            'sgst_output' => round($outputGst / 2, 2),
            'input_gst' => $inputGst,
            'cgst_input' => round($inputGst / 2, 2),
            'sgst_input' => round($inputGst / 2, 2),
            'net_tax_liability' => round($outputGst - $inputGst, 2),
        ];
    }

    /**
     * Synchronizes completed Pharmacy sales, confirmed Purchases, and Clinic/Lab invoices
     * into the double-entry journal ledger idempotently (no duplicate posting).
     */
    public function syncModuleTransactionsToLedger(int $tenantId, User $actor): int
    {
        $this->accounting->seedDefaultAccounts($tenantId);
        $posted = 0;

        $cash = $this->accounting->accountByCode($tenantId, '1010');
        $ar = $this->accounting->accountByCode($tenantId, '1100');
        $inv = $this->accounting->accountByCode($tenantId, '1200');
        $inputGst = $this->accounting->accountByCode($tenantId, '1300');
        $ap = $this->accounting->accountByCode($tenantId, '2010');
        $outputGst = $this->accounting->accountByCode($tenantId, '2100');
        $phRev = $this->accounting->accountByCode($tenantId, '4010');
        $clRev = $this->accounting->accountByCode($tenantId, '4020');
        $lbRev = $this->accounting->accountByCode($tenantId, '4040');
        $cogs = $this->accounting->accountByCode($tenantId, '5010');

        // 1. Pharmacy Sales
        $sales = Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'completed')->get();
        foreach ($sales as $s) {
            if (\App\Modules\Finance\Models\JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('source_type', Sale::class)->where('source_id', $s->id)->exists()) {
                continue;
            }
            $paid = round((float) $s->paid_amount, 2);
            $due = round(max(0, (float) $s->grand_total - $paid), 2);
            $tax = round((float) $s->tax_amount, 2);
            $netSale = round((float) $s->grand_total - $tax, 2);
            $lines = [];
            if ($paid > 0) {
                $lines[] = ['account_id' => $cash->id, 'description' => "Receipt {$s->invoice_number}", 'debit' => $paid, 'credit' => 0];
            }
            if ($due > 0) {
                $lines[] = ['account_id' => $ar->id, 'description' => "Receivable {$s->invoice_number}", 'debit' => $due, 'credit' => 0];
            }
            $lines[] = ['account_id' => $phRev->id, 'description' => "Pharmacy sale {$s->invoice_number}", 'debit' => 0, 'credit' => $netSale];
            if ($tax > 0) {
                $lines[] = ['account_id' => $outputGst->id, 'description' => "Output GST {$s->invoice_number}", 'debit' => 0, 'credit' => $tax];
            }
            if ((float) $s->cost_total > 0) {
                $lines[] = ['account_id' => $cogs->id, 'description' => "COGS {$s->invoice_number}", 'debit' => (float) $s->cost_total, 'credit' => 0];
                $lines[] = ['account_id' => $inv->id, 'description' => "Inventory out {$s->invoice_number}", 'debit' => 0, 'credit' => (float) $s->cost_total];
            }
            $this->accounting->createEntry([
                'tenant_id' => $tenantId, 'branch_id' => $s->branch_id,
                'entry_date' => $s->sale_date->toDateString(), 'entry_type' => 'auto',
                'source_type' => Sale::class, 'source_id' => $s->id,
                'narration' => "Auto-post Pharmacy Sale {$s->invoice_number}",
            ], $lines, $actor, true);
            $posted++;
        }

        // 2. Confirmed Pharmacy Purchases
        $purchases = Purchase::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'confirmed')->get();
        foreach ($purchases as $p) {
            if (\App\Modules\Finance\Models\JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('source_type', Purchase::class)->where('source_id', $p->id)->exists()) {
                continue;
            }
            $netPur = round((float) $p->grand_total - (float) $p->tax_amount, 2);
            $lines = [
                ['account_id' => $inv->id, 'description' => "Purchase {$p->purchase_number}", 'debit' => $netPur, 'credit' => 0],
            ];
            if ((float) $p->tax_amount > 0) {
                $lines[] = ['account_id' => $inputGst->id, 'description' => "Input GST {$p->purchase_number}", 'debit' => (float) $p->tax_amount, 'credit' => 0];
            }
            if ((float) $p->paid_amount > 0) {
                $lines[] = ['account_id' => $cash->id, 'description' => "Paid {$p->purchase_number}", 'debit' => 0, 'credit' => (float) $p->paid_amount];
            }
            if ((float) $p->due_amount > 0) {
                $lines[] = ['account_id' => $ap->id, 'description' => "Payable {$p->purchase_number}", 'debit' => 0, 'credit' => (float) $p->due_amount];
            }
            $this->accounting->createEntry([
                'tenant_id' => $tenantId, 'branch_id' => $p->branch_id,
                'entry_date' => $p->invoice_date->toDateString(), 'entry_type' => 'auto',
                'source_type' => Purchase::class, 'source_id' => $p->id,
                'narration' => "Auto-post Pharmacy Purchase {$p->purchase_number}",
            ], $lines, $actor, true);
            $posted++;
        }

        // 3. Clinic / Hospital / Laboratory Invoices
        $labInvoiceIds = LaboratoryOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)->whereNotNull('invoice_id')->pluck('invoice_id')->all();
        $invoices = ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        foreach ($invoices as $i) {
            if (\App\Modules\Finance\Models\JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('source_type', ClinicInvoice::class)->where('source_id', $i->id)->exists()) {
                continue;
            }
            $isLab = in_array($i->id, $labInvoiceIds, true);
            $revAcc = $isLab ? $lbRev : $clRev;
            $net = round((float) $i->grand_total - (float) $i->tax_amount, 2);
            $lines = [];
            if ((float) $i->paid_amount > 0) {
                $lines[] = ['account_id' => $cash->id, 'description' => "Receipt {$i->invoice_number}", 'debit' => (float) $i->paid_amount, 'credit' => 0];
            }
            if ((float) $i->due_amount > 0) {
                $lines[] = ['account_id' => $ar->id, 'description' => "Receivable {$i->invoice_number}", 'debit' => (float) $i->due_amount, 'credit' => 0];
            }
            $lines[] = ['account_id' => $revAcc->id, 'description' => ($isLab ? 'Lab' : 'Clinical')." invoice {$i->invoice_number}", 'debit' => 0, 'credit' => $net];
            if ((float) $i->tax_amount > 0) {
                $lines[] = ['account_id' => $outputGst->id, 'description' => "Output GST {$i->invoice_number}", 'debit' => 0, 'credit' => (float) $i->tax_amount];
            }
            $this->accounting->createEntry([
                'tenant_id' => $tenantId, 'branch_id' => $i->branch_id,
                'entry_date' => $i->invoice_date->toDateString(), 'entry_type' => 'auto',
                'source_type' => ClinicInvoice::class, 'source_id' => $i->id,
                'narration' => 'Auto-post '.($isLab ? 'Laboratory' : 'Clinical')." Invoice {$i->invoice_number}",
            ], $lines, $actor, true);
            $posted++;
        }

        return $posted;
    }
}
