@extends('layouts.app')
@section('title', 'Returns')
@section('header', 'Sales & Purchase Returns')

@section('content')
<div class="space-y-6">
    <!-- Purchase Return to Supplier -->
    <form method="POST" action="{{ route('pharmacy.purchase-returns.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Return Stock to Supplier (Expired / Damaged / Recall)</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="form-label">Batch *</label>
                <select name="batch_id" required class="form-input py-2 text-xs">
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}">{{ $b->medicine?->name }} — {{ $b->batch_number }} (Qty: {{ $b->available_quantity }}, Exp: {{ $b->expiry_date->format('m/Y') }})</option>
                    @endforeach
                </select>
            </div>
            <div><label class="form-label">Supplier *</label><select name="supplier_id" required class="form-input py-2 text-xs">@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Qty *</label><input type="number" min="1" name="quantity" required class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-danger py-2 text-xs">Record Return</button>
            <div class="sm:col-span-2 lg:col-span-5"><input type="text" name="reason" required placeholder="Reason (e.g. Expired batch return, damaged packaging)..." class="form-input py-2 text-xs"></div>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Sales Returns &amp; Credit Notes</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Return / CN #</th><th class="table-th">Invoice</th><th class="table-th">Date</th><th class="table-th">Refund</th><th class="table-th">Method</th><th class="table-th">Reason</th></tr></thead>
            <tbody>
                @forelse($salesReturns as $r)
                    <tr>
                        <td class="table-td font-mono font-semibold">{{ $r->return_number }}<div class="text-[10px] text-teal-700">{{ $r->credit_note_number }}</div></td>
                        <td class="table-td font-mono">{{ $r->sale?->invoice_number }}</td>
                        <td class="table-td">{{ $r->return_date->format('d M Y') }}</td>
                        <td class="table-td font-bold">₹{{ number_format((float) $r->refund_amount, 2) }}</td>
                        <td class="table-td uppercase">{{ str_replace('_', ' ', $r->refund_method) }}</td>
                        <td class="table-td">{{ $r->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-6 text-center text-slate-400">No sales returns recorded. Process returns directly from any invoice page.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Purchase Returns (To Suppliers)</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Return #</th><th class="table-th">Supplier</th><th class="table-th">Medicine / Batch</th><th class="table-th">Qty</th><th class="table-th">Value</th><th class="table-th">Reason</th></tr></thead>
            <tbody>
                @forelse($purchaseReturns as $pr)
                    <tr>
                        <td class="table-td font-mono font-semibold">{{ $pr->return_number }}</td>
                        <td class="table-td">{{ $pr->supplier?->name }}</td>
                        <td class="table-td">{{ $pr->medicine?->name }} ({{ $pr->batch?->batch_number }})</td>
                        <td class="table-td font-bold">{{ $pr->quantity }}</td>
                        <td class="table-td font-semibold">₹{{ number_format((float) $pr->total_amount, 2) }}</td>
                        <td class="table-td">{{ $pr->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-6 text-center text-slate-400">No purchase returns recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
