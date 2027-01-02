@extends('layouts.app')
@section('title', 'My Appointments')
@section('header', 'Book & Manage Appointments')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('patient.appointments.store') }}" class="card-surface p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        @csrf
        <div class="lg:col-span-2"><label class="form-label">Select Doctor *</label><select name="doctor_id" required class="form-input py-2 text-xs">@foreach($doctors as $d)<option value="{{ $d->id }}">Dr. {{ $d->name }} — {{ $d->specialization }} ({{ $d->tenant?->name }}, ₹{{ number_format((float) $d->consultation_fee, 0) }})</option>@endforeach</select></div>
        <div><label class="form-label">Date *</label><input type="date" name="appointment_date" min="{{ now()->toDateString() }}" value="{{ now()->addDay()->toDateString() }}" required class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Time Slot *</label><input type="time" name="slot_start" value="10:30" required class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Confirm Booking</button>
        <div class="sm:col-span-2 lg:col-span-5"><input type="text" name="chief_complaint" placeholder="Reason for visit (optional)..." class="form-input py-2 text-xs"></div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Ref / Token</th><th class="table-th">Doctor / Clinic</th><th class="table-th">Date &amp; Time</th><th class="table-th">Status</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($appointments as $a)
                        <tr>
                            <td class="table-td font-mono font-semibold">{{ $a->appointment_number }}<div class="text-[10px] text-teal-700">Token #{{ $a->token_number }}</div></td>
                            <td class="table-td font-semibold">Dr. {{ $a->doctor?->name }}<div class="text-[10px] text-slate-400">{{ $a->tenant?->name }}</div></td>
                            <td class="table-td">{{ $a->appointment_date->format('d M Y') }} {{ substr($a->slot_start, 0, 5) }}</td>
                            <td class="table-td uppercase font-bold">{{ str_replace('_', ' ', $a->status) }}</td>
                            <td class="table-td text-right">
                                @if(!in_array($a->status, ['cancelled', 'completed'], true))
                                    <form method="POST" action="{{ route('patient.appointments.cancel', $a->id) }}">@csrf<button type="submit" class="btn-danger py-1 px-2.5 text-xs">Cancel</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No appointments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
