@extends('layouts.app')
@section('title', 'Batch Management')
@section('header', 'Batch Management (FEFO Ordered)')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('pharmacy.batches.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Add Opening / Manual Batch Stock</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div><label class="form-label">Medicine *</label><select name="medicine_id" required class="form-input py-2 text-xs">@foreach($medicines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Batch Number *</label><input type="text" name="batch_number" required class="form-input py-2 text-xs uppercase"></div>
            <div><label class="form-label">Expiry Date *</label><input type="date" name="expiry_date" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Quantity *</label><input type="number" name="quantity" min="1" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Purchase Price *</label><input type="number" step="0.01" name="purchase_price" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">MRP *</label><input type="number" step="0.01" name="mrp" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Selling Price *</label><input type="number" step="0.01" name="selling_price" required class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary py-2 text-xs">Save Batch</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Medicine</th><th class="table-th">Batch</th><th class="table-th">Branch</th><th class="table-th">Expiry</th><th class="table-th">Avail / Purch</th><th class="table-th">Cost / MRP</th><th class="table-th">Status</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @foreach($batches as $b)
                        <tr class="{{ $b->isExpired() ? 'bg-rose-50/40' : '' }}">
                            <td class="table-td font-semibold text-slate-900">{{ $b->medicine?->name }}</td>
                            <td class="table-td font-mono">{{ $b->batch_number }}</td>
                            <td class="table-td">{{ $b->branch?->name }}</td>
                            <td class="table-td {{ $b->isExpired() ? 'text-rose-700 font-bold' : ($b->isNearExpiry() ? 'text-amber-700 font-semibold' : '') }}">{{ $b->expiry_date->format('d M Y') }}</td>
                            <td class="table-td font-bold">{{ $b->available_quantity }} <span class="text-slate-400 font-normal">/ {{ $b->purchase_quantity }}</span></td>
                            <td class="table-td">₹{{ $b->purchase_price }} / ₹{{ $b->mrp }}</td>
                            <td class="table-td uppercase font-semibold">{{ $b->status }}</td>
                            <td class="table-td text-right whitespace-nowrap">
                                @if(!$b->isExpired())
                                    <form method="POST" action="{{ route('pharmacy.batches.status', $b) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $b->status === 'quarantined' ? 'active' : 'quarantined' }}">
                                        <button type="submit" class="btn-secondary py-1 px-2 text-[11px]">
                                            {{ $b->status === 'quarantined' ? 'Activate' : 'Quarantine' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] font-semibold text-rose-600">Blocked</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $batches->links() }}</div>
    </div>
</div>
@endsection
