@extends('layouts.app')
@section('title', 'Invoice '.$payment->invoice_number)
@section('header', 'Subscription Invoice')

@section('content')
<div class="max-w-2xl mx-auto card-surface p-8 space-y-6">
    <div class="flex items-start justify-between border-b border-slate-200 pb-5">
        <div>
            <h2 class="text-xl font-bold text-slate-900">{{ config('fastmedi.name', 'FastMedi') }}</h2>
            <p class="text-xs text-slate-500">Tax Invoice / Subscription Receipt</p>
        </div>
        <div class="text-right text-xs">
            <p class="font-mono font-bold text-slate-900">{{ $payment->invoice_number }}</p>
            <p class="text-slate-500">{{ $payment->created_at->format('d M Y') }}</p>
            <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $payment->status->badgeClasses() }}">{{ $payment->status->label() }}</span>
        </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4 text-xs">
        <div>
            <p class="font-bold uppercase text-slate-400">Billed To</p>
            <p class="font-semibold text-slate-900 mt-1">{{ $payment->tenant?->name }}</p>
            <p class="text-slate-600">{{ $payment->tenant?->profile?->fullAddress() }}</p>
            @if($payment->tenant?->profile?->gstin)
                <p class="font-mono text-slate-600 mt-0.5">GSTIN: {{ $payment->tenant->profile->gstin }}</p>
            @endif
        </div>
        <div class="sm:text-right">
            <p class="font-bold uppercase text-slate-400">Payment Details</p>
            <p class="text-slate-700 mt-1">Method: {{ strtoupper((string) $payment->payment_method) }}</p>
            <p class="font-mono text-slate-700">Ref: {{ $payment->reference_number ?? '—' }}</p>
        </div>
    </div>

    <table class="w-full text-xs border-t border-b border-slate-200">
        <thead><tr><th class="table-th">Description</th><th class="table-th text-right">Amount</th></tr></thead>
        <tbody>
            <tr>
                <td class="table-td">{{ $payment->plan?->name }} Plan ({{ $payment->billing_cycle->label() }} Subscription)</td>
                <td class="table-td text-right">₹{{ number_format((float) $payment->subtotal, 2) }}</td>
            </tr>
            <tr>
                <td class="table-td">GST ({{ $payment->tax_rate }}%)</td>
                <td class="table-td text-right">₹{{ number_format((float) $payment->tax_amount, 2) }}</td>
            </tr>
            <tr class="font-bold text-slate-900 bg-slate-50">
                <td class="table-td">Total Amount</td>
                <td class="table-td text-right">₹{{ number_format((float) $payment->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="no-print flex items-center justify-between">
        <a href="{{ route('owner.subscription.index') }}" class="btn-secondary text-xs">&larr; Back to Billing</a>
        <button type="button" onclick="window.print()" class="btn-primary text-xs">Print Receipt</button>
    </div>
</div>
@endsection
