@extends('layouts.app')
@section('title', 'General Ledger')
@section('header', 'General Ledger')

@section('content')
<div class="space-y-6">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3 text-xs">
        <select name="account_id" class="rounded-xl border border-slate-200 px-3 py-2 font-medium text-slate-800">
            @foreach($accounts as $acc)
                <option value="{{ $acc->id }}" @selected($accountId == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-200 px-3 py-2">
        <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-200 px-3 py-2">
        <button class="rounded-xl bg-teal-600 text-white px-4 py-2 font-semibold">View Ledger</button>
    </form>

    @if($ledger)
        <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ $ledger['account']->code }} — {{ $ledger['account']->name }}</h2>
                    <p class="text-xs text-slate-500 uppercase">{{ $ledger['account']->account_type }} &bull; Normal {{ $ledger['account']->normal_balance }}</p>
                </div>
                <div class="text-right text-xs">
                    <p class="text-slate-500">Opening: ₹{{ number_format($ledger['opening_balance'], 2) }}</p>
                    <p class="font-bold text-slate-900 text-sm">Closing: ₹{{ number_format($ledger['closing_balance'], 2) }}</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-left">Voucher</th><th class="px-4 py-3 text-left">Narration</th><th class="px-4 py-3 text-right">Debit</th><th class="px-4 py-3 text-right">Credit</th><th class="px-4 py-3 text-right">Balance</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($ledger['lines'] as $l)
                            <tr>
                                <td class="px-4 py-2.5 text-xs">{{ $l['date']->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $l['voucher_number'] }}</td>
                                <td class="px-4 py-2.5 text-slate-700">{{ $l['narration'] }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $l['debit'] > 0 ? '₹'.number_format($l['debit'], 2) : '—' }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $l['credit'] > 0 ? '₹'.number_format($l['credit'], 2) : '—' }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold">₹{{ number_format($l['balance'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No posted movements for this account in the selected range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
