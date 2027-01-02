@extends('layouts.app')
@section('title', 'Expiry Alerts')
@section('header', 'Expiry & Near-Expiry Management')

@section('content')
<div class="space-y-6">
    <div class="grid sm:grid-cols-2 gap-4">
        <x-stat-card label="Expired Batches (Blocked)" :value="$expired->count()" hint="Strictly isolated from POS sales" icon="shield" tone="rose" />
        <x-stat-card label="Near-Expiry Batches" :value="$nearExpiry->count()" :hint="'Expiring within '.$settings->near_expiry_days.' days'" icon="bell" tone="amber" />
    </div>

    <div class="card-surface overflow-hidden border-rose-200">
        <div class="px-5 py-3 bg-rose-50/70 border-b border-rose-200"><h3 class="text-sm font-bold text-rose-800">Expired Stock (Cannot Be Sold)</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Medicine</th><th class="table-th">Batch</th><th class="table-th">Branch</th><th class="table-th">Expired On</th><th class="table-th">Qty</th><th class="table-th">Cost Value</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($expired as $b)
                        <tr class="bg-rose-50/20">
                            <td class="table-td font-semibold">{{ $b->medicine?->name }}</td>
                            <td class="table-td font-mono">{{ $b->batch_number }}</td>
                            <td class="table-td">{{ $b->branch?->name }}</td>
                            <td class="table-td text-rose-700 font-bold">{{ $b->expiry_date->format('d M Y') }}</td>
                            <td class="table-td font-bold">{{ $b->available_quantity }}</td>
                            <td class="table-td">₹{{ number_format($b->available_quantity * (float) $b->purchase_price, 2) }}</td>
                            <td class="table-td text-right">
                                <form method="POST" action="{{ route('pharmacy.batches.status', $b) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $b->status === 'quarantined' ? 'expired' : 'quarantined' }}">
                                    <button type="submit" class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-50">
                                        {{ $b->status === 'quarantined' ? 'Mark Expired' : 'Quarantine' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-6 text-center text-emerald-600">No expired stock on hand.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 bg-amber-50/70 border-b border-amber-200"><h3 class="text-sm font-bold text-amber-800">Near-Expiry Watchlist (Next {{ $settings->near_expiry_days }} Days)</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Medicine</th><th class="table-th">Batch</th><th class="table-th">Branch</th><th class="table-th">Expiry Date</th><th class="table-th">Days Left</th><th class="table-th">Available Qty</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($nearExpiry as $b)
                        <tr>
                            <td class="table-td font-semibold">{{ $b->medicine?->name }}</td>
                            <td class="table-td font-mono">{{ $b->batch_number }}</td>
                            <td class="table-td">{{ $b->branch?->name }}</td>
                            <td class="table-td text-amber-700 font-semibold">{{ $b->expiry_date->format('d M Y') }}</td>
                            <td class="table-td font-bold">{{ $b->daysToExpiry() }} days</td>
                            <td class="table-td font-bold">{{ $b->available_quantity }}</td>
                            <td class="table-td text-right">
                                <form method="POST" action="{{ route('pharmacy.batches.status', $b) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $b->status === 'quarantined' ? 'active' : 'quarantined' }}">
                                    <button type="submit" class="rounded-lg border border-amber-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-amber-700 hover:bg-amber-50">
                                        {{ $b->status === 'quarantined' ? 'Restore Active' : 'Quarantine' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-6 text-center text-slate-400">No batches nearing expiry in this window.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
