@extends('layouts.app')
@section('title', 'Appointments')
@section('header', 'Appointment Calendar & Slot Booking')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('clinic.appointments.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Book Appointment / Walk-in Registration</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Patient *</label><select name="patient_id" required class="form-input py-2 text-xs">@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->patient_code }})</option>@endforeach</select></div>
            <div><label class="form-label">Doctor *</label><select name="doctor_id" required class="form-input py-2 text-xs">@foreach($doctors as $d)<option value="{{ $d->id }}">Dr. {{ $d->name }} ({{ $d->specialization }})</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Date *</label><input type="date" name="appointment_date" value="{{ $date }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Slot Time *</label><input type="time" name="slot_start" value="10:00" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Type *</label><select name="type" class="form-input py-2 text-xs"><option value="new">New Visit</option><option value="follow_up">Follow-up</option><option value="walk_in">Walk-in (Auto Check-in)</option></select></div>
            <div><label class="form-label">Chief Complaint</label><input type="text" name="chief_complaint" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary self-end py-2 text-xs">Book &amp; Generate Token</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-slate-900">Appointments for {{ $date }}</h3>
            <form method="GET" class="flex gap-2">
                <input type="date" name="date" value="{{ $date }}" class="form-input py-1.5 text-xs" onchange="this.form.submit()">
                <a href="{{ route('clinic.queue.display') }}" target="_blank" class="btn-secondary py-1.5 px-3 text-xs">Token Screen</a>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Token / Slot</th><th class="table-th">Patient</th><th class="table-th">Doctor</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
                <tbody>
                    @forelse($appointments as $a)
                        <tr>
                            <td class="table-td font-mono"><strong>#{{ $a->token_number }}</strong> &bull; {{ substr($a->slot_start, 0, 5) }}–{{ substr($a->slot_end, 0, 5) }}</td>
                            <td class="table-td font-semibold"><a href="{{ route('clinic.patients.show', $a->patient) }}" class="hover:text-teal-700">{{ $a->patient?->full_name }}</a></td>
                            <td class="table-td">Dr. {{ $a->doctor?->name }}</td>
                            <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $a->status) }}</td>
                            <td class="table-td text-right whitespace-nowrap space-x-1">
                                @if($a->status === 'scheduled' || $a->status === 'confirmed')
                                    <form method="POST" action="{{ route('clinic.appointments.status', $a) }}" class="inline">
                                        @csrf<input type="hidden" name="status" value="checked_in">
                                        <button type="submit" class="btn-sky py-1 px-2.5 text-xs">Check In</button>
                                    </form>
                                @endif
                                @if(!in_array($a->status, ['completed', 'cancelled'], true))
                                    <form method="POST" action="{{ route('clinic.appointments.consult', $a) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary py-1 px-2.5 text-xs">Consult</button>
                                    </form>
                                    <form method="POST" action="{{ route('clinic.appointments.status', $a) }}" class="inline" onsubmit="return confirm('Cancel this appointment?');">
                                        @csrf<input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No appointments booked for this date.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
