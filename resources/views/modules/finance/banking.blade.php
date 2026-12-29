@extends('layouts.app')
@section('title', 'Cash & Banking')
@section('header', 'Cash, Bank Accounts & Reconciliation')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @forelse($accounts as $acc)
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $acc->bank_name }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">₹{{ number_format($acc->currentBalance(), 2) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $acc->account_holder }} &bull; A/C ****{{ $acc->account_number_last4 }}</p>
                @if($acc->ifsc_code)<p class="text-[11px] font-mono text-slate-400">IFSC: {{ $acc->ifsc_code }}</p>@endif
            </div>
        @empty
            <div class="md:col-span-3 rounded-2xl bg-white border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">No bank accounts added yet. Add your first business account below.</div>
        @endforelse
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Add Bank Account</h2>
            <form method="POST" action="{{ route('finance.banking.accounts.store') }}" class="grid grid-cols-2 gap-3 text-sm">
                @csrf
                <input name="bank_name" required placeholder="Bank Name (e.g. HDFC Bank)" class="rounded-xl border border-slate-200 px-3 py-2">
                <input name="account_holder" required placeholder="Account Holder Name" class="rounded-xl border border-slate-200 px-3 py-2">
                <input name="account_number_last4" required maxlength="4" placeholder="Last 4 digits" class="rounded-xl border border-slate-200 px-3 py-2">
                <input name="ifsc_code" placeholder="IFSC Code" class="rounded-xl border border-slate-200 px-3 py-2">
                <input type="number" step="0.01" min="0" name="opening_balance" required value="0" placeholder="Opening Balance" class="rounded-xl border border-slate-200 px-3 py-2">
                <select name="account_id" class="rounded-xl border border-slate-200 px-3 py-2">
                    <option value="">Link GL Bank Account</option>
                    @foreach($glBankAccounts as $gl)<option value="{{ $gl->id }}">{{ $gl->code }} — {{ $gl->name }}</option>@endforeach
                </select>
                <div class="col-span-2 text-right"><button class="rounded-xl bg-teal-600 text-white px-4 py-2 text-xs font-semibold">Add Account</button></div>
            </form>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Record Bank Transaction</h2>
            <form method="POST" action="{{ route('finance.banking.transactions.store') }}" class="grid grid-cols-2 gap-3 text-sm">
                @csrf
                <select name="bank_account_id" required class="rounded-xl border border-slate-200 px-3 py-2">
                    @foreach($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->bank_name }} (****{{ $acc->account_number_last4 }})</option>@endforeach
                </select>
                <input type="date" name="transaction_date" required value="{{ now()->toDateString() }}" class="rounded-xl border border-slate-200 px-3 py-2">
                <select name="type" required class="rounded-xl border border-slate-200 px-3 py-2">
                    <option value="deposit">Deposit</option>
                    <option value="withdrawal">Withdrawal</option>
                    <option value="transfer_in">Transfer In</option>
                    <option value="transfer_out">Transfer Out</option>
                </select>
                <input type="number" step="0.01" min="0.01" name="amount" required placeholder="Amount (₹)" class="rounded-xl border border-slate-200 px-3 py-2">
                <input name="payment_method" value="bank_transfer" placeholder="Method (upi/neft/card)" class="rounded-xl border border-slate-200 px-3 py-2">
                <input name="reference_number" placeholder="UTR / Ref Number" class="rounded-xl border border-slate-200 px-3 py-2">
                <input name="description" required placeholder="Description" class="col-span-2 rounded-xl border border-slate-200 px-3 py-2">
                <div class="col-span-2 text-right"><button class="rounded-xl bg-slate-900 text-white px-4 py-2 text-xs font-semibold">Record Transaction</button></div>
            </form>
        </div>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="text-sm font-bold text-slate-900">Bank Ledger &amp; Reconciliation</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr><th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-left">Account</th><th class="px-4 py-3 text-left">Description</th><th class="px-4 py-3 text-left">Type</th><th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3 text-right">Reconciliation</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $tx->transaction_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-xs font-medium">{{ $tx->bankAccount?->bank_name }}</td>
                            <td class="px-4 py-3"><p class="text-slate-900">{{ $tx->description }}</p><p class="text-[11px] font-mono text-slate-400">{{ $tx->reference_number ?: '—' }}</p></td>
                            <td class="px-4 py-3 text-xs capitalize">{{ str_replace('_', ' ', $tx->type) }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ in_array($tx->type, ['deposit', 'transfer_in']) ? 'text-emerald-700' : 'text-rose-700' }}">₹{{ number_format($tx->amount, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($tx->is_reconciled)
                                    <span class="rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Reconciled</span>
                                @elseif(auth()->user()->hasPermission('finance_banking.approve') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating())
                                    <form method="POST" action="{{ route('finance.banking.transactions.reconcile', $tx) }}">@csrf<button class="rounded-lg bg-teal-600 text-white px-2.5 py-1 text-xs font-semibold">Mark Reconciled</button></form>
                                @else
                                    <span class="text-xs text-amber-600 font-medium">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No bank transactions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
