@extends('layouts.app')
@section('title', 'Sales & Invoices')
@section('header', 'Sales & Invoice History')

@section('content')
<div class="space-y-5">
    <form method="GET" class="card-surface p-4 grid sm:grid-cols-5 gap-3 items-end">
        <div class="sm:col-span-2"><label class="form-label">Search</label><input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, customer, mobile..." class="form-input py-2 text-xs"></div>
        <div><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-input py-2 text-xs"></div>
        <div><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Filter</button>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Invoice</th>
                        <th class="table-th">Date / Branch</th>
                        <th class="table-th">Customer</th>
                        <th class="table-th">Total (₹)</th>
                        <th class="table-th">Due (₹)</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        <tr class="hover:bg-slate-50/70">
                            <td class="table-td font-mono text-xs font-semibold text-teal-700">{{ $sale->invoice_number }}</td>
                            <td class="table-td text-xs">{{ $sale->sale_date->format('d M Y') }}<div class="text-[10px] text-slate-400">{{ $sale->branch?->name }}</div></td>
                            <td class="table-td text-xs">{{ $sale->customer_name }}<div class="text-[10px] text-slate-400">{{ $sale->customer_mobile }}</div></td>
                            <td class="table-td text-xs font-bold">₹{{ number_format((float) $sale->grand_total, 2) }}</td>
                            <td class="table-td text-xs {{ (float) $sale->due_amount > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">₹{{ number_format((float) $sale->due_amount, 2) }}</td>
                            <td class="table-td text-xs uppercase font-semibold">{{ str_replace('_', ' ', $sale->status) }}</td>
                            <td class="table-td text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('pharmacy.sales.invoice', $sale) }}" class="btn-secondary py-1 px-2.5 text-xs">A4</a>
                                <a href="{{ route('pharmacy.sales.invoice', [$sale, 'format' => 'thermal']) }}" class="btn-secondary py-1 px-2.5 text-xs">80mm</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-10 text-center text-slate-400">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $sales->links() }}</div>
    </div>
</div>
@endsection
