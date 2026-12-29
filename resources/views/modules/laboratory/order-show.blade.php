@extends('layouts.app')
@section('title', $order->order_number)
@section('header', 'Lab Order — '.$order->order_number)

@section('content')
<div class="space-y-6">
    @if($order->has_critical_result)
        <div class="rounded-xl bg-rose-600 text-white px-5 py-3 text-sm font-bold flex items-center justify-between">
            <span>CRITICAL RESULT ALERT — Escalate immediately to referring doctor / authorized pathologist.</span>
        </div>
    @endif

    <div class="card-surface p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="font-mono text-xs font-bold text-cyan-700">{{ $order->order_number }} &bull; {{ strtoupper($order->priority) }} &bull; {{ strtoupper(str_replace('_', ' ', $order->status)) }}</p>
            <h2 class="text-xl font-bold text-slate-900">{{ $order->patient?->full_name }} ({{ $order->patient?->patient_code }})</h2>
            <p class="text-xs text-slate-500">Total: ₹{{ number_format((float) $order->grand_total, 2) }} @if($order->invoice) &bull; Invoice: <a href="{{ route('clinic.billing.show', $order->invoice) }}" class="text-teal-700 underline">{{ $order->invoice->invoice_number }}</a> @endif</p>
        </div>
        @if($order->report)
            <a href="{{ route('laboratory.reports.show', $order->report) }}" class="btn-primary py-2 text-xs">View / Print Report ({{ $order->report->report_number }})</a>
        @endif
    </div>

    <!-- Samples & Barcodes -->
    <div class="grid md:grid-cols-2 gap-4">
        @foreach($order->samples as $s)
            <div class="card-surface p-5 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-xs font-bold text-slate-900">{{ $s->sample_code }}</p>
                        <p class="text-xs text-slate-500">{{ $s->sample_type }} &bull; {{ $s->container_type }}</p>
                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $s->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-sky-50 text-sky-700' }}">{{ str_replace('_', ' ', $s->status) }}</span>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-lg p-1.5 w-36">{!! $barcodes[$s->id] ?? '' !!}</div>
                </div>
                <form method="POST" action="{{ route('laboratory.samples.status', $s) }}" class="flex gap-2 items-center text-xs">
                    @csrf
                    <select name="status" class="form-input py-1.5 text-xs">
                        @foreach(['collected', 'received', 'accepted', 'processing', 'rejected'] as $st)
                            <option value="{{ $st }}" @selected($s->status === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="remarks" placeholder="Notes / rejection reason" class="form-input py-1.5 text-xs">
                    <button type="submit" class="btn-secondary py-1.5 px-3 text-xs shrink-0">Update</button>
                </form>
            </div>
        @endforeach
    </div>

    <!-- Result Entry -->
    <form method="POST" action="{{ route('laboratory.orders.results.save', $order) }}" class="card-surface overflow-hidden">
        @csrf
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Result Entry &amp; Reference Range Flagging</h3>
            <button type="submit" class="btn-primary py-1.5 px-4 text-xs">Save Results</button>
        </div>
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Parameter</th><th class="table-th">Value</th><th class="table-th">Unit</th><th class="table-th">Configured Ref</th><th class="table-th">Flag</th></tr></thead>
            <tbody>
                @forelse($order->results as $res)
                    <tr>
                        <td class="table-td font-semibold">{{ $res->parameter_name }} @if($res->previous_value)<div class="text-[10px] text-slate-400">Prev: {{ $res->previous_value }} (v{{ $res->version }})</div>@endif</td>
                        <td class="table-td"><input type="text" name="results[{{ $res->id }}][value]" value="{{ $res->result_value }}" class="form-input py-1 text-xs w-32 font-mono"></td>
                        <td class="table-td">{{ $res->unit ?? '—' }}</td>
                        <td class="table-td font-mono text-slate-500">{{ $res->reference_range_label }}</td>
                        <td class="table-td">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ match($res->flag) { 'critical' => 'bg-rose-600 text-white', 'high', 'low' => 'bg-amber-100 text-amber-800', 'normal' => 'bg-emerald-50 text-emerald-700', default => 'bg-slate-100 text-slate-500' } }}">{{ $res->flag }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No parameters configured for these tests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </form>
</div>
@endsection
