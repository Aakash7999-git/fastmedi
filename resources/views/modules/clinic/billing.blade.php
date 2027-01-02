@extends('layouts.app')
@section('title', 'Clinical Billing')
@section('header', 'Clinic & Hospital Billing')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('clinic.billing.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Generate Patient Invoice</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div><label class="form-label">Patient *</label><select name="patient_id" required class="form-input py-2 text-xs">@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach</select></div>
            <div><label class="form-label">Doctor</label><select name="doctor_id" class="form-input py-2 text-xs"><option value="">Optional</option>@foreach($doctors as $d)<option value="{{ $d->id }}">Dr. {{ $d->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Paid Now (₹)</label><input type="number" step="0.01" min="0" name="paid_amount" value="0" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Method</label><select name="payment_method" class="form-input py-2 text-xs"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option></select></div>
        </div>
        <div class="grid sm:grid-cols-5 gap-2 items-end bg-slate-50 p-3 rounded-xl">
            <select name="items[0][category]" class="form-input py-1.5 text-xs"><option value="consultation">Consultation</option><option value="registration">Registration</option><option value="procedure">Procedure</option><option value="room">Room / Bed</option><option value="nursing">Nursing</option></select>
            <input type="text" name="items[0][description]" required placeholder="Service description *" class="form-input py-1.5 text-xs sm:col-span-2">
            <input type="number" min="1" name="items[0][quantity]" value="1" required class="form-input py-1.5 text-xs">
            <input type="number" step="0.01" min="0" name="items[0][unit_price]" required placeholder="Fee (₹) *" class="form-input py-1.5 text-xs">
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Generate Invoice</button>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Invoice</th><th class="table-th">Patient</th><th class="table-th">Total</th><th class="table-th">Due</th><th class="table-th">Status</th><th class="table-th text-right">View</th></tr></thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr>
                            <td class="table-td font-mono font-semibold text-teal-700">{{ $inv->invoice_number }}</td>
                            <td class="table-td font-semibold">{{ $inv->patient?->full_name }}</td>
                            <td class="table-td font-bold">₹{{ number_format((float) $inv->grand_total, 2) }}</td>
                            <td class="table-td {{ (float) $inv->due_amount > 0 ? 'text-rose-600 font-semibold' : '' }}">₹{{ number_format((float) $inv->due_amount, 2) }}</td>
                            <td class="table-td uppercase font-semibold">{{ $inv->payment_status }}</td>
                            <td class="table-td text-right"><a href="{{ route('clinic.billing.show', $inv) }}" class="btn-secondary py-1 px-2.5 text-xs">Receipt</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No invoices generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $invoices->links() }}</div>
    </div>
</div>
@endsection
