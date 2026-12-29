@extends('layouts.app')
@section('title', 'Inventory')
@section('header', 'Live Inventory & Stock Ledger')

@section('content')
<div class="space-y-6">
    <div class="grid sm:grid-cols-3 gap-4">
        <x-stat-card label="Sellable Stock Valuation" :value="'₹'.number_format($valuation, 2)" hint="At batch purchase cost" icon="layers" tone="teal" />
        <x-stat-card label="Tracked Medicines" :value="$medicines->total()" icon="pill" tone="sky" />
        <x-stat-card label="Recent Adjustments" :value="$adjustments->count()" icon="activity" tone="amber" />
    </div>

    <!-- Stock Adjustment Form -->
    <form method="POST" action="{{ route('pharmacy.inventory.adjust') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Audited Stock Adjustment / Damage / Expired Isolation</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="form-label">Batch *</label>
                <select name="batch_id" required class="form-input py-2 text-xs">
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}">{{ $b->medicine?->name }} — {{ $b->batch_number }} ({{ $b->branch?->name }}, Qty: {{ $b->available_quantity }}, Exp: {{ $b->expiry_date->format('m/Y') }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Type *</label>
                <select name="adjustment_type" required class="form-input py-2 text-xs">
                    <option value="increase">Increase (+)</option>
                    <option value="decrease">Decrease (-)</option>
                    <option value="damaged">Damaged (-)</option>
                    <option value="expired">Mark Expired (-)</option>
                    <option value="verification">Physical Verification (Set Qty)</option>
                </select>
            </div>
            <div><label class="form-label">Quantity *</label><input type="number" name="quantity_change" min="0" required class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary py-2 text-xs">Record Adjustment</button>
            <div class="sm:col-span-2 lg:col-span-5"><input type="text" name="reason" required placeholder="Mandatory audit reason (e.g. broken seal, physical count variance)..." class="form-input py-2 text-xs"></div>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Live Stock Summary</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Medicine</th><th class="table-th">Category</th><th class="table-th">Sellable Stock</th><th class="table-th">Expired Stock</th><th class="table-th">Threshold</th></tr></thead>
                <tbody>
                    @foreach($medicines as $m)
                        @php $sell = (int) ($m->sellable_stock ?? 0); $exp = (int) ($m->expired_stock ?? 0); @endphp
                        <tr>
                            <td class="table-td font-semibold text-slate-900">{{ $m->name }}</td>
                            <td class="table-td">{{ $m->category?->name ?? '—' }}</td>
                            <td class="table-td font-bold {{ $sell <= $m->low_stock_threshold ? 'text-amber-700' : 'text-emerald-700' }}">{{ $sell }}</td>
                            <td class="table-td font-semibold {{ $exp > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $exp }}</td>
                            <td class="table-td">{{ $m->low_stock_threshold }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $medicines->links() }}</div>
    </div>

    <!-- Immutable Ledger -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Immutable Inventory Transaction Ledger</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Time</th><th class="table-th">Medicine / Batch</th><th class="table-th">Branch</th><th class="table-th">Type</th><th class="table-th">Change</th><th class="table-th">Balance</th><th class="table-th">Remarks</th></tr></thead>
                <tbody>
                    @forelse($transactions as $t)
                        <tr>
                            <td class="table-td text-slate-500">{{ $t->created_at->format('d M Y H:i') }}</td>
                            <td class="table-td font-semibold">{{ $t->medicine?->name }} <div class="font-mono text-[10px] text-slate-400">{{ $t->batch?->batch_number }}</div></td>
                            <td class="table-td">{{ $t->branch?->name }}</td>
                            <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $t->type) }}</td>
                            <td class="table-td font-bold {{ $t->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->quantity_change >= 0 ? '+' : '' }}{{ $t->quantity_change }}</td>
                            <td class="table-td font-semibold">{{ $t->balance_after }}</td>
                            <td class="table-td text-slate-500">{{ $t->remarks }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-8 text-center text-slate-400">No inventory movements logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
