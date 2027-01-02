@extends('layouts.app')
@section('title', 'Inventory & QC')
@section('header', 'Reagents, Equipment & Quality Control')

@section('content')
<div class="space-y-6">
    <div class="grid lg:grid-cols-3 gap-4">
        <form method="POST" action="{{ route('laboratory.operations.inventory.store') }}" class="card-surface p-5 space-y-2.5">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Add Reagent / Consumable</h3>
            <input type="text" name="code" required placeholder="Code (RGT-01)" class="form-input py-1.5 text-xs uppercase">
            <input type="text" name="name" required placeholder="Item Name" class="form-input py-1.5 text-xs">
            <select name="category" class="form-input py-1.5 text-xs"><option>Reagent</option><option>Test Kit</option><option>Collection Tube</option><option>Consumable</option></select>
            <div class="grid grid-cols-2 gap-2">
                <select name="branch_id" class="form-input py-1.5 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                <input type="number" name="quantity" min="0" value="50" required class="form-input py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-primary w-full py-2 text-xs">Add Stock Item</button>
        </form>

        <form method="POST" action="{{ route('laboratory.operations.equipment.store') }}" class="card-surface p-5 space-y-2.5">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Register Equipment</h3>
            <input type="text" name="equipment_code" required placeholder="Code (EQ-01)" class="form-input py-1.5 text-xs uppercase">
            <input type="text" name="name" required placeholder="Analyzer Name" class="form-input py-1.5 text-xs">
            <input type="text" name="department" placeholder="Department" class="form-input py-1.5 text-xs">
            <select name="branch_id" class="form-input py-1.5 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
            <button type="submit" class="btn-secondary w-full py-2 text-xs">Add Equipment</button>
        </form>

        <form method="POST" action="{{ route('laboratory.operations.qc.store') }}" class="card-surface p-5 space-y-2.5">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Log Quality Control (QC)</h3>
            <input type="text" name="control_lot" required placeholder="Control Lot #" class="form-input py-1.5 text-xs">
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="expected_range" required placeholder="Expected (12–16)" class="form-input py-1.5 text-xs">
                <input type="text" name="observed_value" required placeholder="Observed (14.2)" class="form-input py-1.5 text-xs">
            </div>
            <select name="status" class="form-input py-1.5 text-xs"><option value="passed">Passed</option><option value="warning">Warning</option><option value="failed">Failed</option></select>
            <button type="submit" class="btn-sky w-full py-2 text-xs">Record QC Run</button>
        </form>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Lab Consumables &amp; Reagents</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr><th class="table-th">Item</th><th class="table-th">Category</th><th class="table-th">Qty</th></tr></thead>
                    <tbody>
                        @forelse($inventory as $it)<tr><td class="table-td font-semibold">{{ $it->name }}</td><td class="table-td">{{ $it->category }}</td><td class="table-td font-bold">{{ $it->quantity }}</td></tr>@empty<tr><td colspan="3" class="table-td py-6 text-center text-slate-400">No items added.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Recent QC Runs</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr><th class="table-th">Lot</th><th class="table-th">Expected / Observed</th><th class="table-th">Status</th></tr></thead>
                    <tbody>
                        @forelse($qcs as $qc)<tr><td class="table-td font-mono">{{ $qc->control_lot }}</td><td class="table-td">{{ $qc->expected_range }} / <strong>{{ $qc->observed_value }}</strong></td><td class="table-td uppercase font-bold">{{ $qc->status }}</td></tr>@empty<tr><td colspan="3" class="table-td py-6 text-center text-slate-400">No QC records yet.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
