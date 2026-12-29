@extends('layouts.app')
@section('title', 'Financial Statements')
@section('header', 'Trial Balance, Profit & Loss & Balance Sheet')

@section('content')
<div class="space-y-8">
    <div class="no-print bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-200 px-3 py-2">
            <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-200 px-3 py-2">
            @if($branches->count() > 1)
                <select name="branch_id" class="rounded-xl border border-slate-200 px-3 py-2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>@endforeach
                </select>
            @endif
            <button class="rounded-xl bg-teal-600 text-white px-4 py-2 font-semibold">Apply</button>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('finance.exports.csv', ['type' => 'trial-balance', 'from' => $from, 'to' => $to]) }}" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700">Export Trial Balance CSV</a>
            <button onclick="window.print()" class="rounded-xl bg-slate-900 text-white px-3.5 py-2 text-xs font-semibold">Print / PDF</button>
        </div>
    </div>

    <!-- Trial Balance -->
    <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Trial Balance ({{ $from }} to {{ $to }})</h2>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $trialBalance['is_balanced'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $trialBalance['is_balanced'] ? 'Balanced ✓' : 'Out of Balance' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-2.5 text-left">Code</th><th class="px-4 py-2.5 text-left">Account</th><th class="px-4 py-2.5 text-left">Type</th><th class="px-4 py-2.5 text-right">Debit (₹)</th><th class="px-4 py-2.5 text-right">Credit (₹)</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($trialBalance['rows'] as $r)
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs">{{ $r['code'] }}</td>
                            <td class="px-4 py-2 font-medium text-slate-900">{{ $r['name'] }}</td>
                            <td class="px-4 py-2 capitalize text-xs text-slate-500">{{ $r['account_type'] }}</td>
                            <td class="px-4 py-2 text-right">{{ $r['debit_balance'] > 0 ? number_format($r['debit_balance'], 2) : '—' }}</td>
                            <td class="px-4 py-2 text-right">{{ $r['credit_balance'] > 0 ? number_format($r['credit_balance'], 2) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No posted ledger entries for this period.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-50 font-bold text-sm">
                    <tr><td colspan="3" class="px-4 py-3 text-right">Totals</td><td class="px-4 py-3 text-right">₹{{ number_format($trialBalance['total_debit'], 2) }}</td><td class="px-4 py-3 text-right">₹{{ number_format($trialBalance['total_credit'], 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- P&L & Balance Sheet -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Profit &amp; Loss Statement</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between font-semibold text-teal-700"><span>Total Revenue</span><span>₹{{ number_format($pnl['totalIncome'], 2) }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Less: Cost of Goods Sold</span><span>(₹{{ number_format($pnl['totalCogs'], 2) }})</span></div>
                <div class="flex justify-between font-bold border-t border-slate-100 pt-2"><span>Gross Profit</span><span>₹{{ number_format($pnl['grossProfit'], 2) }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Less: Operating Expenses</span><span>(₹{{ number_format($pnl['totalOpex'], 2) }})</span></div>
                <div class="flex justify-between text-base font-bold border-t border-slate-200 pt-2 {{ $pnl['netIncome'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}"><span>Net Profit / (Loss)</span><span>₹{{ number_format($pnl['netIncome'], 2) }}</span></div>
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Balance Sheet (As of {{ $to }})</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $balanceSheet['is_balanced'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $balanceSheet['is_balanced'] ? 'A = L + E ✓' : 'Check Entries' }}</span>
            </div>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between font-semibold text-slate-900"><span>Total Assets</span><span>₹{{ number_format($balanceSheet['total_assets'], 2) }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Total Liabilities</span><span>₹{{ number_format($balanceSheet['total_liabilities'], 2) }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Equity &amp; Current Earnings</span><span>₹{{ number_format($balanceSheet['total_equity'], 2) }}</span></div>
                <div class="flex justify-between font-bold border-t border-slate-200 pt-2 text-slate-900"><span>Liabilities + Equity</span><span>₹{{ number_format($balanceSheet['total_liabilities'] + $balanceSheet['total_equity'], 2) }}</span></div>
            </div>
        </div>
    </div>
</div>
@endsection
