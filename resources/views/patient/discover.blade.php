@extends('layouts.app')
@section('title', 'Find Healthcare')
@section('header', 'Discover Verified Healthcare Providers')

@section('content')
<div class="space-y-6">
    <form method="GET" class="card-surface p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[200px]"><label class="form-label">Search Name, City or Specialty</label><input type="text" name="q" value="{{ $search }}" placeholder="e.g. Pune, Cardiology, Pharmacy..." class="form-input py-2 text-xs"></div>
        <div>
            <label class="form-label">Category</label>
            <select name="type" class="form-input py-2 text-xs">
                <option value="">All Providers</option>
                <option value="clinic" @selected($type === 'clinic')>Clinics</option>
                <option value="hospital" @selected($type === 'hospital')>Hospitals</option>
                <option value="pathology_lab" @selected($type === 'pathology_lab')>Pathology Labs</option>
                <option value="medical_store" @selected($type === 'medical_store')>Pharmacies</option>
            </select>
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Search</button>
    </form>

    @if($doctors->isNotEmpty())
        <div class="space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Verified Doctors</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($doctors as $doc)
                    <div class="card-interactive p-5 space-y-2">
                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[10px] font-bold text-sky-700">{{ $doc->specialization }}</span>
                        <h3 class="text-base font-bold text-slate-900">Dr. {{ $doc->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $doc->qualifications }}</p>
                        <p class="text-xs text-slate-600">{{ $doc->tenant?->name }} &bull; ₹{{ number_format((float) $doc->consultation_fee, 0) }}</p>
                        <a href="{{ route('patient.appointments.index') }}" class="btn-primary w-full py-2 text-xs mt-2">Book Appointment</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="space-y-3">
        <h2 class="text-sm font-bold text-slate-900">Active Clinics, Hospitals, Labs &amp; Pharmacies</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($providers as $p)
                <div class="card-surface p-5 space-y-2">
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $p->business_type->badgeClasses() }}">{{ $p->business_type->shortLabel() }}</span>
                    <h3 class="text-base font-bold text-slate-900">{{ $p->name }}</h3>
                    <p class="text-xs text-slate-500">{{ $p->profile?->city }}, {{ $p->profile?->state }}</p>
                    <p class="text-[11px] text-slate-500">{{ $p->profile?->mobile }}</p>
                </div>
            @empty
                <p class="text-slate-400 text-sm col-span-3 text-center py-8">No matching active healthcare providers found.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
