@extends('layouts.app')
@section('title', $customer->name)
@section('header', 'Customer Ledger — '.$customer->name)

@section('content')
<div class="space-y-6" x-data="{ editing: false }">
    <div class="card-surface p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-bold text-slate-900">{{ $customer->name }}</h2>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $customer->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                    {{ $customer->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <p class="text-xs text-slate-500">{{ $customer->mobile }} {{ $customer->email ? '• '.$customer->email : '' }} &bull; Loyalty Points: <strong class="text-teal-700">{{ $customer->loyalty_points }}</strong></p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" @click="editing = !editing" class="btn-secondary py-1.5 px-3 text-xs">
                    <span x-text="editing ? 'Close Edit' : 'Edit Customer'"></span>
                </button>
                <form method="POST" action="{{ route('pharmacy.customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">Delete</button>
                </form>
            </div>
        </div>
        <div class="text-right">
            <p class="text-xs text-slate-500">Outstanding Receivable</p>
            <p class="text-2xl font-extrabold text-rose-600">₹{{ number_format((float) $customer->current_balance, 2) }}</p>
        </div>
    </div>

    <form x-show="editing" x-cloak method="POST" action="{{ route('pharmacy.customers.update', $customer) }}" class="card-surface p-5 space-y-3">
        @csrf
        @method('PUT')
        <h3 class="text-sm font-bold text-slate-900">Edit Customer Details</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Name *</label><input type="text" name="name" value="{{ $customer->name }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Mobile</label><input type="text" name="mobile" value="{{ $customer->mobile }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Email</label><input type="email" name="email" value="{{ $customer->email }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Credit Limit (₹)</label><input type="number" step="0.01" min="0" name="credit_limit" value="{{ $customer->credit_limit }}" class="form-input py-2 text-xs"></div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($customer->is_active)> Active Customer</label>
            <button type="submit" class="btn-primary py-2 text-xs">Save Changes</button>
        </div>
    </form>

    <form method="POST" action="{{ route('pharmacy.customers.collect', $customer) }}" class="card-surface p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        @csrf
        <div><label class="form-label">Collection Amount *</label><input type="number" step="0.01" min="0.01" name="amount" required class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Method *</label><select name="payment_method" class="form-input py-2 text-xs"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option></select></div>
        <div><label class="form-label">Against Invoice</label><select name="sale_id" class="form-input py-2 text-xs"><option value="">On Account</option>@foreach($customer->sales->where('due_amount', '>', 0) as $s)<option value="{{ $s->id }}">{{ $s->invoice_number }} (Due ₹{{ $s->due_amount }})</option>@endforeach</select></div>
        <div><label class="form-label">Reference #</label><input type="text" name="reference_number" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Collect Payment</button>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Purchase History</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Invoice</th><th class="table-th">Date</th><th class="table-th">Total</th><th class="table-th">Due</th><th class="table-th">Status</th></tr></thead>
                <tbody>
                    @foreach($customer->sales as $s)
                        <tr>
                            <td class="table-td font-mono"><a href="{{ route('pharmacy.sales.invoice', $s) }}" class="text-teal-700 hover:underline">{{ $s->invoice_number }}</a></td>
                            <td class="table-td">{{ $s->sale_date->format('d M Y') }}</td>
                            <td class="table-td font-semibold">₹{{ $s->grand_total }}</td>
                            <td class="table-td text-rose-600">₹{{ $s->due_amount }}</td>
                            <td class="table-td uppercase font-semibold">{{ $s->payment_status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
