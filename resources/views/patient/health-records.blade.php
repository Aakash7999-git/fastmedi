@extends('layouts.app')
@section('title', 'Health Records')
@section('header', 'Centralized Health Records (Read-Only)')

@section('content')
<div class="space-y-6">
    @if($patients->isEmpty())
        <div class="card-surface p-10 text-center text-sm text-slate-500">
            No clinical records are currently linked to your account. When you book an appointment or a provider links your UHID, your history will appear here securely.
        </div>
    @else
        <div class="grid md:grid-cols-2 gap-5">
            <div class="card-surface p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Recorded Consultations</h3>
                @forelse($consultations as $c)
                    <div class="rounded-xl bg-slate-50 p-3 text-xs border border-slate-100">
                        <p class="font-bold text-slate-900">{{ $c->diagnosis_summary ?: 'Consultation' }} — Dr. {{ $c->doctor?->name }}</p>
                        <p class="text-slate-500">{{ $c->consultation_date->format('d M Y') }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No consultations recorded.</p>
                @endforelse
            </div>

            <div class="card-surface p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Released Diagnostic Reports</h3>
                @forelse($reports as $r)
                    <div class="rounded-xl bg-slate-50 p-3 text-xs border border-slate-100 flex justify-between">
                        <div><p class="font-mono font-bold text-slate-900">{{ $r->report_number }}</p><p class="text-slate-500">{{ $r->tenant?->name }}</p></div>
                        <a href="{{ route('laboratory.reports.verify', $r->verification_token) }}" target="_blank" class="text-teal-700 font-semibold">Verify</a>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No released lab reports.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
