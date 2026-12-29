@extends('layouts.app')
@section('title', $medicine->name)
@section('header', 'Medicine Profile & Batch History')

@section('content')
<div class="space-y-6">
    <div class="card-surface p-6 flex flex-col md:flex-row justify-between gap-6">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-bold text-slate-900">{{ $medicine->name }} {{ $medicine->strength }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $medicine->is_restricted ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">{{ $medicine->prescription_category }}</span>
            </div>
            <p class="text-xs text-slate-500">Generic: {{ $medicine->generic_name ?? '—' }} &bull; Form: {{ $medicine->dosage_form }} &bull; Unit: {{ $medicine->unit_type }}</p>
            <p class="text-xs text-slate-600">MRP: ₹{{ number_format((float) $medicine->mrp, 2) }} &bull; Selling: ₹{{ number_format((float) $medicine->selling_price, 2) }} &bull; GST: {{ $medicine->gst_rate }}% &bull; HSN: {{ $medicine->hsn_code ?? '—' }}</p>
        </div>
        <div class="flex flex-col items-end gap-2">
            @if($barcodeSvg)
                <div class="p-2 border border-slate-200 rounded-xl bg-white">{!! $barcodeSvg !!}</div>
            @endif
            <div class="flex gap-2">
                <a href="{{ route('pharmacy.barcodes.index', ['medicine_id' => $medicine->id]) }}" class="btn-secondary py-1.5 px-3 text-xs">Print Barcodes</a>
                <form method="POST" action="{{ route('pharmacy.medicines.destroy', $medicine) }}" onsubmit="return confirm('Deactivate this medicine?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger py-1.5 px-3 text-xs">Deactivate</button>
                </form>
            </div>
        </div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Batches (FEFO Ordered)</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Batch</th><th class="table-th">Branch</th><th class="table-th">Expiry</th><th class="table-th">Available</th><th class="table-th">Purchase / MRP</th><th class="table-th">Status</th></tr></thead>
            <tbody>
                @forelse($medicine->batches as $b)
                    <tr>
                        <td class="table-td font-mono font-semibold">{{ $b->batch_number }}</td>
                        <td class="table-td">{{ $b->branch?->name }}</td>
                        <td class="table-td {{ $b->isExpired() ? 'text-rose-600 font-bold' : '' }}">{{ $b->expiry_date->format('d M Y') }}</td>
                        <td class="table-td font-bold">{{ $b->available_quantity }}</td>
                        <td class="table-td">₹{{ $b->purchase_price }} / ₹{{ $b->mrp }}</td>
                        <td class="table-td uppercase font-semibold">{{ $b->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-6 text-center text-slate-400">No batches received yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Recent Inventory Movements</h3></div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Date</th><th class="table-th">Type</th><th class="table-th">Batch</th><th class="table-th">Change</th><th class="table-th">Balance</th><th class="table-th">Remarks</th></tr></thead>
            <tbody>
                @forelse($history as $txn)
                    <tr>
                        <td class="table-td text-slate-500">{{ $txn->created_at->format('d M Y H:i') }}</td>
                        <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $txn->type) }}</td>
                        <td class="table-td font-mono">{{ $txn->batch?->batch_number }}</td>
                        <td class="table-td font-bold {{ $txn->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $txn->quantity_change >= 0 ? '+' : '' }}{{ $txn->quantity_change }}</td>
                        <td class="table-td font-semibold">{{ $txn->balance_after }}</td>
                        <td class="table-td text-slate-500">{{ $txn->remarks }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-6 text-center text-slate-400">No transactions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
