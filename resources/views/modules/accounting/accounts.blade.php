@extends('layouts.app')
@section('title', 'Chart of Accounts')
@section('header', 'Chart of Accounts & Financial Periods')

@section('content')
<div class="space-y-6">
    <!-- Financial Periods -->
    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Financial Periods (Posting Locks)</h2>
        <div class="flex flex-wrap gap-3">
            @foreach($periods as $p)
                <div class="rounded-xl border border-slate-200 px-4 py-3 flex items-center gap-4 text-sm">
                    <div>
                        <p class="font-bold text-slate-900">{{ $p->name }}</p>
                        <p class="text-xs text-slate-500">{{ $p->start_date->format('d M Y') }} – {{ $p->end_date->format('d M Y') }}</p>
                    </div>
                    @if($p->is_closed)
                        <span class="rounded-full bg-slate-200 text-slate-700 px-2.5 py-0.5 text-xs font-semibold">Closed</span>
                    @elseif(auth()->user()->hasPermission('finance_accounting.manage_settings') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating())
                        <form method="POST" action="{{ route('accounting.periods.close', $p) }}" onsubmit="return confirm('Close this period? Posted dates inside will be locked.')">
                            @csrf
                            <button class="rounded-lg bg-amber-100 text-amber-800 hover:bg-amber-200 px-2.5 py-1 text-xs font-semibold">Close Period</button>
                        </form>
                    @else
                        <span class="rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Open</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Add Custom Account -->
    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Add Account</h2>
        <form method="POST" action="{{ route('accounting.accounts.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 text-sm">
            @csrf
            <input name="code" required placeholder="Code (e.g. 5800)" class="rounded-xl border border-slate-200 px-3 py-2">
            <input name="name" required placeholder="Account Name" class="md:col-span-2 rounded-xl border border-slate-200 px-3 py-2">
            <select name="account_type" class="rounded-xl border border-slate-200 px-3 py-2">
                <option value="asset">Asset</option>
                <option value="liability">Liability</option>
                <option value="equity">Equity</option>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>
            <input name="account_group" required placeholder="Group (e.g. Bank / Utilities)" class="rounded-xl border border-slate-200 px-3 py-2">
            <button class="rounded-xl bg-teal-600 text-white px-4 py-2 text-xs font-semibold">Create</button>
        </form>
    </div>

    <!-- Grouped CoA -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach(['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expenses'] as $type => $label)
            <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50 font-bold text-sm text-slate-900">{{ $label }}</div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <tbody class="divide-y divide-slate-100">
                            @foreach($accounts->get($type, collect()) as $acc)
                                <tr>
                                    <td class="px-4 py-2.5 font-mono text-slate-500 w-20">{{ $acc->code }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $acc->name }} <span class="font-normal text-slate-400">&bull; {{ $acc->account_group }}</span></td>
                                    <td class="px-4 py-2.5 text-right uppercase text-slate-500">{{ $acc->normal_balance }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
