@extends('layouts.app')
@section('title', 'Prescription '.$prescription->prescription_number)
@section('header', 'Digital Prescription (Rx)')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="no-print flex justify-between">
        <a href="{{ route('clinic.prescriptions.index') }}" class="btn-secondary py-2 text-xs">&larr; All Prescriptions</a>
        <button type="button" onclick="window.print()" class="btn-primary py-2 text-xs">Print Prescription / PDF</button>
    </div>

    <div class="card-surface p-8 space-y-6">
        <div class="flex items-start justify-between border-b-2 border-teal-600 pb-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">{{ $tenant->name }}</h2>
                <p class="text-xs text-slate-600">{{ $tenant->profile?->fullAddress() }}</p>
            </div>
            <div class="text-right text-xs">
                <p class="font-bold text-slate-900">Dr. {{ $prescription->doctor?->name }}</p>
                <p class="text-slate-600">{{ $prescription->doctor?->qualifications }}</p>
                <p class="font-mono text-[11px] text-slate-500">Reg: {{ $prescription->doctor?->registration_number }}</p>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-3 text-xs border-b border-slate-100 pb-3">
            <div><strong>Patient:</strong> {{ $prescription->patient?->full_name }} ({{ $prescription->patient?->patient_code }})</div>
            <div class="sm:text-right"><strong>Rx #:</strong> <span class="font-mono">{{ $prescription->prescription_number }}</span> &bull; {{ $prescription->prescription_date->format('d M Y') }}</div>
            @if($prescription->diagnosis)<div class="sm:col-span-2"><strong>Diagnosis:</strong> {{ $prescription->diagnosis }}</div>@endif
        </div>

        <div>
            <p class="text-2xl font-serif font-bold text-teal-700 mb-3">℞</p>
            <table class="w-full text-xs border-t border-b border-slate-200">
                <thead><tr><th class="table-th">Medicine</th><th class="table-th">Dosage</th><th class="table-th">Duration</th><th class="table-th">Instructions</th></tr></thead>
                <tbody>
                    @foreach($prescription->items as $item)
                        <tr>
                            <td class="table-td font-semibold text-slate-900">{{ $item->medicine_name }} {{ $item->strength }}</td>
                            <td class="table-td font-mono">{{ $item->dosage }}</td>
                            <td class="table-td">{{ $item->duration }}</td>
                            <td class="table-td">{{ $item->food_instruction }} {{ $item->notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($prescription->advice)<p class="text-xs text-slate-700"><strong>Advice:</strong> {{ $prescription->advice }}</p>@endif
        @if($prescription->follow_up_date)<p class="text-xs text-teal-700 font-semibold">Next Follow-up: {{ $prescription->follow_up_date->format('d M Y') }}</p>@endif

        <div class="pt-6 flex items-end justify-between text-xs border-t border-slate-100">
            <p class="text-slate-500">Authorized: {{ $prescription->authorized_at?->format('d M Y H:i') ?? 'Draft' }}</p>
            <div class="text-right">
                <p class="font-serif italic text-base text-slate-800">{{ $prescription->doctor?->signature_text ?: 'Dr. '.$prescription->doctor?->name }}</p>
                <p class="text-[10px] text-slate-400">Authorized Medical Practitioner</p>
            </div>
        </div>
    </div>
</div>
@endsection
