<?php

namespace App\Services\Pharmacy;

use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Expense;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\SaleItem;
use App\Models\Pharmacy\Supplier;
use Illuminate\Support\Facades\DB;

class PharmacyReportService
{
    public function dashboardMetrics(int $tenantId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $from = $fromDate ?? now()->toDateString();
        $to = $toDate ?? now()->toDateString();
        $settings = PharmacySetting::forTenant($tenantId);

        $salesQuery = Sale::query()
            ->whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->where('status', '!=', 'cancelled');
        $todaySales = (float) (clone $salesQuery)->sum('grand_total');
        $todayTax = (float) (clone $salesQuery)->sum('tax_amount');
        $todayCost = (float) (clone $salesQuery)->sum('cost_total');
        $todayInvoices = (int) (clone $salesQuery)->count();
        $grossProfit = round($todaySales - $todayTax - $todayCost, 2);

        $todayPurchases = (float) Purchase::query()
            ->whereDate('invoice_date', '>=', $from)
            ->whereDate('invoice_date', '<=', $to)
            ->where('status', 'confirmed')
            ->sum('grand_total');

        $expensesTotal = (float) Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->sum('amount');

        $totalMedicines = Medicine::where('is_active', true)->count();
        $totalStockUnits = (int) MedicineBatch::where('status', 'active')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->sum('available_quantity');

        $stockValuation = (float) MedicineBatch::where('status', 'active')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->select(DB::raw('COALESCE(SUM(available_quantity * purchase_price), 0) as val'))
            ->value('val');

        $nearExpiryCount = MedicineBatch::where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereDate('expiry_date', '<=', now()->addDays($settings->near_expiry_days)->toDateString())
            ->count();

        $expiredCount = MedicineBatch::where(function ($q) {
            $q->where('status', 'expired')->orWhereDate('expiry_date', '<', now()->toDateString());
        })->where('available_quantity', '>', 0)->count();

        $lowStockMedicines = Medicine::where('is_active', true)
            ->withSum(['batches as sellable_stock' => function ($q) {
                $q->where('status', 'active')->whereDate('expiry_date', '>=', now()->toDateString());
            }], 'available_quantity')
            ->get()
            ->filter(fn (Medicine $m) => (int) ($m->sellable_stock ?? 0) <= $m->low_stock_threshold);

        $pendingCustomerPayments = (float) Customer::sum('current_balance');
        $supplierOutstanding = (float) Supplier::sum('current_balance');

        // 6-month trend for Chart.js
        $monthLabels = [];
        $salesTrend = [];
        $purchaseTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth()->toDateString();
            $end = now()->subMonths($i)->endOfMonth()->toDateString();
            $monthLabels[] = now()->subMonths($i)->format('M Y');
            $salesTrend[] = (float) Sale::whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end)->where('status', '!=', 'cancelled')->sum('grand_total');
            $purchaseTrend[] = (float) Purchase::whereDate('invoice_date', '>=', $start)->whereDate('invoice_date', '<=', $end)->where('status', 'confirmed')->sum('grand_total');
        }

        $topMedicines = SaleItem::whereHas('sale', fn ($q) => $q->where('tenant_id', $tenantId)->where('status', '!=', 'cancelled'))
            ->select('medicine_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(line_total) as total_sales'))
            ->groupBy('medicine_name')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        $recentSales = Sale::with('customer')->latest()->take(8)->get();

        return [
            'kpis' => [
                'today_sales' => $todaySales,
                'today_purchases' => $todayPurchases,
                'gross_profit' => $grossProfit,
                'net_profit' => round($grossProfit - $expensesTotal, 2),
                'expenses' => $expensesTotal,
                'total_medicines' => $totalMedicines,
                'total_stock_units' => $totalStockUnits,
                'stock_valuation' => round($stockValuation, 2),
                'low_stock_count' => $lowStockMedicines->count(),
                'near_expiry_count' => $nearExpiryCount,
                'expired_count' => $expiredCount,
                'today_invoices' => $todayInvoices,
                'customer_outstanding' => $pendingCustomerPayments,
                'supplier_outstanding' => $supplierOutstanding,
            ],
            'charts' => [
                'monthLabels' => $monthLabels,
                'salesTrend' => $salesTrend,
                'purchaseTrend' => $purchaseTrend,
            ],
            'lowStockMedicines' => $lowStockMedicines->take(6),
            'topMedicines' => $topMedicines,
            'recentSales' => $recentSales,
            'nearExpiryDays' => $settings->near_expiry_days,
        ];
    }

    public function gstSummary(int $tenantId, string $fromDate, string $toDate): \Illuminate\Support\Collection
    {
        return SaleItem::whereHas('sale', fn ($q) => $q
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('sale_date', '>=', $fromDate)
            ->whereDate('sale_date', '<=', $toDate))
            ->select(
                'gst_rate',
                DB::raw('SUM(line_total - tax_amount) as taxable_value'),
                DB::raw('SUM(tax_amount) as total_gst'),
                DB::raw('SUM(line_total) as invoice_value')
            )
            ->groupBy('gst_rate')
            ->orderBy('gst_rate')
            ->get();
    }
}
