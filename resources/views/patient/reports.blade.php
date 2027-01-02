@extends('layouts.app')
@section('title', 'Lab Tests & Reports')
@section('header', 'Diagnostic Reports & Sample Tracking')

@section('content')
<div class="space-y-6">
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Released Diagnostic Reports</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Report #</th><th class="table-th">Laboratory</th><th class="table-th">Released</th><th class="table-th text-right">Verify</th></tr></thead>
                <tbody>
                    @forelse($releasedReports as $r)
                        <tr>
                            <td class="table-td font-mono font-bold text-teal-700">{{ $r->report_number }} (v{{ $r->version }})</td>
                            <td class="table-td">{{ $r->tenant?->name }}</td>
                            <td class="table-td">{{ $r->released_at?->format('d M Y H:i') }}</td>
                            <td class="table-td text-right"><a href="{{ route('laboratory.reports.verify', $r->verification_token) }}" target="_blank" class="btn-secondary py-1 px-3 text-xs">Verification Link</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-td py-6 text-center text-slate-400">No released lab reports yet. Unreleased reports are never displayed here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Sample Status Tracking</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Order #</th><th class="table-th">Laboratory</th><th class="table-th">Date</th><th class="table-th">Current Stage</th></tr></thead>
                <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td class="table-td font-mono font-semibold">{{ $o->order_number }}</td>
                            <td class="table-td">{{ $o->tenant?->name }}</td>
                            <td class="table-td">{{ $o->order_date->format('d M Y') }}</td>
                            <td class="table-td uppercase font-bold text-sky-700">{{ str_replace('_', ' ', $o->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-td py-6 text-center text-slate-400">No diagnostic bookings linked to your account.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
