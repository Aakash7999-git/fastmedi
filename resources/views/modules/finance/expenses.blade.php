@extends('layouts.app')
@section('title', 'Expenses & Approvals')
@section('header', 'Expenses & Approval Workflow')

@section('content')
<div class="space-y-6">
    @if(auth()->user()->hasPermission('finance_expenses.create') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating())
    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Record Expense Voucher</h2>
        <form method="POST" action="{{ route('finance.expenses.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Expense Title *</label>
                <input name="title" required placeholder="e.g. Monthly Electricity Bill" class="w-full rounded-xl border border-slate-200 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Vendor / Payee</label>
                <input name="vendor_name" placeholder="Vendor name" class="w-full rounded-xl border border-slate-200 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Expense Date *</label>
                <input type="date" name="expense_date" required value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-200 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Amount (₹) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Input GST (₹)</label>
                <input type="number" step="0.01" min="0" name="tax_amount" value="0" class="w-full rounded-xl border border-slate-200 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">GL Expense Account</label>
                <select name="expense_account_id" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    <option value="">Default (Other Operating)</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Payment Method</label>
                <select name="payment_method" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="card">Card</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Department</label>
                <input name="department" placeholder="Admin / Pharmacy / OPD" class="w-full rounded-xl border border-slate-200 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Branch</label>
                <select name="branch_id" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    <option value="">Organization-wide</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Receipt (PDF/JPG/PNG)</label>
                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-500">
            </div>
            <div class="flex items-end gap-2">
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                    <input type="checkbox" name="submit_now" value="1" class="rounded border-slate-300"> Submit for approval
                </label>
                <button class="ml-auto rounded-xl bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 text-xs font-semibold">Save</button>
            </div>
        </form>
    </div>
    @endif

    <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">Expense Register</h2>
            <div class="flex items-center gap-2 text-xs">
                @foreach(['' => 'All', 'draft' => 'Draft', 'submitted' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Rejected'] as $k => $label)
                    <a href="{{ route('finance.expenses.index', $k ? ['status' => $k] : []) }}" class="px-2.5 py-1 rounded-lg font-medium {{ ($status ?? '') === $k ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('finance.exports.csv', 'expenses') }}" class="px-2.5 py-1 rounded-lg border border-slate-200 font-medium text-slate-700">CSV</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr><th class="px-4 py-3 text-left">Voucher</th><th class="px-4 py-3 text-left">Details</th><th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Workflow</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $e)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $e->expense_number }}</td>
                            <td class="px-4 py-3"><p class="font-semibold text-slate-900">{{ $e->title }}</p><p class="text-xs text-slate-500">{{ $e->vendor_name ?: '—' }} &bull; {{ $e->department ?: 'General' }}</p></td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $e->expense_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right font-semibold">₹{{ number_format($e->total_amount, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ match($e->status) { 'paid' => 'bg-emerald-50 text-emerald-700', 'approved' => 'bg-sky-50 text-sky-700', 'submitted' => 'bg-amber-50 text-amber-700', 'rejected' => 'bg-rose-50 text-rose-700', default => 'bg-slate-100 text-slate-700' } }}">{{ $e->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                @if($e->status === 'draft')
                                    <form class="inline" method="POST" action="{{ route('finance.expenses.transition', [$e, 'submit']) }}">@csrf<button class="rounded-lg bg-amber-500 text-white px-2.5 py-1 text-xs font-semibold">Submit</button></form>
                                @endif
                                @if(in_array($e->status, ['draft', 'submitted'], true) && (auth()->user()->hasPermission('finance_expenses.approve') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating()))
                                    <form class="inline" method="POST" action="{{ route('finance.expenses.transition', [$e, 'approve']) }}">@csrf<button class="rounded-lg bg-sky-600 text-white px-2.5 py-1 text-xs font-semibold">Approve</button></form>
                                    <form class="inline" method="POST" action="{{ route('finance.expenses.transition', [$e, 'reject']) }}">@csrf<button class="rounded-lg bg-rose-100 text-rose-700 px-2.5 py-1 text-xs font-semibold">Reject</button></form>
                                @endif
                                @if($e->status === 'approved' && (auth()->user()->hasPermission('finance_expenses.approve') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating()))
                                    <form class="inline" method="POST" action="{{ route('finance.expenses.transition', [$e, 'pay']) }}">@csrf<button class="rounded-lg bg-emerald-600 text-white px-2.5 py-1 text-xs font-semibold">Pay &amp; Post JE</button></form>
                                @endif
                                @if($e->journal_entry_id)
                                    <span class="text-[11px] font-mono text-emerald-700">Posted</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No expense vouchers recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $expenses->links() }}</div>
    </div>
</div>
@endsection
