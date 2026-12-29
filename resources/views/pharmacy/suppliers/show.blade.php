@extends('layouts.app')
@section('title', $supplier->name)
@section('header', 'Supplier Ledger — '.$supplier->name)

@section('content')
<div class="space-y-6">
    <div class="card-surface p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">{{ $supplier->name }}</h2>
            <p class="text-xs text-slate-500">GSTIN: {{ $supplier->gstin ?? '—' }} &bull; DL: {{ $supplier->drug_license_number ?? '—' }} &bull; {{ $supplier->mobile }}</p>
        </div>
        <div class="text-right">
            <p class="text-xs text-slate-500">Outstanding Payable</p>
            <p class="text-2xl font-extrabold text-rose-600">₹{{ number_format((float) $supplier->current_balance, 2) }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('pharmacy.suppliers.pay', $supplier) }}" class="card-surface p-5 grid sm:grid-cols-5 gap-3 items-end">
        @csrf
        <div><label class="form-label">Amount (₹) *</label><input type="number" step="0.01" min="0.01" name="amount" required class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Method *</label><select name="payment_method" class="form-input py-2 text-xs"><option value="bank_transfer">Bank Transfer</option><option value="upi">UPI</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
        <div><label class="form-label">Against Purchase</label><select name="purchase_id" class="form-input py-2 text-xs"><option value="">On Account</option>@foreach($supplier->purchases->where('due_amount', '>', 0) as $p)<option value="{{ $p->id }}">{{ $p->purchase_number }} (Due ₹{{ $p->due_amount }})</option>@endforeach</select></div>
        <div><label class="form-label">Reference #</label><input type="text" name="reference_number" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Record Payment</button>
    </form>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Purchase History</h3></div>
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Inv #</th><th class="table-th">Date</th><th class="table-th">Total</th><th class="table-th">Due</th></tr></thead>
                <tbody>
                    @foreach($supplier->purchases as $p)
                        <tr><td class="table-td font-mono">{{ $p->purchase_number }}</td><td class="table-td">{{ $p->invoice_date->format('d M Y') }}</td><td class="table-td font-semibold">₹{{ $p->grand_total }}</td><td class="table-td text-rose-600">₹{{ $p->due_amount }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Payment Receipts</h3></div>
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Receipt</th><th class="table-th">Date</th><th class="table-th">Method</th><th class="table-th">Amount</th></tr></thead>
                <tbody>
                    @foreach($supplier->payments as $pay)
                        <tr><td class="table-td font-mono">{{ $pay->receipt_number }}</td><td class="table-td">{{ $pay->payment_date->format('d M Y') }}</td><td class="table-td uppercase">{{ $pay->payment_method }}</td><td class="table-td font-bold text-emerald-700">₹{{ $pay->amount }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
