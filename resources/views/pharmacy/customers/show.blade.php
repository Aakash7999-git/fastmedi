@extends('layouts.app')
@section('title', $customer->name)
@section('header', 'Customer Ledger — '.$customer->name)

@section('content')
<div class="space-y-6">
    <div class="card-surface p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">{{ $customer->name }}</h2>
            <p class="text-xs text-slate-500">{{ $customer->mobile }} {{ $customer->email ? '• '.$customer->email : '' }} &bull; Loyalty Points: <strong class="text-teal-700">{{ $customer->loyalty_points }}</strong></p>
        </div>
        <div class="text-right">
            <p class="text-xs text-slate-500">Outstanding Receivable</p>
            <p class="text-2xl font-extrabold text-rose-600">₹{{ number_format((float) $customer->current_balance, 2) }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('pharmacy.customers.collect', $customer) }}" class="card-surface p-5 grid sm:grid-cols-5 gap-3 items-end">
        @csrf
        <div><label class="form-label">Collection Amount *</label><input type="number" step="0.01" min="0.01" name="amount" required class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Method *</label><select name="payment_method" class="form-input py-2 text-xs"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option></select></div>
        <div><label class="form-label">Against Invoice</label><select name="sale_id" class="form-input py-2 text-xs"><option value="">On Account</option>@foreach($customer->sales->where('due_amount', '>', 0) as $s)<option value="{{ $s->id }}">{{ $s->invoice_number }} (Due ₹{{ $s->due_amount }})</option>@endforeach</select></div>
        <div><label class="form-label">Reference #</label><input type="text" name="reference_number" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Collect Payment</button>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Purchase History</h3></div>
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
@endsection
