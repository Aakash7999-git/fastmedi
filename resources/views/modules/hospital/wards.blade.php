@extends('layouts.app')
@section('title', 'Wards & Beds')
@section('header', 'Hospital Wards & Bed Availability')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('hospital.wards.store') }}" class="card-surface p-5 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        @csrf
        <div><label class="form-label">Ward Name *</label><input type="text" name="name" required placeholder="General Ward A" class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Code *</label><input type="text" name="code" required placeholder="GWA" class="form-input py-2 text-xs uppercase"></div>
        <div><label class="form-label">Type *</label><select name="ward_type" class="form-input py-2 text-xs"><option value="general">General</option><option value="semi_private">Semi-Private</option><option value="private">Private</option><option value="maternity">Maternity</option><option value="pediatric">Pediatric</option></select></div>
        <div><label class="form-label">Branch *</label><select name="branch_id" class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
        <div><label class="form-label">Daily ₹ / Beds</label><div class="flex gap-1.5"><input type="number" step="0.01" name="daily_charge" value="1500" class="form-input py-2 text-xs"><input type="number" name="initial_beds" value="6" min="0" max="50" class="form-input py-2 text-xs w-16"></div></div>
        <button type="submit" class="btn-primary py-2 text-xs">Create Ward</button>
    </form>

    <div class="space-y-4">
        @foreach($wards as $w)
            <div class="card-surface p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900">{{ $w->name }} ({{ $w->code }}) — ₹{{ number_format((float) $w->daily_charge, 0) }}/day</h3>
                    <span class="text-xs text-slate-500">{{ $w->beds->where('status', 'available')->count() }} available / {{ $w->beds->count() }} total</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2.5">
                    @foreach($w->beds as $bed)
                        <div class="rounded-xl p-2.5 border text-center {{ $bed->status === 'occupied' ? 'bg-rose-50 border-rose-200 text-rose-700' : ($bed->status === 'maintenance' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-emerald-50 border-emerald-200 text-emerald-700') }}">
                            <p class="font-mono text-xs font-bold">{{ $bed->bed_number }}</p>
                            <p class="text-[10px] capitalize truncate">{{ $bed->activeAdmission?->patient?->full_name ?? $bed->status }}</p>
                            @if($bed->status !== 'occupied')
                                <form method="POST" action="{{ route('hospital.beds.status', $bed) }}" class="mt-1.5">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $bed->status === 'maintenance' ? 'available' : 'maintenance' }}">
                                    <button type="submit" class="text-[10px] font-semibold underline hover:opacity-80">
                                        {{ $bed->status === 'maintenance' ? 'Mark Available' : 'Maintenance' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('hospital.wards.beds.store', $w) }}" class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
                    @csrf
                    <input type="text" name="bed_number" required placeholder="New bed # (e.g. {{ $w->code }}-07)" class="form-input py-1.5 text-xs max-w-[190px] uppercase">
                    <input type="number" step="0.01" name="daily_charge" placeholder="Daily ₹ ({{ $w->daily_charge }})" class="form-input py-1.5 text-xs max-w-[140px]">
                    <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">+ Add Bed</button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
