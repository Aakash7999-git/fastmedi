@extends('layouts.app')
@section('title', 'Payments')
@section('header', 'Subscription Payment Transactions')

@section('content')
<div class="card-surface overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-bold text-slate-900">Payment Records &amp; Manual Approvals</h2>
        <form method="GET">
            <select name="status" class="form-input py-1.5 text-xs" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="table-th">Invoice</th>
                    <th class="table-th">Business</th>
                    <th class="table-th">Plan / Cycle</th>
                    <th class="table-th">Total Amount</th>
                    <th class="table-th">Reference</th>
                    <th class="table-th">Status</th>
                    <th class="table-th text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $pay)
                    <tr>
                        <td class="table-td font-mono text-xs font-semibold">{{ $pay->invoice_number }}</td>
                        <td class="table-td text-xs font-medium text-slate-800">{{ $pay->tenant?->name }}</td>
                        <td class="table-td text-xs">{{ $pay->plan?->name }} ({{ $pay->billing_cycle->label() }})</td>
                        <td class="table-td text-xs font-bold">₹{{ number_format((float) $pay->total_amount, 2) }}</td>
                        <td class="table-td text-xs font-mono">{{ $pay->reference_number ?? '—' }} <div class="text-[10px] text-slate-400 font-sans">{{ $pay->payment_method }}</div></td>
                        <td class="table-td">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $pay->status->badgeClasses() }}">{{ $pay->status->label() }}</span>
                        </td>
                        <td class="table-td text-right whitespace-nowrap">
                            @if($pay->status === \App\Enums\PaymentStatus::SUBMITTED)
                                <form method="POST" action="{{ route('super-admin.payments.approve', $pay) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('super-admin.payments.reject', $pay) }}" class="inline ml-1">
                                    @csrf
                                    <input type="hidden" name="reason" value="Payment reference could not be verified.">
                                    <button type="submit" class="btn-danger py-1.5 px-3 text-xs">Reject</button>
                                </form>
                            @else
                                <span class="text-[11px] text-slate-400">{{ $pay->approved_at?->format('d M Y') ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-td py-8 text-center text-slate-400">No payment transactions recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-100">{{ $payments->links() }}</div>
</div>
@endsection
