@extends('layouts.app')
@section('title', 'Report Approvals')
@section('header', 'Pathologist Report Approval Workspace')

@section('content')
<div class="space-y-4">
    @forelse($reports as $r)
        <div class="card-surface p-5 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs font-bold text-teal-700">{{ $r->report_number }} &bull; v{{ $r->version }} @if($r->order?->has_critical_result)<span class="ml-1 rounded bg-rose-600 text-white px-2 py-0.5 text-[10px]">CRITICAL</span>@endif</p>
                    <h3 class="text-sm font-bold text-slate-900">{{ $r->patient?->full_name }} — Order {{ $r->order?->order_number }}</h3>
                    <p class="text-xs text-slate-500 uppercase font-semibold">{{ str_replace('_', ' ', $r->status) }}</p>
                </div>
                <a href="{{ route('laboratory.reports.show', $r) }}" class="btn-secondary py-1.5 px-3 text-xs">Preview / Print Report</a>
            </div>
            @if($r->status !== 'released')
                <div class="grid md:grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                    <form method="POST" action="{{ route('laboratory.reports.approve', $r) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="clinical_comments" placeholder="Authorized pathologist comments..." class="form-input py-1.5 text-xs">
                        <input type="hidden" name="release" value="1">
                        <button type="submit" class="btn-primary py-1.5 px-3 text-xs shrink-0">Approve &amp; Release</button>
                    </form>
                    <form method="POST" action="{{ route('laboratory.reports.reject', $r) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="reason" required placeholder="Retest / rejection reason..." class="form-input py-1.5 text-xs">
                        <button type="submit" class="btn-danger py-1.5 px-3 text-xs shrink-0">Return</button>
                    </form>
                </div>
            @else
                <p class="text-xs text-emerald-700 font-semibold">Verified &amp; Released by {{ $r->approver?->name }} on {{ $r->released_at?->format('d M Y H:i') }}</p>
            @endif
        </div>
    @empty
        <div class="card-surface p-10 text-center text-slate-400">No reports awaiting approval.</div>
    @endforelse
    {{ $reports->links() }}
</div>
@endsection
