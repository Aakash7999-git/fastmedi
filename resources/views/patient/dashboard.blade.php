@extends('layouts.app')
@section('title', 'Patient Portal')
@section('header', 'Patient Portal (Foundation)')

@section('content')
<div class="space-y-6">
    <div class="card-surface p-6 border-l-4 border-l-sky-600">
        <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">Phase 7–8 Portal Foundation</span>
        <h2 class="mt-3 text-xl font-bold text-slate-900">Your Connected Healthcare Profiles</h2>
        <p class="mt-1 text-sm text-slate-600">Protected by tenant isolation and DPDP consent tracking. Appointments, prescriptions, bills, and lab reports will connect here in future phases.</p>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        @forelse($profiles as $profile)
            <div class="card-surface p-5">
                <p class="text-xs font-bold text-teal-600 uppercase">{{ $profile->tenant?->name }}</p>
                <h3 class="mt-1 text-base font-bold text-slate-900">{{ $profile->full_name }}</h3>
                <p class="text-xs font-mono text-slate-500 mt-0.5">UHID: {{ $profile->uhid }}</p>
                <p class="text-xs text-slate-500 mt-2">Branch: {{ $profile->branch?->name ?? 'Main' }} &bull; Consent: {{ $profile->dpdp_consent_given ? 'Recorded' : 'Pending' }}</p>
            </div>
        @empty
            <div class="card-surface p-6 text-sm text-slate-500 md:col-span-2">
                No linked patient profiles yet. Once your clinic, hospital, pharmacy, or lab links your UHID, it will appear securely here.
            </div>
        @endforelse
    </div>
</div>
@endsection
