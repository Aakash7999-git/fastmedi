@extends('layouts.app')
@section('title', 'Patients')
@section('header', 'Patient Registration & Directory')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('clinic.patients.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Register New Patient</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Full Name *</label><input type="text" name="full_name" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Mobile Number *</label><input type="text" name="mobile" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Gender</label><select name="gender" class="form-input py-2 text-xs"><option value="">Optional</option><option value="Female">Female</option><option value="Male">Male</option><option value="Other">Other</option></select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Blood Group</label><input type="text" name="blood_group" placeholder="e.g. O+" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Emergency Contact</label><input type="text" name="emergency_contact_phone" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary self-end py-2 text-xs">Register Patient</button>
        </div>
        <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="dpdp_consent" value="1"> DPDP consent obtained for storing patient clinical records</label>
    </form>

    <form method="GET" class="flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, UHID, mobile..." class="form-input py-2 text-xs max-w-sm">
        <button type="submit" class="btn-secondary py-2 text-xs">Search</button>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Patient / UHID</th><th class="table-th">Age / Gender</th><th class="table-th">Mobile</th><th class="table-th">Visits</th><th class="table-th text-right">Profile / EMR</th></tr></thead>
                <tbody>
                    @forelse($patients as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="table-td"><a href="{{ route('clinic.patients.show', $p) }}" class="font-semibold text-slate-900 hover:text-teal-700">{{ $p->full_name }}</a><div class="font-mono text-[10px] text-teal-700">{{ $p->patient_code }}</div></td>
                            <td class="table-td">{{ $p->ageLabel() }} {{ $p->gender ? '• '.$p->gender : '' }}</td>
                            <td class="table-td">{{ $p->mobile }}</td>
                            <td class="table-td">{{ $p->appointments_count }} appt &bull; {{ $p->consultations_count }} consult</td>
                            <td class="table-td text-right"><a href="{{ route('clinic.patients.show', $p) }}" class="btn-secondary py-1 px-2.5 text-xs">Open EMR</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No patients registered yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $patients->links() }}</div>
    </div>
</div>
@endsection
