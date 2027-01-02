@extends('layouts.app')
@section('title', 'Suppliers')
@section('header', 'Supplier Management & Ledgers')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('pharmacy.suppliers.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Add Supplier</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Supplier Name *</label><input type="text" name="name" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Company Name</label><input type="text" name="company_name" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Mobile</label><input type="text" name="mobile" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">GSTIN</label><input type="text" name="gstin" class="form-input py-2 text-xs uppercase"></div>
            <div><label class="form-label">Drug License No.</label><input type="text" name="drug_license_number" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">City</label><input type="text" name="city" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Opening Balance (₹)</label><input type="number" step="0.01" name="opening_balance" value="0" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary self-end py-2 text-xs">Add Supplier</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <form method="GET" class="p-4 border-b border-slate-100 flex flex-wrap gap-2 items-center">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, company, mobile, GSTIN, city..." class="form-input py-1.5 text-xs max-w-xs">
            <select name="status" class="form-input py-1.5 text-xs max-w-[140px]">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('pharmacy.suppliers.index') }}" class="text-xs text-slate-500 hover:text-slate-700">Reset</a>
            @endif
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
            <thead><tr><th class="table-th">Supplier</th><th class="table-th">Contact</th><th class="table-th">GSTIN / DL</th><th class="table-th">Purchases</th><th class="table-th">Payable Balance</th><th class="table-th text-right">Ledger</th></tr></thead>
            <tbody>
                @forelse($suppliers as $s)
                    <tr>
                        <td class="table-td font-semibold text-slate-900">{{ $s->name }}<div class="text-[10px] text-slate-400">{{ $s->company_name }}</div></td>
                        <td class="table-td">{{ $s->mobile ?? '—' }}<div class="text-[10px] text-slate-400">{{ $s->city }}</div></td>
                        <td class="table-td font-mono text-[11px]">{{ $s->gstin ?? '—' }}</td>
                        <td class="table-td">{{ $s->purchases_count }}</td>
                        <td class="table-td font-bold {{ (float) $s->current_balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">₹{{ number_format((float) $s->current_balance, 2) }}</td>
                        <td class="table-td text-right"><a href="{{ route('pharmacy.suppliers.show', $s) }}" class="btn-secondary py-1 px-2.5 text-xs">View Ledger</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No suppliers added yet.</td></tr>
                @endforelse
            </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $suppliers->links() }}</div>
    </div>
</div>
@endsection
