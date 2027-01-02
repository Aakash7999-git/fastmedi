@extends('layouts.app')
@section('title', 'Purchases')
@section('header', 'Purchase Management & Goods Receipt')

@section('content')
<div class="space-y-6" x-data="{ rows: [{ medicine_id: '{{ $medicines->first()?->id }}', batch_number: '', expiry_date: '', quantity: 10, purchase_price: '', mrp: '', selling_price: '', gst_rate: 12 }] }">
    <form method="POST" action="{{ route('pharmacy.purchases.store') }}" class="card-surface p-5 space-y-4">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Record Purchase Invoice</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div><label class="form-label">Supplier *</label><select name="supplier_id" required class="form-input py-2 text-xs">@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Supplier Invoice # *</label><input type="text" name="supplier_invoice_number" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Invoice Date *</label><input type="date" name="invoice_date" value="{{ now()->toDateString() }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Initial Paid (₹)</label><input type="number" step="0.01" min="0" name="initial_paid_amount" value="0" class="form-input py-2 text-xs"></div>
        </div>

        <div class="space-y-2 border-t border-slate-100 pt-3">
            <template x-for="(row, i) in rows" :key="i">
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-9 gap-2 items-end bg-slate-50 p-3 rounded-xl border border-slate-200/70">
                    <div class="col-span-2"><label class="form-label text-[10px]">Medicine</label><select :name="'items['+i+'][medicine_id]'" x-model="row.medicine_id" required class="form-input py-1.5 text-xs">@foreach($medicines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
                    <div><label class="form-label text-[10px]">Batch *</label><input type="text" :name="'items['+i+'][batch_number]'" x-model="row.batch_number" required class="form-input py-1.5 text-xs uppercase"></div>
                    <div><label class="form-label text-[10px]">Expiry *</label><input type="date" :name="'items['+i+'][expiry_date]'" x-model="row.expiry_date" required class="form-input py-1.5 text-xs"></div>
                    <div><label class="form-label text-[10px]">Qty *</label><input type="number" min="1" :name="'items['+i+'][quantity]'" x-model="row.quantity" required class="form-input py-1.5 text-xs"></div>
                    <div><label class="form-label text-[10px]">Cost ₹ *</label><input type="number" step="0.01" :name="'items['+i+'][purchase_price]'" x-model="row.purchase_price" required class="form-input py-1.5 text-xs"></div>
                    <div><label class="form-label text-[10px]">MRP ₹ *</label><input type="number" step="0.01" :name="'items['+i+'][mrp]'" x-model="row.mrp" required class="form-input py-1.5 text-xs"></div>
                    <div><label class="form-label text-[10px]">Sell ₹ *</label><input type="number" step="0.01" :name="'items['+i+'][selling_price]'" x-model="row.selling_price" required class="form-input py-1.5 text-xs"></div>
                    <div><label class="form-label text-[10px]">GST %</label><input type="number" step="0.01" :name="'items['+i+'][gst_rate]'" x-model="row.gst_rate" class="form-input py-1.5 text-xs"></div>
                </div>
            </template>
            <button type="button" @click="rows.push({ medicine_id: '{{ $medicines->first()?->id }}', batch_number: '', expiry_date: '', quantity: 10, purchase_price: '', mrp: '', selling_price: '', gst_rate: 12 })" class="btn-secondary py-1.5 px-3 text-xs">+ Add Line Item</button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700"><input type="checkbox" name="confirm_immediately" value="1" checked> Confirm receipt immediately &amp; update batch stock</label>
            <button type="submit" class="btn-primary text-xs">Save Purchase Invoice</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Purchase #</th><th class="table-th">Supplier / Inv</th><th class="table-th">Date</th><th class="table-th">Grand Total</th><th class="table-th">Due</th><th class="table-th">Status</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($purchases as $p)
                        <tr>
                            <td class="table-td font-mono font-semibold">{{ $p->purchase_number }}</td>
                            <td class="table-td">{{ $p->supplier?->name }}<div class="text-[10px] font-mono text-slate-400">Inv: {{ $p->supplier_invoice_number }}</div></td>
                            <td class="table-td">{{ $p->invoice_date->format('d M Y') }}</td>
                            <td class="table-td font-bold">₹{{ number_format((float) $p->grand_total, 2) }}</td>
                            <td class="table-td {{ (float) $p->due_amount > 0 ? 'text-rose-600 font-semibold' : '' }}">₹{{ number_format((float) $p->due_amount, 2) }}</td>
                            <td class="table-td uppercase font-semibold">{{ $p->status }}</td>
                            <td class="table-td text-right">
                                @if($p->status === 'draft')
                                    <form method="POST" action="{{ route('pharmacy.purchases.confirm', $p) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary py-1 px-2.5 text-xs">Confirm &amp; Stock In</button>
                                    </form>
                                @else
                                    <span class="text-emerald-600 font-semibold">Confirmed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-8 text-center text-slate-400">No purchase invoices recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $purchases->links() }}</div>
    </div>
</div>
@endsection
