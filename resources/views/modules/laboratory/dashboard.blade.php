@extends('layouts.app')
@section('title', 'Laboratory Dashboard')
@section('header', 'Pathology & Diagnostic Lab Dashboard')

@section('content')
<div class="space-y-6 animate-fade-up">
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 text-white shadow-sm">
        <img src="{{ asset('images/lab-banner.jpg') }}" alt="Pathology laboratory diagnostics" class="absolute inset-0 h-full w-full object-cover opacity-25">
        <div class="relative px-6 py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-cyan-300">{{ $tenant->code }} &bull; Diagnostic Operations</p>
                <h2 class="mt-1 text-2xl font-bold">{{ $tenant->name }}</h2>
                <p class="mt-1 text-xs text-slate-200">Traceable sample lifecycle, critical value escalation &amp; pathologist approval.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('laboratory.orders.index') }}" class="btn-primary py-2 text-xs">Book Test / Order</a>
                <a href="{{ route('laboratory.technician.index') }}" class="btn-sky py-2 text-xs">Technician Panel</a>
                <a href="{{ route('laboratory.approvals.index') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">Approvals</a>
                <a href="{{ route('laboratory.orders.export') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">Export CSV</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Bookings (Period)" :value="$kpis['today_bookings']" :hint="$kpis['patients'].' registered patients'" icon="document" tone="cyan" />
        <x-stat-card label="Samples Pending / Processing" :value="$kpis['samples_pending'].' / '.$kpis['samples_processing']" :hint="$kpis['samples_collected'].' collected'" icon="beaker" tone="sky" />
        <x-stat-card label="Approvals / Released" :value="$kpis['pending_approvals'].' / '.$kpis['reports_released']" :hint="$kpis['critical_alerts'].' critical alert(s)'" icon="shield" :tone="$kpis['critical_alerts'] > 0 ? 'rose' : 'emerald'" />
        <x-stat-card label="Revenue (Period)" :value="'₹'.number_format($kpis['revenue'], 2)" :hint="'Due: ₹'.number_format($kpis['pending_payments'], 0)" icon="receipt" tone="teal" />
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card-surface p-5 lg:col-span-2">
            <h3 class="text-sm font-bold text-slate-900 mb-3">6-Month Lab Volume &amp; Revenue</h3>
            <div class="h-64"><canvas id="labTrendChart"></canvas></div>
        </div>
        <div class="card-surface p-5">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Sample Status Breakdown</h3>
            <div class="space-y-2 text-xs">
                @forelse($sampleBreakdown as $st => $cnt)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 border border-slate-100">
                        <span class="capitalize font-medium text-slate-700">{{ str_replace('_', ' ', $st) }}</span>
                        <span class="font-bold text-slate-900">{{ $cnt }}</span>
                    </div>
                @empty
                    <p class="text-slate-400 py-8 text-center">No samples tracked yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Recent Diagnostic Orders</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Order #</th><th class="table-th">Patient</th><th class="table-th">Status</th><th class="table-th">Report</th><th class="table-th text-right">Amount</th></tr></thead>
                <tbody>
                    @forelse($recentOrders as $o)
                        <tr>
                            <td class="table-td font-mono font-semibold"><a href="{{ route('laboratory.orders.show', $o) }}" class="text-teal-700 hover:underline">{{ $o->order_number }}</a> @if($o->has_critical_result)<span class="ml-1 rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">CRITICAL</span>@endif</td>
                            <td class="table-td font-semibold">{{ $o->patient?->full_name }}</td>
                            <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $o->status) }}</td>
                            <td class="table-td font-mono">{{ $o->report?->report_number ?? 'Pending' }}</td>
                            <td class="table-td text-right font-bold">₹{{ number_format((float) $o->grand_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No laboratory orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    new window.Chart(document.getElementById('labTrendChart'), {
        type: 'bar',
        data: {
            labels: @json($monthLabels),
            datasets: [
                { label: 'Revenue (₹)', data: @json($revenueTrend), backgroundColor: 'rgba(6, 182, 212, 0.85)', borderRadius: 7, yAxisID: 'y' },
                { type: 'line', label: 'Orders', data: @json($volumeTrend), borderColor: '#0f172a', tension: 0.35, yAxisID: 'y1' },
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
