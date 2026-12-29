@extends('layouts.app')
@section('title', $admission->admission_number)
@section('header', 'Inpatient Chart — '.$admission->admission_number)

@section('content')
<div class="space-y-6">
    <div class="card-surface p-6 flex flex-wrap items-center justify-between gap-4 border-l-4 {{ $admission->status === 'discharged' ? 'border-l-slate-400' : 'border-l-indigo-600' }}">
        <div>
            <p class="font-mono text-xs font-bold text-indigo-600">{{ $admission->admission_number }} &bull; {{ strtoupper($admission->status) }}</p>
            <h2 class="text-xl font-bold text-slate-900">{{ $admission->patient?->full_name }}</h2>
            <p class="text-xs text-slate-500">Dr. {{ $admission->doctor?->name }} &bull; {{ $admission->ward?->name }} / Bed <strong>{{ $admission->bed?->bed_number }}</strong> &bull; Admitted {{ $admission->admitted_at->format('d M Y H:i') }}</p>
        </div>
        <a href="{{ route('clinic.patients.show', $admission->patient) }}" class="btn-secondary py-2 text-xs">Full EMR History</a>
    </div>

    @if($admission->status !== 'discharged')
        <div class="grid lg:grid-cols-2 gap-5">
            <!-- Nursing Note -->
            <form method="POST" action="{{ route('hospital.admissions.nursing-notes.store', $admission) }}" class="card-surface p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Record Nursing Note / Shift Handover</h3>
                <select name="shift" class="form-input py-1.5 text-xs"><option value="morning">Morning Shift</option><option value="evening">Evening Shift</option><option value="night">Night Shift</option></select>
                <textarea name="note" rows="2" required placeholder="Clinical observation / care task..." class="form-input text-xs"></textarea>
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_handover" value="1"> Mark as shift handover note</label>
                <button type="submit" class="btn-secondary w-full py-2 text-xs">Save Nursing Note</button>
            </form>

            <!-- Medication Administration Record (MAR) -->
            <form method="POST" action="{{ route('hospital.admissions.medications.store', $admission) }}" class="card-surface p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Medication Administration Record (MAR)</h3>
                <input type="text" name="medicine_name" required placeholder="Medicine & strength *" class="form-input py-1.5 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="dosage" required placeholder="Dosage (e.g. 500mg)" class="form-input py-1.5 text-xs">
                    <input type="text" name="route" value="IV" required placeholder="Route (IV/Oral)" class="form-input py-1.5 text-xs">
                </div>
                <input type="text" name="remarks" placeholder="Remarks..." class="form-input py-1.5 text-xs">
                <button type="submit" class="btn-sky w-full py-2 text-xs">Log Administration</button>
            </form>

            <!-- Bed Transfer -->
            <form method="POST" action="{{ route('hospital.admissions.transfer', $admission) }}" class="card-surface p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Transfer Ward / Bed</h3>
                <select name="to_bed_id" required class="form-input py-2 text-xs">
                    @foreach($availableBeds as $b)<option value="{{ $b->id }}">{{ $b->ward?->name }} — {{ $b->bed_number }}</option>@endforeach
                </select>
                <input type="text" name="reason" placeholder="Reason for transfer..." class="form-input py-1.5 text-xs">
                <button type="submit" class="btn-secondary w-full py-2 text-xs">Execute Transfer</button>
            </form>

            <!-- Discharge -->
            <form method="POST" action="{{ route('hospital.admissions.discharge', $admission) }}" class="card-surface p-5 space-y-3 border-amber-200">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Discharge Patient &amp; Release Bed</h3>
                <input type="text" name="final_diagnosis" required placeholder="Final diagnosis *" class="form-input py-1.5 text-xs">
                <textarea name="treatment_summary" rows="2" required placeholder="Treatment summary *" class="form-input text-xs"></textarea>
                <select name="condition_at_discharge" class="form-input py-1.5 text-xs"><option>Stable</option><option>Improved</option><option>Referred</option></select>
                <button type="submit" class="btn-primary w-full py-2 text-xs">Finalize Discharge Summary</button>
            </form>
        </div>
    @elseif($admission->dischargeSummary)
        <div class="card-surface p-6 space-y-2 text-xs">
            <h3 class="text-sm font-bold text-slate-900">Discharge Summary ({{ $admission->dischargeSummary->condition_at_discharge }})</h3>
            <p><strong>Final Diagnosis:</strong> {{ $admission->dischargeSummary->final_diagnosis }}</p>
            <p><strong>Treatment Summary:</strong> {{ $admission->dischargeSummary->treatment_summary }}</p>
            <p class="text-slate-500">Discharged on {{ $admission->discharged_at?->format('d M Y H:i') }}</p>
        </div>
    @endif

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Nursing Notes</h3></div>
            <div class="p-4 space-y-2.5 text-xs">
                @forelse($admission->nursingNotes as $n)
                    <div class="rounded-lg bg-slate-50 p-3 border border-slate-100">
                        <p class="font-semibold text-slate-800">{{ ucfirst($n->shift) }} Shift {{ $n->is_handover ? '• HANDOVER' : '' }} — {{ $n->nurse?->name }}</p>
                        <p class="text-slate-600 mt-1">{{ $n->note }}</p>
                    </div>
                @empty
                    <p class="text-slate-400 text-center py-4">No nursing notes recorded.</p>
                @endforelse
            </div>
        </div>
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Medication Administration Log</h3></div>
            <div class="p-4 space-y-2.5 text-xs">
                @forelse($admission->medicationAdministrations as $m)
                    <div class="rounded-lg bg-slate-50 p-3 border border-slate-100">
                        <p class="font-semibold text-slate-800">{{ $m->medicine_name }} ({{ $m->dosage }}, {{ $m->route }})</p>
                        <p class="text-slate-500 mt-0.5">{{ $m->administered_at->format('d M Y H:i') }} by {{ $m->administrator?->name }}</p>
                    </div>
                @empty
                    <p class="text-slate-400 text-center py-4">No medications logged yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
