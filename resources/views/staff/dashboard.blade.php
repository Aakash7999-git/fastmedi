@extends('layouts.app')
@section('title', 'Staff Dashboard')
@section('header', 'Staff Workspace')

@section('content')
<div class="space-y-6">
    <div class="card-surface p-6">
        <h2 class="text-xl font-bold text-slate-900">Welcome, {{ $user->name }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ $tenant?->name }} ({{ $tenant?->code }}) &bull; Assigned Role(s):
            <strong class="text-teal-700">{{ $roles->pluck('name')->implode(', ') ?: 'Staff Member' }}</strong>
        </p>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        <div class="card-surface p-5">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Active Branches</h3>
            <div class="space-y-2">
                @forelse($branches as $b)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs">
                        <span class="font-semibold text-slate-800">{{ $b->name }}</span>
                        <span class="font-mono text-slate-500">{{ $b->code }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No branches listed.</p>
                @endforelse
            </div>
        </div>

        <div class="card-surface p-5">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Recent Sign-in Activity</h3>
            <div class="space-y-2">
                @forelse($recentLogins as $login)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs">
                        <span class="font-medium text-slate-700 uppercase">{{ $login->status }}</span>
                        <span class="text-slate-500">{{ $login->ip_address }} &bull; {{ $login->logged_in_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No login activity recorded.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
