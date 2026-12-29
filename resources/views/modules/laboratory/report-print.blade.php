@extends('layouts.app')
@section('title', 'Lab Report '.$report->report_number)
@section('header', 'Diagnostic Laboratory Report')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div class="no-print flex flex-wrap justify-between gap-2">
        <a href="{{ route('laboratory.approvals.index') }}" class="btn-secondary py-2 text-xs">&larr; Back to Approvals</a>
        <div class="flex gap-2">
            <a href="{{ route('laboratory.reports.verify', $report->verification_token) }}" target="_blank" class="btn-sky py-2 text-xs">Verification Link</a>
            <button type="button" onclick="window.print()" class="btn-primary py-2 text-xs">Print Report / PDF</button>
        </div>
    </div>

    <div class="card-surface p-8 space-y-6">
        <div class="flex items-start justify-between border-b-2 border-cyan-600 pb-4 gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">{{ $tenant->name }}</h2>
                <p class="text-xs text-slate-600">{{ $tenant->profile?->fullAddress() }}</p>
                <p class="text-[11px] font-mono text-slate-500">
                    {{ $profile->license_number ? 'License: '.$profile->license_number : '' }}
                    {{ $profile->nabl_number ? ' • NABL: '.$profile->nabl_number : '' }}
                </p>
            </div>
            <div class="text-right text-xs">
                <p class="font-mono font-bold text-slate-900">{{ $report->report_number }} (v{{ $report->version }})</p>
                <p class="text-slate-500 uppercase font-bold">{{ str_replace('_', ' ', $report->status) }}</p>
                @if($report->status !== 'released')
                    <p class="text-rose-600 font-bold text-[10px] mt-1">PRELIMINARY — NOT AUTHORIZED FOR RELEASE</p>
                @endif
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-2 text-xs border-b border-slate-100 pb-3">
            <div><strong>Patient:</strong> {{ $report->patient?->full_name }} ({{ $report->patient?->patient_code }})</div>
            <div class="sm:text-right"><strong>Order #:</strong> <span class="font-mono">{{ $report->order?->order_number }}</span></div>
            <div><strong>Age / Sex:</strong> {{ $report->patient?->ageLabel() }} / {{ $report->patient?->gender ?? '—' }}</div>
            <div class="sm:text-right"><strong>Released:</strong> {{ $report->released_at?->format('d M Y H:i') ?? 'Pending' }}</div>
        </div>

        <table class="w-full text-xs border-t border-b border-slate-200">
            <thead><tr><th class="table-th">Parameter</th><th class="table-th">Result</th><th class="table-th">Unit</th><th class="table-th">Reference Range</th><th class="table-th">Flag</th></tr></thead>
            <tbody>
                @foreach($report->order->results as $res)
                    <tr>
                        <td class="table-td font-semibold text-slate-900">{{ $res->parameter_name }}</td>
                        <td class="table-td font-mono font-bold {{ in_array($res->flag, ['critical', 'high', 'low'], true) ? 'text-rose-700' : 'text-slate-900' }}">{{ $res->result_value ?? '—' }}</td>
                        <td class="table-td">{{ $res->unit ?? '—' }}</td>
                        <td class="table-td font-mono text-slate-500">{{ $res->reference_range_label }}</td>
                        <td class="table-td uppercase font-bold text-[10px]">{{ $res->flag }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($report->clinical_comments)
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs"><strong>Pathologist Comments:</strong> {{ $report->clinical_comments }}</div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex items-end justify-between gap-4 text-xs">
            <div class="w-36">{!! $qrBarcode !!}</div>
            <div class="text-right">
                @if($report->status === 'released' && $report->approver)
                    <p class="font-bold text-slate-900">{{ $profile->authorized_signatory_name ?: $report->approver->name }}</p>
                    <p class="text-[11px] font-mono text-slate-500">{{ $profile->authorized_signatory_reg ?: 'Authorized Signatory' }}</p>
                    <p class="text-[10px] text-emerald-700 font-semibold mt-0.5">Electronically Verified &amp; Released</p>
                @else
                    <p class="text-amber-700 font-semibold">Awaiting Authorized Pathologist Approval</p>
                @endif
            </div>
        </div>

        @if($profile->report_footer)
            <p class="text-center text-[10px] text-slate-400 border-t border-dashed border-slate-200 pt-3">{{ $profile->report_footer }}</p>
        @endif
    </div>
</div>
@endsection
