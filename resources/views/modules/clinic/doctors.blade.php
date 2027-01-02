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
            <div class="card-surface p-5 space-y-3" x-data="{ editing: false, showLeave: false }">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-bold text-slate-900">{{ str_starts_with($doc->name, 'Dr.') ? $doc->name : 'Dr. '.$doc->name }}</h3>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $doc->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $doc->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                        <p class="text-xs text-slate-500">{{ $doc->qualifications }} &bull; {{ $doc->specialization }}</p>
                        <p class="text-[11px] font-mono text-slate-400">Reg: {{ $doc->registration_number }} &bull; Fee: ₹{{ $doc->consultation_fee }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700">{{ $doc->slot_duration_minutes }} min</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="editing = !editing; showLeave = false" class="btn-secondary py-1 px-2.5 text-[11px]">
                        <span x-text="editing ? 'Close Edit' : 'Edit Doctor'"></span>
                    </button>
                    <button type="button" @click="showLeave = !showLeave; editing = false" class="btn-secondary py-1 px-2.5 text-[11px]">
                        <span x-text="showLeave ? 'Close Leave' : 'Record Leave'"></span>
                    </button>
                </div>

                <!-- Edit Doctor -->
                <form x-show="editing" x-cloak method="POST" action="{{ route('clinic.doctors.update', $doc) }}" class="rounded-xl bg-slate-50 p-3 space-y-2 border border-slate-200/80 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-2">
                        <input type="text" name="name" value="{{ $doc->name }}" required placeholder="Name" class="form-input py-1.5 text-xs">
                        <input type="text" name="qualifications" value="{{ $doc->qualifications }}" required placeholder="Qualifications" class="form-input py-1.5 text-xs">
                        <input type="text" name="specialization" value="{{ $doc->specialization }}" required placeholder="Specialization" class="form-input py-1.5 text-xs">
                        <input type="text" name="registration_number" value="{{ $doc->registration_number }}" required placeholder="Reg. No." class="form-input py-1.5 text-xs">
                        <select name="branch_id" required class="form-input py-1.5 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}" @selected($doc->branch_id === $b->id)>{{ $b->name }}</option>@endforeach</select>
                        <select name="department_id" class="form-input py-1.5 text-xs"><option value="">General</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($doc->department_id === $d->id)>{{ $d->name }}</option>@endforeach</select>
                        <input type="number" step="0.01" name="consultation_fee" value="{{ $doc->consultation_fee }}" required placeholder="Fee" class="form-input py-1.5 text-xs">
                        <input type="number" name="slot_duration_minutes" value="{{ $doc->slot_duration_minutes }}" required placeholder="Slot min" class="form-input py-1.5 text-xs">
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" @checked($doc->is_active)> Active</label>
                        <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Save Changes</button>
                    </div>
                </form>

                <!-- Record Leave -->
                <form x-show="showLeave" x-cloak method="POST" action="{{ route('clinic.doctors.leaves.store', $doc) }}" class="rounded-xl bg-amber-50/60 p-3 space-y-2 border border-amber-200/80 text-xs">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-2">
                        <div><label class="form-label">From *</label><input type="date" name="start_date" required class="form-input py-1.5 text-xs"></div>
                        <div><label class="form-label">To *</label><input type="date" name="end_date" required class="form-input py-1.5 text-xs"></div>
                    </div>
                    <input type="text" name="reason" placeholder="Reason (optional)" class="form-input py-1.5 text-xs">
                    <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Save Leave</button>
                </form>

                <!-- Schedules -->
                <div class="flex flex-wrap gap-1.5 text-[10px]">
                    @forelse($doc->schedules as $s)
                        <span class="inline-flex items-center gap-1 rounded-lg bg-slate-50 border border-slate-200 px-2 py-1">
                            {{ $s->dayLabel() }} {{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}
                            <form method="POST" action="{{ route('clinic.doctors.schedules.destroy', [$doc, $s]) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold" title="Remove slot">&times;</button>
                            </form>
                        </span>
                    @empty
                        <span class="text-slate-400">No weekly schedules configured.</span>
                    @endforelse
                </div>

                @if($doc->leaves->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5 text-[10px]">
                        @foreach($doc->leaves as $lv)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-amber-50 border border-amber-200 px-2 py-1 text-amber-800">
                                Leave: {{ \Carbon\Carbon::parse($lv->start_date)->format('d M') }}–{{ \Carbon\Carbon::parse($lv->end_date)->format('d M') }}
                                <form method="POST" action="{{ route('clinic.doctors.leaves.destroy', [$doc, $lv]) }}" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold" title="Remove leave">&times;</button>
                                </form>
                            </span>
                        @endforeach
                    </div>
                @endif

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
