@extends('layouts.app')
@section('title', 'Consultation Workspace')
@section('header', 'Doctor Consultation & EMR Workspace')

@section('content')
<div class="space-y-5" x-data="{ rxRows: [{ medicine_name: '', dosage: '1-0-1', frequency: 'Twice Daily', duration: '5 days', quantity: 10, food_instruction: 'After Food' }] }">
    @if($consultation->patient->allergies->isNotEmpty())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 flex flex-wrap gap-2 items-center">
            <strong class="uppercase">Allergy Alert:</strong>
            @foreach($consultation->patient->allergies as $alg)
                <span class="rounded-full bg-white px-2.5 py-0.5 font-bold ring-1 ring-rose-300">{{ $alg->allergen }} ({{ $alg->severity }})</span>
            @endforeach
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <!-- Left: Clinical Notes Form -->
        <form method="POST" action="{{ route('clinic.consultations.update', $consultation) }}" class="card-surface p-6 space-y-4 lg:col-span-7">
            @csrf @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ $consultation->patient->full_name }}</h2>
                    <p class="text-xs text-slate-500">{{ $consultation->patient->patient_code }} &bull; Dr. {{ $consultation->doctor->name }} &bull; Version {{ $consultation->version }}</p>
                </div>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase bg-sky-50 text-sky-700">{{ str_replace('_', ' ', $consultation->status) }}</span>
            </div>

            <div><label class="form-label">Symptoms / Chief Complaints</label><textarea name="symptoms" rows="2" class="form-input text-xs">{{ old('symptoms', $consultation->symptoms) }}</textarea></div>
            <div><label class="form-label">Clinical Observations</label><textarea name="clinical_observations" rows="3" class="form-input text-xs">{{ old('clinical_observations', $consultation->clinical_observations) }}</textarea></div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2"><label class="form-label">Diagnosis</label><input type="text" name="diagnosis_summary" value="{{ old('diagnosis_summary', $consultation->diagnosis_summary) }}" class="form-input text-xs"></div>
                <div><label class="form-label">ICD Code (Optional)</label><input type="text" name="icd_code" class="form-input text-xs font-mono" placeholder="e.g. J06.9"></div>
            </div>
            <div><label class="form-label">Treatment Plan</label><textarea name="treatment_plan" rows="2" class="form-input text-xs">{{ old('treatment_plan', $consultation->treatment_plan) }}</textarea></div>
            <div><label class="form-label">Investigations Recommended</label><input type="text" name="investigations_recommended" value="{{ old('investigations_recommended', $consultation->investigations_recommended) }}" class="form-input text-xs" placeholder="e.g. CBC, CRP, HbA1c"></div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="form-label">Follow-up Date</label><input type="date" name="follow_up_date" value="{{ old('follow_up_date', $consultation->follow_up_date?->toDateString()) }}" class="form-input text-xs"></div>
                <div><label class="form-label">Follow-up Notes</label><input type="text" name="follow_up_notes" value="{{ old('follow_up_notes', $consultation->follow_up_notes) }}" class="form-input text-xs"></div>
            </div>
            <div class="flex flex-wrap gap-2 pt-2">
                <button type="submit" class="btn-secondary text-xs">Save Draft Notes</button>
                <button type="submit" name="complete" value="1" class="btn-primary text-xs">Complete Consultation</button>
            </div>
        </form>

        <!-- Right: Quick Digital Prescription Builder -->
        <form method="POST" action="{{ route('clinic.prescriptions.store') }}" class="card-surface p-5 space-y-3 lg:col-span-5">
            @csrf
            <input type="hidden" name="branch_id" value="{{ $consultation->branch_id }}">
            <input type="hidden" name="doctor_id" value="{{ $consultation->doctor_id }}">
            <input type="hidden" name="patient_id" value="{{ $consultation->patient_id }}">
            <input type="hidden" name="consultation_id" value="{{ $consultation->id }}">
            <h3 class="text-sm font-bold text-slate-900">Issue Digital Prescription (Rx)</h3>
            <input type="text" name="diagnosis" value="{{ $consultation->diagnosis_summary }}" placeholder="Diagnosis" class="form-input py-1.5 text-xs">

            <template x-for="(row, i) in rxRows" :key="i">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-2.5 space-y-1.5 text-xs">
                    <input type="text" :name="'items['+i+'][medicine_name]'" x-model="row.medicine_name" required placeholder="Medicine name & strength *" class="form-input py-1.5 text-xs">
                    <div class="grid grid-cols-3 gap-1.5">
                        <input type="text" :name="'items['+i+'][dosage]'" x-model="row.dosage" placeholder="1-0-1" class="form-input py-1 text-xs">
                        <input type="text" :name="'items['+i+'][duration]'" x-model="row.duration" placeholder="5 days" class="form-input py-1 text-xs">
                        <input type="number" min="1" :name="'items['+i+'][quantity]'" x-model="row.quantity" class="form-input py-1 text-xs">
                    </div>
                </div>
            </template>
            <button type="button" @click="rxRows.push({ medicine_name: '', dosage: '1-0-1', frequency: 'Twice Daily', duration: '5 days', quantity: 10, food_instruction: 'After Food' })" class="btn-secondary py-1.5 text-xs w-full">+ Add Medicine</button>
            <textarea name="advice" rows="2" placeholder="Dietary / lifestyle advice..." class="form-input text-xs"></textarea>
            <button type="submit" name="finalize" value="1" class="btn-primary w-full py-2 text-xs">Authorize &amp; Generate Rx PDF</button>
        </form>
    </div>
</div>
@endsection
