@extends('layouts.app')
@section('title', $patient->full_name)
@section('header', 'Patient Profile & Electronic Medical Record')

@section('content')
<div class="space-y-6" x-data="{ editing: false }">
    <!-- Allergy Warning Strip -->
    @if($patient->allergies->isNotEmpty())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 flex flex-wrap items-center gap-2 text-xs text-rose-800">
            <strong class="uppercase tracking-wide">Known Allergies:</strong>
            @foreach($patient->allergies as $alg)
                <span class="rounded-full bg-white px-2.5 py-0.5 font-semibold ring-1 ring-rose-300">{{ $alg->allergen }} ({{ $alg->severity }})</span>
            @endforeach
        </div>
    @endif

    <div class="card-surface p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="font-mono text-xs font-bold text-teal-700">{{ $patient->patient_code }}</p>
            <h2 class="text-xl font-bold text-slate-900">{{ $patient->full_name }}</h2>
            <p class="text-xs text-slate-500">{{ $patient->ageLabel() }} {{ $patient->gender ? '• '.$patient->gender : '' }} &bull; {{ $patient->mobile }} {{ $patient->blood_group ? '• Blood: '.$patient->blood_group : '' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="editing = !editing" class="btn-secondary py-2 text-xs">
                <span x-text="editing ? 'Close Edit' : 'Edit Patient'"></span>
            </button>
            <a href="{{ route('clinic.appointments.index') }}" class="btn-primary py-2 text-xs">Book Appointment</a>
        </div>
    </div>

    <form x-show="editing" x-cloak method="POST" action="{{ route('clinic.patients.update', $patient) }}" class="card-surface p-5 space-y-3">
        @csrf
        @method('PUT')
        <h3 class="text-sm font-bold text-slate-900">Edit Patient Details</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div><label class="form-label">Full Name *</label><input type="text" name="full_name" value="{{ $patient->full_name }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Mobile *</label><input type="text" name="mobile" value="{{ $patient->mobile }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Email</label><input type="email" name="email" value="{{ $patient->email }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Blood Group</label><input type="text" name="blood_group" value="{{ $patient->blood_group }}" placeholder="O+" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" value="{{ $patient->date_of_birth?->toDateString() }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Gender</label><select name="gender" class="form-input py-2 text-xs"><option value="">—</option><option value="male" @selected($patient->gender === 'male')>Male</option><option value="female" @selected($patient->gender === 'female')>Female</option><option value="other" @selected($patient->gender === 'other')>Other</option></select></div>
            <div><label class="form-label">Emergency Contact</label><input type="text" name="emergency_contact_name" value="{{ $patient->emergency_contact_name }}" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Emergency Phone</label><input type="text" name="emergency_contact_phone" value="{{ $patient->emergency_contact_phone }}" class="form-input py-2 text-xs"></div>
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Save Changes</button>
    </form>

    <div class="grid lg:grid-cols-3 gap-5">
        <!-- Record Vitals -->
        <form method="POST" action="{{ route('clinic.patients.vitals.store', $patient) }}" class="card-surface p-5 space-y-2.5">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Record Vitals</h3>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <input type="text" name="blood_pressure" placeholder="BP (120/80)" class="form-input py-1.5 text-xs">
                <input type="number" name="heart_rate" placeholder="HR (bpm)" class="form-input py-1.5 text-xs">
                <input type="number" step="0.1" name="temperature_c" placeholder="Temp (°C)" class="form-input py-1.5 text-xs">
                <input type="number" name="spo2" placeholder="SpO2 (%)" class="form-input py-1.5 text-xs">
                <input type="number" step="0.1" name="height_cm" placeholder="Height (cm)" class="form-input py-1.5 text-xs">
                <input type="number" step="0.1" name="weight_kg" placeholder="Weight (kg)" class="form-input py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-primary w-full py-2 text-xs">Save Vitals (Auto BMI)</button>
        </form>

        <!-- Record Allergy -->
        <form method="POST" action="{{ route('clinic.patients.allergies.store', $patient) }}" class="card-surface p-5 space-y-2.5">
            @csrf
            <h3 class="text-sm font-bold text-rose-700">Add Allergy Alert</h3>
            <input type="text" name="allergen" required placeholder="Allergen (e.g. Penicillin)" class="form-input py-1.5 text-xs">
            <select name="severity" class="form-input py-1.5 text-xs"><option value="mild">Mild</option><option value="moderate" selected>Moderate</option><option value="severe">Severe</option></select>
            <input type="text" name="reaction" placeholder="Reaction notes" class="form-input py-1.5 text-xs">
            <button type="submit" class="btn-danger w-full py-2 text-xs">Record Allergy</button>
        </form>

        <!-- Add Medical History -->
        <form method="POST" action="{{ route('clinic.patients.histories.store', $patient) }}" class="card-surface p-5 space-y-2.5">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Add Medical History</h3>
            <select name="category" class="form-input py-1.5 text-xs"><option value="condition">Existing Condition</option><option value="surgical">Surgical History</option><option value="medication">Current Medication</option><option value="family">Family History</option><option value="illness">Past Illness</option></select>
            <input type="text" name="title" required placeholder="e.g. Type 2 Diabetes" class="form-input py-1.5 text-xs">
            <input type="text" name="details" placeholder="Details..." class="form-input py-1.5 text-xs">
            <button type="submit" class="btn-secondary w-full py-2 text-xs">Add to Timeline</button>
        </form>
    </div>

    <!-- Vitals Timeline -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Vitals History</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Recorded</th><th class="table-th">BP</th><th class="table-th">HR</th><th class="table-th">Temp</th><th class="table-th">SpO2</th><th class="table-th">BMI</th><th class="table-th">By</th></tr></thead>
                <tbody>
                    @forelse($patient->vitals as $v)
                        <tr>
                            <td class="table-td">{{ $v->recorded_at->format('d M Y H:i') }}</td>
                            <td class="table-td font-semibold">{{ $v->blood_pressure ?? '—' }}</td>
                            <td class="table-td">{{ $v->heart_rate ?? '—' }}</td>
                            <td class="table-td">{{ $v->temperature_c ? $v->temperature_c.'°C' : '—' }}</td>
                            <td class="table-td">{{ $v->spo2 ? $v->spo2.'%' : '—' }}</td>
                            <td class="table-td font-bold text-teal-700">{{ $v->bmi ?? '—' }}</td>
                            <td class="table-td text-slate-500">{{ $v->recorder?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-6 text-center text-slate-400">No vitals recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
