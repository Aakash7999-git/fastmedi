@extends('layouts.app')
@section('title', 'Audit & Login Logs')
@section('header', 'System Activity & Security Logs')

@section('content')
<div class="space-y-6">
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Audit Trail</h2>
            <form method="GET" class="flex gap-2">
                <select name="module" class="form-input py-1.5 text-xs">
                    <option value="">All modules</option>
                    @foreach($modules as $m)
                        <option value="{{ $m }}" @selected(request('module') === $m)>{{ str_replace('_', ' ', $m) }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search events..." class="form-input py-1.5 text-xs w-44">
                <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Time</th>
                        <th class="table-th">Actor</th>
                        <th class="table-th">Business</th>
                        <th class="table-th">Event / Module</th>
                        <th class="table-th">Description</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="table-td text-xs whitespace-nowrap text-slate-500">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="table-td text-xs">{{ $log->user?->name ?? 'System' }} @if($log->impersonator)<div class="text-[10px] text-amber-600">via {{ $log->impersonator->name }}</div>@endif</td>
                            <td class="table-td text-xs">{{ $log->tenant?->code ?? 'Platform' }}</td>
                            <td class="table-td text-xs font-mono">{{ $log->event }}</td>
                            <td class="table-td text-xs">{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No audit entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">Recent Login Activities</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Time</th>
                        <th class="table-th">Email</th>
                        <th class="table-th">Status</th>
                        <th class="table-th">IP Address</th>
                        <th class="table-th">Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loginActivities as $act)
                        <tr>
                            <td class="table-td text-xs text-slate-500">{{ $act->logged_in_at->format('d M Y H:i') }}</td>
                            <td class="table-td text-xs font-medium">{{ $act->email }}</td>
                            <td class="table-td text-xs uppercase font-semibold">{{ $act->status }}</td>
                            <td class="table-td text-xs font-mono">{{ $act->ip_address }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $act->failure_reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
