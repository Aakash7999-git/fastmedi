@extends('layouts.app')
@section('title', $title)
@section('header', $title)

@section('content')
<div class="space-y-6">
    <div class="card-surface p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-l-4 border-l-teal-600">
        <div class="max-w-3xl">
            <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-600/20">{{ $phaseBadge }}</span>
            <h2 class="mt-3 text-2xl font-bold text-slate-900">{{ $title }}</h2>
            <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $description }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('owner.branches.index') }}" class="btn-secondary text-xs">Manage Branches</a>
            <a href="{{ route('owner.staff.index') }}" class="btn-primary text-xs">Manage Staff</a>
        </div>
    </div>

    <div class="grid sm:grid-cols-3 gap-4">
        <x-stat-card label="Active Branches" :value="$branchCount" icon="branch" tone="teal" />
        <x-stat-card label="Assigned Staff" :value="$staffCount" icon="users" tone="sky" />
        <x-stat-card label="Patient Profiles" :value="$patientCount" hint="DPDP foundation ready" icon="heart" tone="indigo" />
    </div>

    <div class="card-surface p-6">
        <h3 class="text-sm font-bold text-slate-900 mb-4">Planned Capabilities on This Foundation</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($roadmapItems as $item)
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-slate-800">{{ $item['label'] }}</span>
                    <span class="rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold text-teal-700 ring-1 ring-teal-200 shrink-0">{{ $item['phase'] }}</span>
                </div>
            @endforeach
        </div>
        <p class="mt-5 text-xs text-slate-500">
            Phase 1 intentionally establishes tenant isolation, RBAC, branch architecture, subscription limits, document verification, and security without prematurely building full clinical/inventory workflows.
        </p>
    </div>
</div>
@endsection
