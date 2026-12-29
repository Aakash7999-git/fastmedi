@extends('layouts.app')
@section('title', 'OPD Queue')
@section('header', 'Live OPD Patient Queue')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500">Queue Date: <strong>{{ $date }}</strong></p>
        <a href="{{ route('clinic.queue.display') }}" target="_blank" class="btn-navy py-2 text-xs">Open Waiting Room Display</a>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($queues as $q)
            <div class="card-surface p-5 border-l-4 {{ $q->status === 'in_consultation' ? 'border-l-emerald-500' : ($q->status === 'waiting' ? 'border-l-amber-500' : 'border-l-slate-300') }}">
                <div class="flex items-center justify-between">
                    <span class="text-2xl font-extrabold font-mono text-slate-900">#{{ $q->token_number }}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $q->status) }}</span>
                </div>
                <p class="mt-2 text-sm font-bold text-slate-900">{{ $q->patient?->full_name }}</p>
                <p class="text-xs text-slate-500">Dr. {{ $q->doctor?->name }} &bull; Checked in {{ $q->checked_in_at->format('h:i A') }}</p>
                @if($q->status === 'waiting')
                    <form method="POST" action="{{ route('clinic.appointments.consult', $q->appointment) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn-primary w-full py-1.5 text-xs">Call &amp; Start Consultation</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="card-surface p-10 text-center text-slate-400 sm:col-span-2 lg:col-span-3">No patients currently checked into the OPD queue.</div>
        @endforelse
    </div>
</div>
@endsection
