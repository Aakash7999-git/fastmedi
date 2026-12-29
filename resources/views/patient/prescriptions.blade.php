@extends('layouts.app')
@section('title', 'My Prescriptions')
@section('header', 'Digital Prescriptions (Read-Only)')

@section('content')
<div class="space-y-4">
    @forelse($prescriptions as $rx)
        <div class="card-surface p-6 space-y-3">
            <div class="flex flex-wrap justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <p class="font-mono text-xs font-bold text-teal-700">{{ $rx->prescription_number }}</p>
                    <h3 class="text-base font-bold text-slate-900">Dr. {{ $rx->doctor?->name }} — {{ $rx->tenant?->name }}</h3>
                    <p class="text-xs text-slate-500">{{ $rx->prescription_date->format('d M Y') }} {{ $rx->diagnosis ? '• '.$rx->diagnosis : '' }}</p>
                </div>
                <button type="button" onclick="window.print()" class="no-print btn-secondary py-1.5 px-3 text-xs">Print</button>
            </div>
            <ul class="divide-y divide-slate-100 text-xs">
                @foreach($rx->items as $item)
                    <li class="py-2 flex justify-between gap-3">
                        <span class="font-semibold text-slate-900">{{ $item->medicine_name }} {{ $item->strength }}</span>
                        <span class="text-slate-600 font-mono">{{ $item->dosage }} &bull; {{ $item->duration }} &bull; {{ $item->food_instruction }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <div class="card-surface p-10 text-center text-slate-400 text-sm">No finalized doctor prescriptions are linked to your account yet.</div>
    @endforelse
</div>
@endsection
