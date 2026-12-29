<?php

namespace App\Modules\Finance\Services;

use App\Models\Branch;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\SaleItem;
use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\PatientAdmission;
use App\Modules\Laboratory\Models\LaboratoryInventoryItem;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratorySample;
use App\Modules\Finance\Models\FinanceExpense;
use App\Models\Pharmacy\Expense;
use Illuminate\Support\Facades\DB;

/**
 * Cross-module real-data Business Analytics service.
 * Aggregates actual Pharmacy, Clinic, Hospital, and Laboratory records strictly per tenant.
 */
class BusinessAnalyticsService
{
    public function summary(int $tenantId, string $from, string $to, ?int $branchId = null): array
    {
        return [
            'pharmacy' => $this->pharmacyMetrics($tenantId, $from, $to, $branchId),
            'clinic' => $this->clinicMetrics($tenantId, $from, $to, $branchId),
            'hospital' => $this->hospitalMetrics($tenantId, $from, $to, $branchId),
            'laboratory' => $this->laboratoryMetrics($tenantId, $from, $to, $branchId),
            'branches' => $this->branchComparison($tenantId, $from, $to),
            'monthly_trend' => $this->monthlyTrend($tenantId, $branchId),
        ];
    }

    public function pharmacyMetrics(int $tenantId, string $from, string $to, ?int $branchId = null): array
    {
        $salesQ = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $salesTotal = (float) (clone $salesQ)->sum('grand_total');
        $taxTotal = (float) (clone $salesQ)->sum('tax_amount');
        $costTotal = (float) (clone $salesQ)->sum('cost_total');
        $grossProfit = round($salesTotal - $taxTotal - $costTotal, 2);

        $purchaseTotal = (float) Purchase::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)->where('status', 'confirmed')
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('grand_total');

        $activeStockVal = (float) MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('SUM(available_quantity * purchase_price) as val')->value('val');

        $expiredLossVal = (float) MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('SUM(available_quantity * purchase_price) as val')->value('val');

        $topMedicines = SaleItem::withoutGlobalScopes()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.tenant_id', $tenantId)->where('sales.status', 'completed')
            ->whereDate('sales.sale_date', '>=', $from)->whereDate('sales.sale_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('sales.branch_id', $branchId))
            ->selectRaw('sale_items.medicine_name, SUM(sale_items.quantity) as qty, SUM(sale_items.line_total) as rev')
            ->groupBy('sale_items.medicine_name')
            ->orderByDesc('rev')->take(6)->get();

        return [
            'sales' => round($salesTotal, 2),
            'purchases' => round($purchaseTotal, 2),
            'gross_profit' => $grossProfit,
            'margin_pct' => ($salesTotal - $taxTotal) > 0 ? round(($grossProfit / ($salesTotal - $taxTotal)) * 100, 1) : 0.0,
            'stock_valuation' => round($activeStockVal, 2),
            'expiry_loss_value' => round($expiredLossVal, 2),
            'top_medicines' => $topMedicines,
        ];
    }

    public function clinicMetrics(int $tenantId, string $from, string $to, ?int $branchId = null): array
    {
        $appts = Appointment::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('appointment_date', '>=', $from)->whereDate('appointment_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $total = (clone $appts)->count();
        $cancelled = (clone $appts)->where('status', 'cancelled')->count();
        $completed = (clone $appts)->where('status', 'completed')->count();

        $doctorRevenue = ClinicInvoice::withoutGlobalScopes()
            ->join('doctors', 'doctors.id', '=', 'clinic_invoices.doctor_id')
            ->where('clinic_invoices.tenant_id', $tenantId)
            ->whereDate('clinic_invoices.invoice_date', '>=', $from)->whereDate('clinic_invoices.invoice_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('clinic_invoices.branch_id', $branchId))
            ->selectRaw('doctors.name as doctor_name, COUNT(clinic_invoices.id) as invoices, SUM(clinic_invoices.grand_total) as revenue')
            ->groupBy('doctors.name')->orderByDesc('revenue')->take(6)->get();

        return [
            'appointments_total' => $total,
            'appointments_completed' => $completed,
            'appointments_cancelled' => $cancelled,
            'cancellation_rate' => $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0,
            'doctor_revenue' => $doctorRevenue,
        ];
    }

    public function hospitalMetrics(int $tenantId, string $from, string $to, ?int $branchId = null): array
    {
        $totalBeds = HospitalBed::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $occupiedBeds = HospitalBed::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->where('status', 'occupied')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $admissions = PatientAdmission::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('admitted_at', '>=', $from)->whereDate('admitted_at', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();

        return [
            'total_beds' => $totalBeds,
            'occupied_beds' => $occupiedBeds,
            'occupancy_pct' => $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) : 0.0,
            'admissions_period' => $admissions,
        ];
    }

    public function laboratoryMetrics(int $tenantId, string $from, string $to, ?int $branchId = null): array
    {
        $orders = LaboratoryOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('order_date', '>=', $from)->whereDate('order_date', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $totalOrders = (clone $orders)->count();
        $revenue = (float) (clone $orders)->sum('grand_total');

        $samples = LaboratorySample::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $totalSamples = (clone $samples)->count();
        $rejectedSamples = (clone $samples)->where('status', 'rejected')->count();

        $labStockVal = (float) LaboratoryInventoryItem::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('SUM(quantity * unit_cost) as val')->value('val');

        return [
            'orders_count' => $totalOrders,
            'orders_revenue' => round($revenue, 2),
            'samples_total' => $totalSamples,
            'samples_rejected' => $rejectedSamples,
            'rejection_rate' => $totalSamples > 0 ? round(($rejectedSamples / $totalSamples) * 100, 1) : 0.0,
            'consumables_valuation' => round($labStockVal, 2),
        ];
    }

    public function branchComparison(int $tenantId, string $from, string $to): array
    {
        $branches = Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->orderBy('name')->get();
        $rows = [];
        foreach ($branches as $b) {
            $phRev = (float) Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('branch_id', $b->id)
                ->where('status', 'completed')->whereDate('sale_date', '>=', $from)->whereDate('sale_date', '<=', $to)->sum('grand_total');
            $clRev = (float) ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('branch_id', $b->id)
                ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->sum('grand_total');
            $exp1 = (float) Expense::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('branch_id', $b->id)
                ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('amount');
            $exp2 = (float) FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('branch_id', $b->id)
                ->whereIn('status', ['approved', 'paid'])->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('total_amount');

            $rev = round($phRev + $clRev, 2);
            $exp = round($exp1 + $exp2, 2);
            $rows[] = [
                'branch_id' => $b->id,
                'branch_name' => $b->name,
                'code' => $b->code,
                'revenue' => $rev,
                'expenses' => $exp,
                'net' => round($rev - $exp, 2),
            ];
        }

        return $rows;
    }

    public function monthlyTrend(int $tenantId, ?int $branchId = null): array
    {
        $labels = [];
        $revenues = [];
        $expenses = [];

        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();
            $labels[] = $m->format('M Y');

            $r1 = (float) Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'completed')
                ->whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('grand_total');
            $r2 = (float) ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)
                ->whereDate('invoice_date', '>=', $start)->whereDate('invoice_date', '<=', $end)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('grand_total');
            $e1 = (float) Expense::withoutGlobalScopes()->where('tenant_id', $tenantId)
                ->whereDate('expense_date', '>=', $start)->whereDate('expense_date', '<=', $end)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('amount');
            $e2 = (float) FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenantId)
                ->whereIn('status', ['approved', 'paid'])
                ->whereDate('expense_date', '>=', $start)->whereDate('expense_date', '<=', $end)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('total_amount');

            $revenues[] = round($r1 + $r2, 2);
            $expenses[] = round($e1 + $e2, 2);
        }

        return compact('labels', 'revenues', 'expenses');
    }
}
