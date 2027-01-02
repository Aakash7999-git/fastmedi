@extends('layouts.app')
@section('title', 'Hospital Dashboard')
@section('header', 'Hospital IPD & Operations Dashboard')

@section('content')
<div class="space-y-6 animate-fade-up">
    <!-- Real Hospital Ward Photography Banner -->
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 text-white shadow-sm">
        <img src="{{ asset('images/hospital-banner.jpg') }}" alt="Hospital inpatient ward" class="absolute inset-0 h-full w-full object-cover opacity-25">
        <div class="relative px-6 py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-indigo-300">{{ $tenant->code }} &bull; Inpatient Operations</p>
                <h2 class="mt-1 text-2xl font-bold">{{ $tenant->name }}</h2>
                <p class="mt-1 text-xs text-slate-200">Real-time bed occupancy, department capacity, IPD admissions &amp; nursing records.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('hospital.admissions.index') }}" class="btn-primary py-2 text-xs">Admit Patient</a>
                <a href="{{ route('hospital.wards.index') }}" class="btn-sky py-2 text-xs">Ward &amp; Bed Matrix</a>
                <a href="{{ route('hospital.departments.index') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">Departments</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Bed Occupancy" :value="$kpis['occupancy_rate'].'%'" :hint="$kpis['occupied_beds'].' / '.$kpis['total_beds'].' beds occupied'" icon="heart" tone="indigo" />
        <x-stat-card label="Available Beds" :value="$kpis['available_beds']" :hint="$kpis['wards'].' active ward(s)'" icon="check" tone="emerald" />
        <x-stat-card label="Active Admissions" :value="$kpis['active_admissions']" :hint="$kpis['today_discharges'].' discharged today'" icon="users" tone="sky" />
        <x-stat-card label="Departments" :value="$kpis['departments']" hint="Multi-department ready" icon="building" tone="teal" />
    </div>

    <!-- Visual Ward Bed Matrix -->
    <div class="grid md:grid-cols-2 gap-5">
        @forelse($wards as $ward)
            <div class="card-surface p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ $ward->name }}</h3>
                        <p class="text-[11px] text-slate-500 capitalize">{{ str_replace('_', ' ', $ward->ward_type) }} &bull; ₹{{ number_format((float) $ward->daily_charge, 0) }}/day</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-600">{{ $ward->beds->where('status', 'occupied')->count() }}/{{ $ward->beds->count() }} Occupied</span>
                </div>
                <div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                    @foreach($ward->beds as $bed)
                        <div class="rounded-xl p-2 text-center text-[11px] font-mono font-bold border {{ $bed->status === 'occupied' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                            {{ $bed->bed_number }}
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card-surface p-8 text-center text-slate-400 md:col-span-2">No wards created yet. Configure wards and beds to begin IPD operations.</div>
        @endforelse
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Active IPD Admissions</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Admission #</th><th class="table-th">Patient</th><th class="table-th">Doctor</th><th class="table-th">Ward / Bed</th><th class="table-th text-right">Manage</th></tr></thead>
                <tbody>
                    @forelse($admissions as $adm)
                        <tr>
                            <td class="table-td font-mono font-semibold text-indigo-700">{{ $adm->admission_number }}</td>
                            <td class="table-td font-semibold">{{ $adm->patient?->full_name }}</td>
                            <td class="table-td">Dr. {{ $adm->doctor?->name }}</td>
                            <td class="table-td">{{ $adm->ward?->name }} &bull; <span class="font-mono font-bold">{{ $adm->bed?->bed_number }}</span></td>
                            <td class="table-td text-right"><a href="{{ route('hospital.admissions.show', $adm) }}" class="btn-secondary py-1 px-2.5 text-xs">Open Chart</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No active admissions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
