@extends('layouts.app')
@section('title', 'Reports & GST')
@section('header', 'Pharmacy Reports, Analytics & GST')

@section('content')
<div class="space-y-6">
    <form method="GET" class="card-surface p-4 flex flex-wrap items-end gap-3">
        <div><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-input py-2 text-xs"></div>
        <div><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Generate Report</button>
    </form>

    <!-- Downloadable Exports -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach([
            ['sales', 'Sales Report (CSV/Excel)', 'Invoice-wise sales, discounts, GST, paid & due'],
            ['purchases', 'Purchase Report (CSV/Excel)', 'Supplier invoices, tax & payables'],
            ['gst', 'GST Slab Summary (CSV/Excel)', 'Taxable value & GST grouped by slab rate'],
            ['expiry', 'Expiry & Stock Report (CSV/Excel)', 'Batch-level expiry dates & stock valuation'],
            ['suppliers', 'Supplier Outstanding (CSV/Excel)', 'Payable balances by supplier'],
            ['customers', 'Customer Outstanding (CSV/Excel)', 'Receivables & loyalty points by customer'],
        ] as [$type, $title, $desc])
            <div class="card-interactive p-5 flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $title }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ $desc }}</p>
                </div>
                <a href="{{ route('pharmacy.reports.export', ['type' => $type, 'from' => $from, 'to' => $to]) }}" class="btn-secondary mt-4 py-2 text-xs">Download CSV / Excel</a>
            </div>
        @endforeach
    </div>

    <!-- GST Slab Table -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">GST Summary by Tax Slab ({{ $from }} to {{ $to }})</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">GST Slab</th><th class="table-th text-right">Taxable Value</th><th class="table-th text-right">Total GST</th><th class="table-th text-right">Invoice Value</th></tr></thead>
                <tbody>
                    @forelse($gstSlabs as $slab)
                        <tr>
                            <td class="table-td font-bold">{{ $slab->gst_rate }}%</td>
                            <td class="table-td text-right">₹{{ number_format((float) $slab->taxable_value, 2) }}</td>
                            <td class="table-td text-right">₹{{ number_format((float) $slab->total_gst, 2) }}</td>
                            <td class="table-td text-right font-bold">₹{{ number_format((float) $slab->invoice_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-td py-6 text-center text-slate-400">No taxable sales in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
