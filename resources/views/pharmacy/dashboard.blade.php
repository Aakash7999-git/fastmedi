@extends('layouts.app')
@section('title', 'Pharmacy Dashboard')
@section('header', 'Medical Store / Pharmacy Dashboard')

@section('content')
<div class="space-y-6 animate-fade-up">
    <!-- Hero Action Strip with Real Pharmacy Photography -->
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 text-white shadow-sm">
        <img src="{{ asset('images/pharmacy-banner.jpg') }}" alt="Pharmacy medication inventory"
            class="absolute inset-0 h-full w-full object-cover opacity-20">
        <div class="relative px-6 py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-teal-300">{{ $tenant->code }} &bull; Live Pharmacy Operations</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight">{{ $tenant->name }}</h2>
                <p class="mt-1 text-xs text-slate-200">FEFO expiry enforcement active &bull; Period: {{ $fromDate }} to {{ $toDate }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" class="flex items-center gap-2 bg-white/10 backdrop-blur-xs p-1.5 rounded-xl border border-white/15">
                    <input type="date" name="from" value="{{ $fromDate }}" class="rounded-lg bg-white px-2.5 py-1.5 text-xs text-slate-900">
                    <input type="date" name="to" value="{{ $toDate }}" class="rounded-lg bg-white px-2.5 py-1.5 text-xs text-slate-900">
                    <button type="submit" class="rounded-lg bg-teal-500 hover:bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white">Apply</button>
                </form>
                <a href="{{ route('pharmacy.pos.index') }}" class="btn-primary py-2 text-xs">Open POS Billing</a>
                <a href="{{ route('pharmacy.dashboard.export', ['from' => $fromDate, 'to' => $toDate]) }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">Export CSV</a>
            </div>
        </div>
    </div>

    <!-- Core Sales & Profit KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Sales (Period)" :value="'₹'.number_format($kpis['today_sales'], 2)" :hint="$kpis['today_invoices'].' invoice(s)'" icon="receipt" tone="teal" />
        <x-stat-card label="Purchases (Period)" :value="'₹'.number_format($kpis['today_purchases'], 2)" hint="Confirmed receipts" icon="document" tone="sky" />
        <x-stat-card label="Gross Profit" :value="'₹'.number_format($kpis['gross_profit'], 2)" :hint="'Net: ₹'.number_format($kpis['net_profit'], 2)" icon="activity" tone="emerald" />
        <x-stat-card label="Stock Valuation" :value="'₹'.number_format($kpis['stock_valuation'], 0)" :hint="$kpis['total_stock_units'].' sellable units'" icon="layers" tone="indigo" />
    </div>

    <!-- Alerts & Receivables KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Low Stock Items" :value="$kpis['low_stock_count']" :hint="$kpis['total_medicines'].' active medicines'" icon="pill" tone="amber" />
        <x-stat-card label="Near Expiry" :value="$kpis['near_expiry_count']" :hint="'Within '.$nearExpiryDays.' days'" icon="bell" tone="amber" />
        <x-stat-card label="Expired Batches" :value="$kpis['expired_count']" hint="Blocked from billing" icon="shield" tone="rose" />
        <x-stat-card label="Customer / Supplier Due" :value="'₹'.number_format($kpis['customer_outstanding'], 0)" :hint="'Supplier payable: ₹'.number_format($kpis['supplier_outstanding'], 0)" icon="card" tone="cyan" />
    </div>

    <!-- Chart + Top Medicines -->
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card-surface p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Monthly Sales vs. Purchases</h3>
                    <p class="text-xs text-slate-500">Live 6-month trend from confirmed invoices</p>
                </div>
            </div>
            <div class="h-64"><canvas id="pharmacyTrendChart"></canvas></div>
        </div>

        <div class="card-surface p-5">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Top-Selling Medicines</h3>
            <div class="space-y-3">
                @forelse($topMedicines as $top)
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 last:border-0">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $top->medicine_name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $top->total_qty }} unit(s) sold</p>
                        </div>
                        <span class="text-xs font-bold text-teal-700 shrink-0">₹{{ number_format((float) $top->total_sales, 0) }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-8 text-center">No sales recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Bottom Tables -->
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="card-surface overflow-hidden lg:col-span-7">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Recent Transactions</h3>
                <a href="{{ route('pharmacy.sales.index') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">All invoices &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead><tr><th class="table-th">Invoice</th><th class="table-th">Customer</th><th class="table-th">Amount</th><th class="table-th">Status</th></tr></thead>
                    <tbody>
                        @forelse($recentSales as $sale)
                            <tr class="hover:bg-slate-50/70">
                                <td class="table-td"><a href="{{ route('pharmacy.sales.invoice', $sale) }}" class="font-mono text-xs font-semibold text-teal-700 hover:underline">{{ $sale->invoice_number }}</a></td>
                                <td class="table-td text-xs">{{ $sale->customer_name }}</td>
                                <td class="table-td text-xs font-bold">₹{{ number_format((float) $sale->grand_total, 2) }}</td>
                                <td class="table-td"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700 uppercase">{{ $sale->payment_status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-td py-8 text-center text-slate-400">No invoices yet. Start billing in POS!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-surface p-5 lg:col-span-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-slate-900">Low Stock Watchlist</h3>
                <a href="{{ route('pharmacy.expiry.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Expiry alerts &rarr;</a>
            </div>
            <div class="space-y-2.5">
                @forelse($lowStockMedicines as $med)
                    <div class="flex items-center justify-between rounded-xl bg-amber-50/60 border border-amber-200/60 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $med->name }}</p>
                            <p class="text-[11px] text-amber-700">Threshold: {{ $med->low_stock_threshold }}</p>
                        </div>
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ (int) ($med->sellable_stock ?? 0) }} left</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-8 text-center">All medicines are adequately stocked.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = @json($charts);
    if (!window.Chart) return;
    new window.Chart(document.getElementById('pharmacyTrendChart'), {
        type: 'bar',
        data: {
            labels: data.monthLabels,
            datasets: [
                { label: 'Sales (₹)', data: data.salesTrend, backgroundColor: 'rgba(13, 148, 136, 0.85)', borderRadius: 7 },
                { label: 'Purchases (₹)', data: data.purchaseTrend, backgroundColor: 'rgba(2, 132, 199, 0.72)', borderRadius: 7 },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } } }
        }
    });
});
</script>
@endpush
