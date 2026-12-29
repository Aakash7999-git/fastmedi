@extends('layouts.app')
@section('title', 'Finance & Cash')
@section('header', 'Financial Management & Cash Registers')

@section('content')
<div class="space-y-6">
    <!-- Gross vs Net Profit clearly separated -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Sales Revenue" :value="'₹'.number_format($metrics['kpis']['today_sales'], 2)" icon="receipt" tone="teal" />
        <x-stat-card label="Gross Profit" :value="'₹'.number_format($metrics['kpis']['gross_profit'], 2)" hint="Excl. GST & COGS" icon="activity" tone="sky" />
        <x-stat-card label="Operating Expenses" :value="'₹'.number_format($metrics['kpis']['expenses'], 2)" icon="card" tone="amber" />
        <x-stat-card label="Net Profit" :value="'₹'.number_format($metrics['kpis']['net_profit'], 2)" hint="Gross profit − Expenses" icon="dashboard" :tone="$metrics['kpis']['net_profit'] >= 0 ? 'emerald' : 'rose'" />
    </div>

    <!-- Cash Register Control -->
    <div class="grid lg:grid-cols-2 gap-5">
        @if($openRegister)
            <form method="POST" action="{{ route('pharmacy.finance.registers.close', $openRegister) }}" class="card-surface p-5 space-y-3 border-l-4 border-l-emerald-500">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Active Cash Register ({{ $openRegister->branch?->name }})</h3>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div class="bg-slate-50 rounded-lg p-2.5"><span class="text-slate-500">Expected Cash</span><p class="font-bold">₹{{ number_format((float) $openRegister->expected_cash, 2) }}</p></div>
                    <div class="bg-slate-50 rounded-lg p-2.5"><span class="text-slate-500">UPI Total</span><p class="font-bold">₹{{ number_format((float) $openRegister->upi_total, 2) }}</p></div>
                    <div class="bg-slate-50 rounded-lg p-2.5"><span class="text-slate-500">Card Total</span><p class="font-bold">₹{{ number_format((float) $openRegister->card_total, 2) }}</p></div>
                </div>
                <div class="flex gap-2">
                    <input type="number" step="0.01" name="closing_cash" required placeholder="Actual counted cash (₹)" class="form-input py-2 text-xs">
                    <button type="submit" class="btn-danger py-2 text-xs shrink-0">Close Shift</button>
                </div>
            </form>
        @else
            <form method="POST" action="{{ route('pharmacy.finance.registers.open') }}" class="card-surface p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Open Daily Cash Register</h3>
                <div class="grid sm:grid-cols-3 gap-2 items-end">
                    <div><label class="form-label">Branch</label><select name="branch_id" class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                    <div><label class="form-label">Opening Cash (₹)</label><input type="number" step="0.01" min="0" name="opening_balance" value="0" required class="form-input py-2 text-xs"></div>
                    <button type="submit" class="btn-primary py-2 text-xs">Open Register</button>
                </div>
            </form>
        @endif

        <form method="POST" action="{{ route('pharmacy.finance.expenses.store') }}" class="card-surface p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Record Operating Expense</h3>
            <div class="grid sm:grid-cols-2 gap-2">
                <input type="text" name="title" required placeholder="Expense title (e.g. Rent, Electricity)" class="form-input py-2 text-xs">
                <input type="number" step="0.01" min="0.01" name="amount" required placeholder="Amount (₹)" class="form-input py-2 text-xs">
                <select name="branch_id" class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                <input type="date" name="expense_date" value="{{ now()->toDateString() }}" class="form-input py-2 text-xs">
                <select name="expense_category_id" class="form-input py-2 text-xs"><option value="">General</option>@foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach</select>
                <select name="payment_method" class="form-input py-2 text-xs"><option value="cash">Cash</option><option value="upi">UPI</option><option value="bank_transfer">Bank Transfer</option></select>
            </div>
            <button type="submit" class="btn-primary py-2 text-xs">Save Expense</button>
        </form>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Recorded Expenses ({{ $from }} to {{ $to }})</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Date</th><th class="table-th">Title</th><th class="table-th">Category</th><th class="table-th">Method</th><th class="table-th text-right">Amount</th></tr></thead>
            <tbody>
                @forelse($expenses as $e)
                    <tr>
                        <td class="table-td">{{ $e->expense_date->format('d M Y') }}</td>
                        <td class="table-td font-semibold">{{ $e->title }}</td>
                        <td class="table-td">{{ $e->category?->name ?? 'General' }}</td>
                        <td class="table-td uppercase">{{ $e->payment_method }}</td>
                        <td class="table-td text-right font-bold">₹{{ number_format((float) $e->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No expenses recorded in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
