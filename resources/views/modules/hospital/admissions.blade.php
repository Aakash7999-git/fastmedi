@extends('layouts.app')
@section('title', 'IPD Admissions')
@section('header', 'Patient Admissions & Bed Allocation')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('hospital.admissions.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Admit Patient (IPD)</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div><label class="form-label">Patient *</label><select name="patient_id" required class="form-input py-2 text-xs">@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->patient_code }})</option>@endforeach</select></div>
            <div><label class="form-label">Attending Doctor *</label><select name="doctor_id" required class="form-input py-2 text-xs">@foreach($doctors as $d)<option value="{{ $d->id }}">Dr. {{ $d->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Available Bed *</label><select name="bed_id" required class="form-input py-2 text-xs">@foreach($availableBeds as $b)<option value="{{ $b->id }}">{{ $b->ward?->name }} — {{ $b->bed_number }} (₹{{ $b->daily_charge }}/day)</option>@endforeach</select></div>
            <button type="submit" class="btn-primary py-2 text-xs">Confirm Admission</button>
            <div class="sm:col-span-2 lg:col-span-4"><input type="text" name="admission_notes" placeholder="Admission reason / clinical notes..." class="form-input py-2 text-xs"></div>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <form method="GET" class="p-4 border-b border-slate-100 flex flex-wrap gap-2 items-center">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search admission # or patient..." class="form-input py-1.5 text-xs max-w-xs">
            <select name="status" class="form-input py-1.5 text-xs max-w-[150px]">
                <option value="">All Status</option>
                <option value="admitted" @selected(request('status') === 'admitted')>Admitted</option>
                <option value="discharged" @selected(request('status') === 'discharged')>Discharged</option>
            </select>
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Filter</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Admission #</th><th class="table-th">Patient</th><th class="table-th">Doctor</th><th class="table-th">Ward / Bed</th><th class="table-th">Status</th><th class="table-th text-right">Chart</th></tr></thead>
                <tbody>
                    @forelse($admissions as $adm)
                        <tr>
                            <td class="table-td font-mono font-semibold text-indigo-700">{{ $adm->admission_number }}</td>
                            <td class="table-td font-semibold">{{ $adm->patient?->full_name }}</td>
                            <td class="table-td">Dr. {{ $adm->doctor?->name }}</td>
                            <td class="table-td">{{ $adm->ward?->name }} / <strong>{{ $adm->bed?->bed_number }}</strong></td>
                            <td class="table-td uppercase font-semibold">{{ $adm->status }}</td>
                            <td class="table-td text-right"><a href="{{ route('hospital.admissions.show', $adm) }}" class="btn-secondary py-1 px-2.5 text-xs">Open Chart</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No IPD admissions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $admissions->links() }}</div>
    </div>
</div>
@endsection
