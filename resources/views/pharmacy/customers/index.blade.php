@extends('layouts.app')
@section('title', 'Customers')
@section('header', 'Customer Management & Ledgers')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('pharmacy.customers.store') }}" class="card-surface p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        @csrf
        <div><label class="form-label">Name *</label><input type="text" name="name" required class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Mobile</label><input type="text" name="mobile" class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Email</label><input type="email" name="email" class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Credit Limit (₹)</label><input type="number" step="0.01" name="credit_limit" value="0" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Add Customer</button>
        <label class="sm:col-span-2 lg:col-span-5 flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="dpdp_consent" value="1"> Customer DPDP consent obtained for storing contact &amp; purchase history</label>
    </form>

    <div class="card-surface overflow-hidden">
        <form method="GET" class="p-4 border-b border-slate-100 flex flex-wrap gap-2 items-center">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, mobile, email..." class="form-input py-1.5 text-xs max-w-xs">
            <select name="status" class="form-input py-1.5 text-xs max-w-[140px]">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('pharmacy.customers.index') }}" class="text-xs text-slate-500 hover:text-slate-700">Reset</a>
            @endif
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
            <thead><tr><th class="table-th">Customer</th><th class="table-th">Contact</th><th class="table-th">Invoices</th><th class="table-th">Loyalty Pts</th><th class="table-th">Due Balance</th><th class="table-th text-right">Ledger</th></tr></thead>
            <tbody>
                @forelse($customers as $c)
                    <tr>
                        <td class="table-td font-semibold text-slate-900">{{ $c->name }}</td>
                        <td class="table-td">{{ $c->mobile ?? '—' }}<div class="text-[10px] text-slate-400">{{ $c->email }}</div></td>
                        <td class="table-td">{{ $c->sales_count }}</td>
                        <td class="table-td font-semibold text-teal-700">{{ $c->loyalty_points }}</td>
                        <td class="table-td font-bold {{ (float) $c->current_balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">₹{{ number_format((float) $c->current_balance, 2) }}</td>
                        <td class="table-td text-right"><a href="{{ route('pharmacy.customers.show', $c) }}" class="btn-secondary py-1 px-2.5 text-xs">Ledger</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No customers registered yet.</td></tr>
                @endforelse
            </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
