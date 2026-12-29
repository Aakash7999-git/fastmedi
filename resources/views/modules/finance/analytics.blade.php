@extends('layouts.app')
@section('title', 'Business Analytics')
@section('header', 'Cross-Module Business Analytics')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
            <select name="preset" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-slate-50">
                <option value="last_30" @selected($preset==='last_30')>Last 30 Days</option>
                <option value="this_month" @selected($preset==='this_month')>This Month</option>
                <option value="prev_month" @selected($preset==='prev_month')>Previous Month</option>
                <option value="fy" @selected($preset==='fy')>This Financial Year</option>
            </select>
            @if($branches->count() > 1)
                <select name="branch_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-slate-50">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->name }}</option>@endforeach
                </select>
            @endif
            <span class="text-slate-500">{{ $from }} &rarr; {{ $to }}</span>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-bold uppercase text-teal-700">Pharmacy Margin</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['pharmacy']['margin_pct'] }}%</p>
            <p class="text-xs text-slate-500 mt-1">Stock Val: ₹{{ number_format($data['pharmacy']['stock_valuation'], 0) }} | Expired Loss: ₹{{ number_format($data['pharmacy']['expiry_loss_value'], 0) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-bold uppercase text-sky-700">Clinic Visits</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['clinic']['appointments_total'] }}</p>
            <p class="text-xs text-slate-500 mt-1">Completed: {{ $data['clinic']['appointments_completed'] }} | Cancel Rate: {{ $data['clinic']['cancellation_rate'] }}%</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-bold uppercase text-indigo-700">Hospital Occupancy</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['hospital']['occupancy_pct'] }}%</p>
            <p class="text-xs text-slate-500 mt-1">{{ $data['hospital']['occupied_beds'] }}/{{ $data['hospital']['total_beds'] }} beds &bull; {{ $data['hospital']['admissions_period'] }} admissions</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs font-bold uppercase text-violet-700">Laboratory Volume</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $data['laboratory']['orders_count'] }}</p>
            <p class="text-xs text-slate-500 mt-1">Rejection Rate: {{ $data['laboratory']['rejection_rate'] }}% | Lab Stock: ₹{{ number_format($data['laboratory']['consumables_valuation'], 0) }}</p>
        </div>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Branch Performance Comparison</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-3 text-left">Branch</th><th class="px-4 py-3 text-right">Revenue</th><th class="px-4 py-3 text-right">Expenses</th><th class="px-4 py-3 text-right">Net</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($data['branches'] as $b)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $b['branch_name'] }} <span class="text-xs text-slate-400">({{ $b['code'] }})</span></td>
                            <td class="px-4 py-3 text-right font-semibold text-teal-700">₹{{ number_format($b['revenue'], 2) }}</td>
                            <td class="px-4 py-3 text-right text-rose-700">₹{{ number_format($b['expenses'], 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $b['net'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">₹{{ number_format($b['net'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
