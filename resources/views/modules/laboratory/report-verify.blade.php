@extends('layouts.guest')
@section('title', 'Verify Laboratory Report')

@section('content')
<div class="max-w-md w-full card-surface p-8 text-center space-y-4">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl {{ $report->status === 'released' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
        <x-icon name="shield" class="w-6 h-6" />
    </div>
    <h1 class="text-xl font-bold text-slate-900">Report Verification Status</h1>
    <p class="font-mono text-sm font-bold text-slate-800">{{ $report->report_number }} (v{{ $report->version }})</p>
    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase {{ $report->status === 'released' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
        {{ $report->status === 'released' ? 'Verified & Released' : 'Not Yet Released' }}
    </span>
    @if($report->released_at)
        <p class="text-xs text-slate-500">Released: {{ $report->released_at->format('d M Y • h:i A') }}</p>
    @endif
    <p class="text-[11px] text-slate-400 pt-3 border-t border-slate-100">
        For patient privacy under DPDP guidelines, clinical values and personal details are never exposed on this public verification page.
    </p>
</div>
@endsection
