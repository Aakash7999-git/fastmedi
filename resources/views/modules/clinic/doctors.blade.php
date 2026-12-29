@extends('layouts.app')
@section('title', 'Doctors')
@section('header', 'Doctors & Consultation Schedules')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('clinic.doctors.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Register Doctor</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Full Name *</label><input type="text" name="name" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Qualifications *</label><input type="text" name="qualifications" placeholder="MBBS, MD" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Specialization *</label><input type="text" name="specialization" placeholder="General Medicine" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Medical Reg. No. *</label><input type="text" name="registration_number" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Department</label><select name="department_id" class="form-input py-2 text-xs"><option value="">General</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Consultation Fee (₹) *</label><input type="number" step="0.01" name="consultation_fee" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Slot Minutes *</label><input type="number" name="slot_duration_minutes" value="15" required class="form-input py-2 text-xs"></div>
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Register Doctor</button>
    </form>

    <div class="grid md:grid-cols-2 gap-4">
        @forelse($doctors as $doc)
            <div class="card-surface p-5 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Dr. {{ $doc->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $doc->qualifications }} &bull; {{ $doc->specialization }}</p>
                        <p class="text-[11px] font-mono text-slate-400">Reg: {{ $doc->registration_number }} &bull; Fee: ₹{{ $doc->consultation_fee }}</p>
                    </div>
                    <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700">{{ $doc->slot_duration_minutes }} min</span>
                </div>

                <div class="flex flex-wrap gap-1.5 text-[10px]">
                    @forelse($doc->schedules as $s)
                        <span class="rounded-lg bg-slate-50 border border-slate-200 px-2 py-1">{{ $s->dayLabel() }} {{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}</span>
                    @empty
                        <span class="text-slate-400">No weekly schedules configured.</span>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('clinic.doctors.schedules.store', $doc) }}" class="pt-3 border-t border-slate-100 flex flex-wrap gap-2 items-center text-xs">
                    @csrf
                    <select name="day_of_week" class="rounded-lg border border-slate-200 px-2 py-1">
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $idx => $d) <option value="{{ $idx }}">{{ $d }}</option> @endforeach
                    </select>
                    <input type="time" name="start_time" value="09:00" class="rounded-lg border border-slate-200 px-2 py-1">
                    <input type="time" name="end_time" value="13:00" class="rounded-lg border border-slate-200 px-2 py-1">
                    <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">Add Slot</button>
                </form>
            </div>
        @empty
            <div class="card-surface p-8 text-center text-slate-400 md:col-span-2">No doctors registered yet.</div>
        @endforelse
    </div>
</div>
@endsection
