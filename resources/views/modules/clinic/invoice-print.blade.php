@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_number)
@section('header', 'Clinical Tax Invoice & Receipt')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="no-print flex justify-between">
        <a href="{{ route('clinic.billing.index') }}" class="btn-secondary py-2 text-xs">&larr; All Invoices</a>
        <button type="button" onclick="window.print()" class="btn-primary py-2 text-xs">Print Receipt / PDF</button>
    </div>

    <div class="card-surface p-8 space-y-5">
        <div class="flex justify-between border-b border-slate-200 pb-4">
            <div><h2 class="text-xl font-bold text-slate-900">{{ $tenant->name }}</h2><p class="text-xs text-slate-500">{{ $tenant->profile?->fullAddress() }}</p></div>
            <div class="text-right text-xs"><p class="font-mono font-bold">{{ $invoice->invoice_number }}</p><p>{{ $invoice->invoice_date->format('d M Y') }}</p><p class="uppercase font-bold text-teal-700 mt-1">{{ $invoice->payment_status }}</p></div>
        </div>
        <p class="text-xs"><strong>Patient:</strong> {{ $invoice->patient?->full_name }} ({{ $invoice->patient?->patient_code }})</p>
        <table class="w-full text-xs border-t border-b border-slate-200">
            <thead><tr><th class="table-th">Service</th><th class="table-th text-right">Qty</th><th class="table-th text-right">Rate</th><th class="table-th text-right">Total</th></tr></thead>
            <tbody>
                @foreach($invoice->items as $it)
                    <tr><td class="table-td">{{ $it->description }}</td><td class="table-td text-right">{{ $it->quantity }}</td><td class="table-td text-right">₹{{ number_format((float) $it->unit_price, 2) }}</td><td class="table-td text-right font-semibold">₹{{ number_format((float) $it->line_total, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="ml-auto max-w-xs text-xs space-y-1">
            <div class="flex justify-between font-extrabold text-sm"><span>Grand Total</span><span>₹{{ number_format((float) $invoice->grand_total, 2) }}</span></div>
            <div class="flex justify-between"><span>Paid</span><span>₹{{ number_format((float) $invoice->paid_amount, 2) }}</span></div>
            <div class="flex justify-between text-rose-600 font-semibold"><span>Due</span><span>₹{{ number_format((float) $invoice->due_amount, 2) }}</span></div>
        </div>
    </div>

    @if((float) $invoice->due_amount > 0)
        <form method="POST" action="{{ route('clinic.billing.pay', $invoice) }}" class="no-print card-surface p-5 flex flex-wrap gap-3 items-end">
            @csrf
            <div><label class="form-label">Collect Balance (₹)</label><input type="number" step="0.01" min="0.01" max="{{ $invoice->due_amount }}" name="amount" value="{{ $invoice->due_amount }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Method</label><select name="payment_method" class="form-input py-2 text-xs"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option></select></div>
            <div><label class="form-label">Reference</label><input type="text" name="reference_number" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary py-2 text-xs">Record Payment</button>
        </form>
    @endif
</div>
@endsection
