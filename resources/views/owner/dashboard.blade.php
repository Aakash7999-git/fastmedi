@extends('layouts.app')
@section('title', 'Business Dashboard')
@section('header', $tenant->name.' — Overview')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-teal-600 via-teal-600 to-sky-600 p-6 text-white shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-teal-100">{{ $tenant->business_type->label() }} &bull; {{ $tenant->code }}</p>
            <h2 class="mt-1 text-2xl font-bold">{{ $tenant->name }}</h2>
            <p class="mt-1 text-sm text-teal-50">
                Multi-tenant isolated workspace ready.
                @if($subscription)
                    Current Plan: <strong>{{ $subscription->plan?->name }}</strong>
                    @if($subscription->daysRemaining() !== null)
                        ({{ $subscription->daysRemaining() }} days remaining)
                    @endif
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route($tenant->business_type->moduleRoute()) }}" class="rounded-xl bg-white px-4 py-2 text-xs font-bold text-teal-700 shadow-xs hover:bg-teal-50 transition">
                Open {{ $tenant->business_type->shortLabel() }} Panel
            </a>
            <a href="{{ route('owner.settings.index') }}" class="rounded-xl bg-white/15 px-4 py-2 text-xs font-semibold text-white ring-1 ring-white/25 hover:bg-white/25 transition">
                Business Settings
            </a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Branches Used"
            :value="$stats['branches'].' / '.($stats['branch_limit'] < 0 ? '∞' : $stats['branch_limit'])"
            :hint="$stats['active_branches'].' active'"
            icon="branch" tone="teal" />
        <x-stat-card label="Staff Accounts"
            :value="$stats['staff'].' / '.($stats['user_limit'] < 0 ? '∞' : $stats['user_limit'])"
            hint="Tenant-isolated users"
            icon="users" tone="sky" />
        <x-stat-card label="Verification Docs"
            :value="$stats['verified_documents'].' / '.$stats['documents']"
            hint="Private encrypted storage"
            icon="document" tone="indigo" />
        <x-stat-card label="Patient Profiles"
            :value="$stats['patients']"
            hint="Portal foundation records"
            icon="heart" tone="cyan" />
    </div>

    <div class="grid lg:grid-cols-12 gap-5">
        <!-- Branches Overview -->
        <div class="card-surface overflow-hidden lg:col-span-7">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Your Branches</h3>
                <a href="{{ route('owner.branches.index') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">Manage branches &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="table-th">Branch</th>
                            <th class="table-th">City</th>
                            <th class="table-th">Manager</th>
                            <th class="table-th">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($branches as $branch)
                            <tr>
                                <td class="table-td">
                                    <p class="font-semibold text-slate-900 text-xs">{{ $branch->name }} @if($branch->is_main)<span class="ml-1 rounded bg-teal-50 px-1.5 py-0.5 text-[10px] text-teal-700">Main</span>@endif</p>
                                    <p class="text-[11px] font-mono text-slate-500">{{ $branch->code }}</p>
                                </td>
                                <td class="table-td text-xs">{{ $branch->city ?? '—' }}</td>
                                <td class="table-td text-xs">{{ $branch->manager_name ?? '—' }}</td>
                                <td class="table-td">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-td py-6 text-center text-slate-400">No branches configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card-surface p-5 lg:col-span-5">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Recent Business Activity</h3>
            <div class="space-y-3">
                @forelse($recentLogs as $log)
                    <div class="flex items-start gap-2.5 pb-3 border-b border-slate-100 last:border-0 last:pb-0">
                        <span class="mt-1.5 h-2 w-2 rounded-full bg-sky-500 shrink-0"></span>
                        <div>
                            <p class="text-xs font-medium text-slate-800">{{ $log->description }}</p>
                            <p class="text-[11px] text-slate-400">{{ $log->user?->name ?? 'System' }} &bull; {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">No activity logged yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
