@extends('layouts.app')
@section('title', 'Payments & Receipts')
@section('header', 'Payments, Invoices & Digital Receipts')

@section('content')
<div class="space-y-6">
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Clinic, Hospital &amp; Lab Invoices</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Invoice</th><th class="table-th">Provider</th><th class="table-th">Date</th><th class="table-th">Total</th><th class="table-th">Due</th><th class="table-th">Status</th></tr></thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="table-td font-mono font-semibold">{{ $inv->invoice_number }}</td>
                        <td class="table-td">{{ $inv->tenant?->name }}</td>
                        <td class="table-td">{{ $inv->invoice_date->format('d M Y') }}</td>
                        <td class="table-td font-bold">₹{{ number_format((float) $inv->grand_total, 2) }}</td>
                        <td class="table-td {{ (float) $inv->due_amount > 0 ? 'text-rose-600 font-semibold' : '' }}">₹{{ number_format((float) $inv->due_amount, 2) }}</td>
                        <td class="table-td uppercase font-semibold">{{ $inv->payment_status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-6 text-center text-slate-400">No clinical invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Online Medicine Order Payments</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Order #</th><th class="table-th">Pharmacy</th><th class="table-th">Amount</th><th class="table-th">Method</th><th class="table-th">Payment Status</th></tr></thead>
            <tbody>
                @forelse($orders as $o)
                    <tr><td class="table-td font-mono">{{ $o->order_number }}</td><td class="table-td">{{ $o->pharmacy?->name }}</td><td class="table-td font-bold">₹{{ number_format((float) $o->grand_total, 2) }}</td><td class="table-td uppercase">{{ $o->payment_method }}</td><td class="table-td uppercase font-semibold">{{ $o->payment_status }}</td></tr>
                @empty
                    <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No medicine order payments.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
