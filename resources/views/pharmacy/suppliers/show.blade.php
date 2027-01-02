@extends('layouts.app')
@section('title', $supplier->name)
@section('header', 'Supplier Ledger — '.$supplier->name)

@section('content')
<div class="space-y-6" x-data="{ editing: false }">
    <div class="card-surface p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-bold text-slate-900">{{ $supplier->name }}</h2>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $supplier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <p class="text-xs text-slate-500">GSTIN: {{ $supplier->gstin ?? '—' }} &bull; DL: {{ $supplier->drug_license_number ?? '—' }} &bull; {{ $supplier->mobile }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" @click="editing = !editing" class="btn-secondary py-1.5 px-3 text-xs">
                    <span x-text="editing ? 'Close Edit' : 'Edit Supplier'"></span>
                </button>
                <form method="POST" action="{{ route('pharmacy.suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete this supplier permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">Delete</button>
                </form>
            </div>
        </div>
        <div class="text-right">
            <p class="text-xs text-slate-500">Outstanding Payable</p>
            <p class="text-2xl font-extrabold text-rose-600">₹{{ number_format((float) $supplier->current_balance, 2) }}</p>
        </div>
    </div>

    <form x-show="editing" x-cloak method="POST" action="{{ route('pharmacy.suppliers.update', $supplier) }}" class="card-surface p-5 space-y-3">
        @csrf
        @method('PUT')
        <h3 class="text-sm font-bold text-slate-900">Edit Supplier Details</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Supplier Name *</label><input type="text" name="name" value="{{ $supplier->name }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Company Name</label><input type="text" name="company_name" value="{{ $supplier->company_name }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Mobile</label><input type="text" name="mobile" value="{{ $supplier->mobile }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Email</label><input type="email" name="email" value="{{ $supplier->email }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">GSTIN</label><input type="text" name="gstin" value="{{ $supplier->gstin }}" class="form-input py-2 text-xs uppercase"></div>
            <div><label class="form-label">Drug License No.</label><input type="text" name="drug_license_number" value="{{ $supplier->drug_license_number }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">City</label><input type="text" name="city" value="{{ $supplier->city }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Payment Terms (Days)</label><input type="number" name="payment_terms_days" value="{{ $supplier->payment_terms_days ?? 30 }}" min="0" class="form-input py-2 text-xs"></div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($supplier->is_active)> Active Supplier</label>
            <button type="submit" class="btn-primary py-2 text-xs">Save Changes</button>
        </div>
    </form>

    <form method="POST" action="{{ route('pharmacy.suppliers.pay', $supplier) }}" class="card-surface p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        @csrf
        <div><label class="form-label">Amount (₹) *</label><input type="number" step="0.01" min="0.01" name="amount" required class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Method *</label><select name="payment_method" class="form-input py-2 text-xs"><option value="bank_transfer">Bank Transfer</option><option value="upi">UPI</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
        <div><label class="form-label">Against Purchase</label><select name="purchase_id" class="form-input py-2 text-xs"><option value="">On Account</option>@foreach($supplier->purchases->where('due_amount', '>', 0) as $p)<option value="{{ $p->id }}">{{ $p->purchase_number }} (Due ₹{{ $p->due_amount }})</option>@endforeach</select></div>
        <div><label class="form-label">Reference #</label><input type="text" name="reference_number" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Record Payment</button>
    </form>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card-surface min-w-0 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Purchase History</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr><th class="table-th">Inv #</th><th class="table-th">Date</th><th class="table-th">Total</th><th class="table-th">Due</th></tr></thead>
                    <tbody>
                        @foreach($supplier->purchases as $p)
                            <tr><td class="table-td font-mono">{{ $p->purchase_number }}</td><td class="table-td">{{ $p->invoice_date->format('d M Y') }}</td><td class="table-td font-semibold">₹{{ $p->grand_total }}</td><td class="table-td text-rose-600">₹{{ $p->due_amount }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-surface min-w-0 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Payment Receipts</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr><th class="table-th">Receipt</th><th class="table-th">Date</th><th class="table-th">Method</th><th class="table-th">Amount</th></tr></thead>
                    <tbody>
                        @foreach($supplier->payments as $pay)
                            <tr><td class="table-td font-mono">{{ $pay->receipt_number }}</td><td class="table-td">{{ $pay->payment_date->format('d M Y') }}</td><td class="table-td uppercase">{{ $pay->payment_method }}</td><td class="table-td font-bold text-emerald-700">₹{{ $pay->amount }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
