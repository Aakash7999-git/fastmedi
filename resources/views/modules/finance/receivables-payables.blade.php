@extends('layouts.app')
@section('title', 'Receivables & Payables')
@section('header', 'Accounts Receivable & Supplier Payables (Ageing)')

@section('content')
<div class="space-y-8">
    <!-- Receivables -->
    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-900">Accounts Receivable Ageing (Customers &amp; Patients)</h2>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach(['current' => 'Current', '1_30' => '1–30 Days', '31_60' => '31–60 Days', '61_90' => '61–90 Days', 'over_90' => 'Above 90 Days'] as $k => $label)
                <div class="rounded-xl bg-white border border-slate-200/80 p-4">
                    <p class="text-[11px] font-semibold uppercase text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-lg font-bold text-amber-700">₹{{ number_format($receivables['buckets'][$k], 2) }}</p>
                </div>
            @endforeach
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-3 text-left">Module</th><th class="px-4 py-3 text-left">Invoice</th><th class="px-4 py-3 text-left">Party</th><th class="px-4 py-3 text-left">Days</th><th class="px-4 py-3 text-right">Due Amount</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receivables['items'] as $item)
                        <tr>
                            <td class="px-4 py-2.5 text-xs">{{ $item['module'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $item['reference'] }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $item['party'] }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $item['days_overdue'] }}d</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-amber-700">₹{{ number_format($item['due'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">All customer &amp; patient invoices are settled.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payables -->
    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-900">Accounts Payable Ageing (Suppliers)</h2>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach(['current' => 'Current', '1_30' => '1–30 Days', '31_60' => '31–60 Days', '61_90' => '61–90 Days', 'over_90' => 'Above 90 Days'] as $k => $label)
                <div class="rounded-xl bg-white border border-slate-200/80 p-4">
                    <p class="text-[11px] font-semibold uppercase text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-lg font-bold text-rose-700">₹{{ number_format($payables['buckets'][$k], 2) }}</p>
                </div>
            @endforeach
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-3 text-left">Purchase #</th><th class="px-4 py-3 text-left">Supplier</th><th class="px-4 py-3 text-left">Invoice Date</th><th class="px-4 py-3 text-left">Days</th><th class="px-4 py-3 text-right">Due Amount</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payables['items'] as $item)
                        <tr>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $item['reference'] }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $item['supplier'] }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $item['date']->format('d M Y') }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $item['days_overdue'] }}d</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-rose-700">₹{{ number_format($item['due'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No pending supplier balances.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
