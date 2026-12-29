@extends('layouts.app')
@section('title', 'Stock Transfers')
@section('header', 'Inter-Branch Stock Transfers')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('pharmacy.transfers.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Transfer Batch Between Branches</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="form-label">Source Batch *</label>
                <select name="source_batch_id" required class="form-input py-2 text-xs">
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}">{{ $b->medicine?->name }} — {{ $b->batch_number }} ({{ $b->branch?->name }}, Avail: {{ $b->available_quantity }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Destination Branch *</label>
                <select name="to_branch_id" required class="form-input py-2 text-xs">
                    @foreach($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="form-label">Quantity *</label><input type="number" name="quantity" min="1" required class="form-input py-2 text-xs"></div>
            <div class="sm:col-span-2 lg:col-span-3"><input type="text" name="notes" placeholder="Optional transfer remarks..." class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary py-2 text-xs">Execute Transfer</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Transfer #</th><th class="table-th">Medicine / Batch</th><th class="table-th">From → To</th><th class="table-th">Qty</th><th class="table-th">Date</th></tr></thead>
            <tbody>
                @forelse($transfers as $tr)
                    <tr>
                        <td class="table-td font-mono font-semibold">{{ $tr->transfer_number }}</td>
                        <td class="table-td">{{ $tr->medicine?->name }} <div class="font-mono text-[10px] text-slate-400">{{ $tr->sourceBatch?->batch_number }}</div></td>
                        <td class="table-td">{{ $tr->fromBranch?->name }} &rarr; <strong>{{ $tr->toBranch?->name }}</strong></td>
                        <td class="table-td font-bold">{{ $tr->quantity }}</td>
                        <td class="table-td text-slate-500">{{ $tr->transferred_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No inter-branch transfers recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-slate-100">{{ $transfers->links() }}</div>
    </div>
</div>
@endsection
