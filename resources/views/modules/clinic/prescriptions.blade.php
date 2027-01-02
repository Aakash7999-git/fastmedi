@extends('layouts.app')
@section('title', 'Prescriptions')
@section('header', 'Digital Prescriptions (Rx)')

@section('content')
<div class="space-y-6" x-data="{ rows: [{ medicine_name: '', dosage: '1-0-1', duration: '5 days', quantity: 10 }] }">
    <form method="POST" action="{{ route('clinic.prescriptions.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Create New Prescription</h3>
        <div class="grid sm:grid-cols-3 gap-3">
            <div><label class="form-label">Patient *</label><select name="patient_id" required class="form-input py-2 text-xs">@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->patient_code }})</option>@endforeach</select></div>
            <div><label class="form-label">Doctor *</label><select name="doctor_id" required class="form-input py-2 text-xs">@foreach($doctors as $d)<option value="{{ $d->id }}">Dr. {{ $d->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
        </div>
        <input type="text" name="diagnosis" placeholder="Diagnosis" class="form-input py-2 text-xs">
        <template x-for="(row, i) in rows" :key="i">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-50 p-2.5 rounded-xl">
                <input type="text" :name="'items['+i+'][medicine_name]'" x-model="row.medicine_name" required placeholder="Medicine name *" class="form-input py-1.5 text-xs sm:col-span-2">
                <input type="text" :name="'items['+i+'][dosage]'" x-model="row.dosage" placeholder="1-0-1" class="form-input py-1.5 text-xs">
                <input type="text" :name="'items['+i+'][duration]'" x-model="row.duration" placeholder="5 days" class="form-input py-1.5 text-xs">
            </div>
        </template>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="rows.push({ medicine_name: '', dosage: '1-0-1', duration: '5 days', quantity: 10 })" class="btn-secondary py-2 text-xs">+ Add Medicine</button>
            <button type="submit" name="finalize" value="1" class="btn-primary py-2 text-xs">Authorize &amp; Issue Rx</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Rx #</th><th class="table-th">Patient</th><th class="table-th">Doctor</th><th class="table-th">Date</th><th class="table-th">Status</th><th class="table-th text-right">Print</th></tr></thead>
                <tbody>
                    @forelse($prescriptions as $rx)
                        <tr>
                            <td class="table-td font-mono font-semibold text-teal-700">{{ $rx->prescription_number }}</td>
                            <td class="table-td font-semibold">{{ $rx->patient?->full_name }}</td>
                            <td class="table-td">Dr. {{ $rx->doctor?->name }}</td>
                            <td class="table-td">{{ $rx->prescription_date->format('d M Y') }}</td>
                            <td class="table-td uppercase font-semibold">{{ $rx->status }}</td>
                            <td class="table-td text-right"><a href="{{ route('clinic.prescriptions.show', $rx) }}" class="btn-secondary py-1 px-2.5 text-xs">View / Print</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No prescriptions issued yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $prescriptions->links() }}</div>
    </div>
</div>
@endsection
