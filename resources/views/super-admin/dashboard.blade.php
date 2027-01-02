@extends('layouts.app')
@section('title', 'Super Admin Dashboard')
@section('header', 'Super Admin Control Console')

@section('content')
<div class="space-y-6">
    <!-- Top KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Total Businesses" :value="number_format($stats['totalBusinesses'])" :hint="$stats['pendingRegistrations'].' pending review'" icon="building" tone="teal" />
        <x-stat-card label="Active Subscriptions" :value="number_format($stats['activeSubscriptions'])" :hint="$stats['expiredSubscriptions'].' expired'" icon="layers" tone="emerald" />
        <x-stat-card label="Monthly Revenue" :value="'₹'.number_format($stats['monthlyRevenue'], 2)" :hint="'Lifetime: ₹'.number_format($stats['totalRevenue'], 0)" icon="card" tone="sky" />
        <x-stat-card label="Total Platform Users" :value="number_format($stats['totalUsers'])" :hint="$stats['pendingPayments'].' payments awaiting approval'" icon="users" tone="indigo" />
    </div>

    <!-- Vertical Counts -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Medical Stores" :value="$stats['medicalStores']" icon="pill" tone="teal" />
        <x-stat-card label="Clinics" :value="$stats['clinics']" icon="heart" tone="sky" />
        <x-stat-card label="Hospitals" :value="$stats['hospitals']" icon="building" tone="indigo" />
        <x-stat-card label="Pathology Labs" :value="$stats['laboratories']" icon="beaker" tone="cyan" />
    </div>

    <!-- Charts -->
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card-surface p-5 min-w-0 overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900">Revenue &amp; Registration Trend (6 Months)</h2>
                    <p class="text-xs text-slate-500">Live figures from approved payments &amp; tenants table</p>
                </div>
            </div>
            <div class="relative h-64 w-full min-w-0">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        <div class="card-surface p-5 min-w-0 overflow-hidden">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Businesses by Vertical</h2>
            <p class="text-xs text-slate-500 mb-4">Active &amp; onboarding tenants</p>
            <div class="relative h-64 w-full min-w-0 flex items-center justify-center">
                <canvas id="businessTypeChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Bottom Lists -->
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="card-surface min-w-0 overflow-hidden lg:col-span-7">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Recent Registrations</h2>
                <a href="{{ route('super-admin.businesses.index') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">View all &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="table-th">Business</th>
                            <th class="table-th">Type</th>
                            <th class="table-th">Plan</th>
                            <th class="table-th">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentRegistrations as $biz)
                            <tr class="hover:bg-slate-50/60">
                                <td class="table-td">
                                    <a href="{{ route('super-admin.businesses.show', $biz) }}" class="font-semibold text-slate-900 hover:text-teal-700">{{ $biz->name }}</a>
                                    <div class="text-[11px] font-mono text-slate-500">{{ $biz->code }}</div>
                                </td>
                                <td class="table-td text-xs">{{ $biz->business_type->shortLabel() }}</td>
                                <td class="table-td text-xs">{{ $biz->currentSubscription?->plan?->name ?? '—' }}</td>
                                <td class="table-td">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $biz->status->badgeClasses() }}">
                                        {{ $biz->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-td text-center text-slate-400 py-8">No businesses registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-surface p-5 min-w-0 lg:col-span-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-900">Recent System Activity</h2>
                <a href="{{ route('super-admin.audit-logs.index') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">Audit logs &rarr;</a>
            </div>
            <div class="space-y-3">
                @forelse($recentActivities as $log)
                    <div class="flex items-start gap-3 pb-3 border-b border-slate-100 last:border-0 last:pb-0">
                        <span class="mt-1.5 h-2 w-2 rounded-full bg-teal-500 shrink-0"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-800">{{ $log->description }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $log->user?->name ?? 'System' }} &bull; {{ $log->created_at->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">No activity logged yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartData = @json($charts);
    if (window.Chart) {
        new window.Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: chartData.monthLabels,
                datasets: [
                    {
                        label: 'Revenue (INR)',
                        data: chartData.revenueSeries,
                        backgroundColor: 'rgba(13, 148, 136, 0.85)',
                        borderRadius: 8,
                        yAxisID: 'y',
                    },
                    {
                        type: 'line',
                        label: 'New Registrations',
                        data: chartData.registrationSeries,
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.15)',
                        tension: 0.35,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } }
                }
            }
        });

        new window.Chart(document.getElementById('businessTypeChart'), {
            type: 'doughnut',
            data: {
                labels: chartData.businessTypes.labels,
                datasets: [{
                    data: chartData.businessTypes.data,
                    backgroundColor: ['#0d9488', '#0284c7', '#4f46e5', '#06b6d4'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
@endpush
