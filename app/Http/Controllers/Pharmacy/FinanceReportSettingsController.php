<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Pharmacy\CashRegister;
use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Expense;
use App\Models\Pharmacy\ExpenseCategory;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\Supplier;
use App\Services\Audit\AuditLogService;
use App\Services\Pharmacy\CsvExportService;
use App\Services\Pharmacy\PharmacyReportService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportSettingsController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PharmacyReportService $reports,
        protected AuditLogService $auditLog,
    ) {}

    public function finance(Request $request): View
    {
        $tenant = $this->tenantContext->get();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $metrics = $this->reports->dashboardMetrics($tenant->id, $from, $to);
        $expenses = Expense::with(['category', 'branch'])->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->latest('expense_date')->paginate(15);
        $categories = ExpenseCategory::orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $registers = CashRegister::with(['branch', 'opener', 'closer'])->latest('opened_at')->take(10)->get();
        $openRegister = CashRegister::where('status', 'open')->latest('opened_at')->first();

        return view('pharmacy.finance.index', compact('metrics', 'expenses', 'categories', 'branches', 'registers', 'openRegister', 'from', 'to'));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,upi,card,bank_transfer'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $data['recorded_by'] = $request->user()->id;
        Expense::create($data);

        return back()->with('status', 'Expense recorded.');
    }

    public function storeExpenseCategory(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        ExpenseCategory::firstOrCreate(['tenant_id' => $tenant->id, 'name' => trim($data['name'])]);

        return back()->with('status', 'Expense category added.');
    }

    public function openRegister(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
        ]);

        CashRegister::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $data['branch_id'],
            'opened_by' => $request->user()->id,
            'opened_at' => now(),
            'opening_balance' => $data['opening_balance'],
            'expected_cash' => $data['opening_balance'],
            'status' => 'open',
        ]);

        return back()->with('status', 'Cash register opened.');
    }

    public function closeRegister(Request $request, CashRegister $register): RedirectResponse
    {
        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $closing = (float) $data['closing_cash'];
        $variance = round($closing - (float) $register->expected_cash, 2);

        $register->update([
            'closed_by' => $request->user()->id,
            'closed_at' => now(),
            'closing_cash' => $closing,
            'variance' => $variance,
            'status' => 'closed',
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('status', "Cash register closed (variance: ₹{$variance}).");
    }

    public function reports(Request $request): View
    {
        $tenant = $this->tenantContext->get();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $metrics = $this->reports->dashboardMetrics($tenant->id, $from, $to);
        $gstSlabs = $this->reports->gstSummary($tenant->id, $from, $to);

        return view('pharmacy.reports.index', compact('metrics', 'gstSlabs', 'from', 'to'));
    }

    public function exportReport(Request $request, string $type, CsvExportService $csv): StreamedResponse
    {
        $tenant = $this->tenantContext->get();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return match ($type) {
            'sales' => $csv->stream("sales-{$from}-to-{$to}.csv", ['Invoice', 'Date', 'Customer', 'Subtotal', 'Discount', 'GST', 'Grand Total', 'Paid', 'Due', 'Status'],
                Sale::whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)->get()->map(fn (Sale $s) => [
                    $s->invoice_number, $s->sale_date->toDateString(), $s->customer_name,
                    $s->subtotal, $s->discount_amount, $s->tax_amount, $s->grand_total,
                    $s->paid_amount, $s->due_amount, $s->status,
                ])),
            'purchases' => $csv->stream("purchases-{$from}-to-{$to}.csv", ['Purchase #', 'Supplier Inv', 'Supplier', 'Date', 'Subtotal', 'Tax', 'Grand Total', 'Due', 'Status'],
                Purchase::with('supplier')->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->get()->map(fn (Purchase $p) => [
                    $p->purchase_number, $p->supplier_invoice_number, $p->supplier?->name,
                    $p->invoice_date->toDateString(), $p->subtotal, $p->tax_amount,
                    $p->grand_total, $p->due_amount, $p->status,
                ])),
            'expiry' => $csv->stream('expiry-report.csv', ['Medicine', 'Batch', 'Branch', 'Expiry Date', 'Available Qty', 'MRP', 'Purchase Value', 'Status'],
                MedicineBatch::with(['medicine', 'branch'])->where('available_quantity', '>', 0)->orderBy('expiry_date')->get()->map(fn (MedicineBatch $b) => [
                    $b->medicine?->name, $b->batch_number, $b->branch?->name,
                    $b->expiry_date->toDateString(), $b->available_quantity, $b->mrp,
                    round($b->available_quantity * (float) $b->purchase_price, 2), $b->status,
                ])),
            'gst' => $csv->stream("gst-report-{$from}-to-{$to}.csv", ['GST Slab %', 'Taxable Value', 'Total GST', 'Invoice Value'],
                $this->reports->gstSummary($tenant->id, $from, $to)->map(fn ($r) => [
                    $r->gst_rate, round((float) $r->taxable_value, 2), round((float) $r->total_gst, 2), round((float) $r->invoice_value, 2),
                ])),
            'suppliers' => $csv->stream('suppliers-outstanding.csv', ['Supplier', 'Mobile', 'GSTIN', 'Outstanding Payable'],
                Supplier::orderBy('name')->get()->map(fn (Supplier $s) => [$s->name, $s->mobile, $s->gstin, $s->current_balance])),
            'customers' => $csv->stream('customers-outstanding.csv', ['Customer', 'Mobile', 'Loyalty Points', 'Outstanding Receivable'],
                Customer::orderBy('name')->get()->map(fn (Customer $c) => [$c->name, $c->mobile, $c->loyalty_points, $c->current_balance])),
            default => abort(404, 'Unknown report type.'),
        };
    }

    public function settings(): View
    {
        $tenant = $this->tenantContext->get();
        $settings = PharmacySetting::forTenant($tenant->id);

        return view('pharmacy.settings.index', compact('tenant', 'settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $settings = PharmacySetting::forTenant($tenant->id);

        $data = $request->validate([
            'drug_license_number' => ['nullable', 'string', 'max:100'],
            'pharmacist_name' => ['nullable', 'string', 'max:120'],
            'pharmacist_reg_number' => ['nullable', 'string', 'max:100'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'next_invoice_number' => ['required', 'integer', 'min:1'],
            'default_print_format' => ['required', 'in:a4,thermal'],
            'near_expiry_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_low_stock_threshold' => ['required', 'integer', 'min:0'],
            'loyalty_points_per_100' => ['required', 'numeric', 'min:0', 'max:50'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
        ]);

        $data['prices_include_gst'] = $request->boolean('prices_include_gst');
        $data['allow_negative_stock'] = $request->boolean('allow_negative_stock');
        $data['require_rx_for_schedule_h'] = $request->boolean('require_rx_for_schedule_h');
        $data['loyalty_enabled'] = $request->boolean('loyalty_enabled');
        $data['whatsapp_alerts_enabled'] = $request->boolean('whatsapp_alerts_enabled');
        $data['low_stock_alerts_enabled'] = $request->boolean('low_stock_alerts_enabled');
        $data['expiry_alerts_enabled'] = $request->boolean('expiry_alerts_enabled');

        $settings->update($data);
        $this->auditLog->log('pharmacy.settings_updated', 'pharmacy_settings', 'Updated pharmacy configuration.', $settings);

        return back()->with('status', 'Pharmacy settings saved successfully.');
    }
}
