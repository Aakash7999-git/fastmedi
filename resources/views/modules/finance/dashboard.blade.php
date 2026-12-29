@extends('layouts.app')
@section('title', 'Finance Overview')
@section('header', 'Finance Overview')

@section('content')
<div class="space-y-6">
    <!-- Filters & Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/80 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-2 text-sm">
            <select name="preset" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 bg-slate-50">
                <option value="today" @selected($preset==='today')>Today</option>
                <option value="yesterday" @selected($preset==='yesterday')>Yesterday</option>
                <option value="last_7" @selected($preset==='last_7')>Last 7 Days</option>
                <option value="last_30" @selected($preset==='last_30')>Last 30 Days</option>
                <option value="this_month" @selected($preset==='this_month')>This Month</option>
                <option value="prev_month" @selected($preset==='prev_month')>Previous Month</option>
                <option value="fy" @selected($preset==='fy')>This Financial Year</option>
            </select>
            @if($branches->count() > 1)
                <select name="branch_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 bg-slate-50">
                    <option value="">All Branches (Consolidated)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            @endif
            <span class="text-xs text-slate-500 px-2">{{ $from }} &rarr; {{ $to }}</span>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->hasPermission('finance_accounting.create') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating())
                <form method="POST" action="{{ route('finance.sync-ledger') }}">
                    @csrf
                    <button class="rounded-xl bg-teal-600 hover:bg-teal-700 text-white px-3.5 py-2 text-xs font-semibold transition">
                        Sync Transactions to Ledger
                    </button>
                </form>
            @endif
            <a href="{{ route('accounting.statements.index') }}" class="rounded-xl border border-slate-200 hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition">P&amp;L / Balance Sheet</a>
            <a href="{{ route('finance.exports.csv', ['type' => 'gst', 'from' => $from, 'to' => $to]) }}" class="rounded-xl border border-slate-200 hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition">Export CSV</a>
        </div>
    </div>

    <!-- Primary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Revenue</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">₹{{ number_format($overview['total_revenue'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">Refunds deducted: ₹{{ number_format($overview['refunds'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Expenses</p>
            <p class="mt-2 text-2xl font-bold text-rose-700">₹{{ number_format($overview['total_expenses'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $pendingApprovals }} awaiting approval</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Net Operating Income</p>
            <p class="mt-2 text-2xl font-bold {{ $overview['net_operating_income'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">₹{{ number_format($overview['net_operating_income'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">Output GST: ₹{{ number_format($overview['output_gst'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Today's Collections</p>
            <p class="mt-2 text-2xl font-bold text-sky-700">₹{{ number_format($overview['today_collections'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">UPI in period: ₹{{ number_format($overview['upi_collections'], 2) }}</p>
        </div>
    </div>

    <!-- Balance & Position Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-slate-900 text-white p-4">
            <p class="text-[11px] uppercase tracking-wider text-slate-400">Cash Register</p>
            <p class="mt-1 text-xl font-bold">₹{{ number_format($overview['cash_balance'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4">
            <p class="text-[11px] uppercase tracking-wider text-slate-500">Bank Balance</p>
            <p class="mt-1 text-xl font-bold text-slate-900">₹{{ number_format($overview['bank_balance'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-amber-200/80 p-4">
            <p class="text-[11px] uppercase tracking-wider text-amber-700">Accounts Receivable</p>
            <p class="mt-1 text-xl font-bold text-amber-800">₹{{ number_format($overview['receivables'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-rose-200/80 p-4">
            <p class="text-[11px] uppercase tracking-wider text-rose-700">Supplier Payables</p>
            <p class="mt-1 text-xl font-bold text-rose-800">₹{{ number_format($overview['payables'], 2) }}</p>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-200/80 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-4">6-Month Revenue vs Expenses</h2>
            <div class="h-64"><canvas id="financeTrendChart"></canvas></div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Revenue by Module</h2>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Pharmacy Sales</span><span class="font-semibold text-slate-900">₹{{ number_format($overview['pharmacy_revenue'], 2) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Clinic &amp; Hospital</span><span class="font-semibold text-slate-900">₹{{ number_format($overview['clinical_revenue'], 2) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Pathology &amp; Lab</span><span class="font-semibold text-slate-900">₹{{ number_format($overview['laboratory_revenue'], 2) }}</span></div>
            </div>
            <hr class="border-slate-100">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Payment Methods</h3>
            <div class="space-y-2 text-xs">
                @foreach($overview['payment_methods'] as $method => $amt)
                    <div class="flex justify-between"><span class="uppercase text-slate-600">{{ str_replace('_', ' ', $method) }}</span><span class="font-semibold text-slate-800">₹{{ number_format($amt, 2) }}</span></div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Recent Expenses -->
    <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Recent Operating Expenses</h2>
            <a href="{{ route('finance.expenses.index') }}" class="text-xs font-semibold text-teal-600 hover:underline">Manage all &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr><th class="px-5 py-3 text-left">Voucher</th><th class="px-5 py-3 text-left">Title</th><th class="px-5 py-3 text-left">Date</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3 text-left">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentExpenses as $e)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $e->expense_number }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $e->title }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $e->expense_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-right font-semibold">₹{{ number_format($e->total_amount, 2) }}</td>
                            <td class="px-5 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold bg-slate-100 text-slate-700 capitalize">{{ $e->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">No workflow expenses recorded yet.</td></tr>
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
    const ctx = document.getElementById('financeTrendChart');
    if (ctx && window.Chart) {
        new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($trend['labels']),
                datasets: [
                    { label: 'Revenue (₹)', data: @json($trend['revenues']), backgroundColor: '#0d9488', borderRadius: 6 },
                    { label: 'Expenses (₹)', data: @json($trend['expenses']), backgroundColor: '#cbd5e1', borderRadius: 6 },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
        });
    }
});
</script>
@endpush
