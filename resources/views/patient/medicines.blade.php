@extends('layouts.app')
@section('title', 'Order Medicines')
@section('header', 'Order Medicines Online')

@section('content')
<div class="space-y-6">
    <form method="GET" class="card-surface p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 max-w-sm">
            <label class="form-label">Select Licensed Pharmacy</label>
            <select name="pharmacy_id" class="form-input py-2 text-xs" onchange="this.form.submit()">
                @foreach($pharmacies as $ph)
                    <option value="{{ $ph->id }}" @selected($selectedPharmacyId == $ph->id)>{{ $ph->name }} ({{ $ph->profile?->city }})</option>
                @endforeach
            </select>
        </div>
    </form>

    @if($selectedPharmacyId)
        <form method="POST" action="{{ route('patient.medicines.order') }}" enctype="multipart/form-data" class="card-surface p-5 space-y-4">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $selectedPharmacyId }}">
            <h3 class="text-sm font-bold text-slate-900">Available Medicines (Live Non-Expired Stock)</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr><th class="table-th">Medicine</th><th class="table-th">Rx</th><th class="table-th">Price (₹)</th><th class="table-th">Avail.</th><th class="table-th w-24">Order Qty</th></tr></thead>
                    <tbody>
                        @foreach($medicines as $idx => $m)
                            @php $avail = (int) ($m->sellable_stock ?? 0); @endphp
                            <tr>
                                <td class="table-td font-semibold text-slate-900">{{ $m->name }} {{ $m->strength }}<div class="text-[10px] text-slate-400">{{ $m->generic_name }}</div></td>
                                <td class="table-td"><span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $m->requiresPrescription() ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">{{ $m->prescription_category }}</span></td>
                                <td class="table-td font-bold text-teal-700">₹{{ number_format((float) $m->selling_price, 2) }} <span class="text-[10px] text-slate-400">+{{ $m->gst_rate }}%</span></td>
                                <td class="table-td {{ $avail > 0 ? 'text-emerald-700 font-semibold' : 'text-rose-600' }}">{{ $avail }}</td>
                                <td class="table-td">
                                    <input type="hidden" name="items[{{ $idx }}][medicine_id]" value="{{ $m->id }}">
                                    <input type="number" name="items[{{ $idx }}][quantity]" min="0" max="{{ $avail }}" value="0" @disabled($avail <= 0) class="w-20 rounded border border-slate-200 px-2 py-1 text-center">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-slate-100 items-end">
                <div><label class="form-label">Fulfillment</label><select name="fulfillment_type" class="form-input py-2 text-xs"><option value="delivery">Home Delivery (₹40)</option><option value="pickup">Store Pickup (Free)</option></select></div>
                <div><label class="form-label">Payment Method</label><select name="payment_method" class="form-input py-2 text-xs"><option value="cod">Cash on Delivery</option><option value="upi">UPI</option><option value="card">Card</option></select></div>
                <div><label class="form-label">Prescription (Required for Rx/Sch H)</label><input type="file" name="prescription_file" accept=".pdf,.jpg,.jpeg,.png" class="form-input py-1.5 text-xs"></div>
                <button type="submit" class="btn-primary py-2 text-xs">Place Medicine Order</button>
                <div class="sm:col-span-2 lg:col-span-4"><input type="text" name="delivery_address" placeholder="Delivery address..." class="form-input py-2 text-xs"></div>
            </div>
        </form>
    @endif

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Your Online Medicine Orders</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Order #</th><th class="table-th">Pharmacy</th><th class="table-th">Total</th><th class="table-th">Status</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td class="table-td font-mono font-bold">{{ $o->order_number }}</td>
                            <td class="table-td">{{ $o->pharmacy?->name }}</td>
                            <td class="table-td font-bold">₹{{ number_format((float) $o->grand_total, 2) }}</td>
                            <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $o->status) }}</td>
                            <td class="table-td text-right">
                                @if(in_array($o->status, ['order_placed', 'awaiting_verification'], true))
                                    <form method="POST" action="{{ route('patient.orders.cancel', $o) }}">@csrf<button type="submit" class="btn-danger py-1 px-2.5 text-xs">Cancel</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No medicine orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
