@extends('layouts.app')
@section('title', 'Technician Panel')
@section('header', 'Laboratory Technician Workload')

@section('content')
<div class="card-surface overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Priority</th><th class="table-th">Order #</th><th class="table-th">Patient</th><th class="table-th">Tests</th><th class="table-th">Status</th><th class="table-th text-right">Action</th></tr></thead>
            <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td class="table-td"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $o->priority === 'stat' ? 'bg-rose-600 text-white' : ($o->priority === 'urgent' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ $o->priority }}</span></td>
                        <td class="table-td font-mono font-semibold">{{ $o->order_number }}</td>
                        <td class="table-td font-semibold">{{ $o->patient?->full_name }}</td>
                        <td class="table-td">{{ $o->items->pluck('test_name')->implode(', ') }}</td>
                        <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $o->status) }}</td>
                        <td class="table-td text-right"><a href="{{ route('laboratory.orders.show', $o) }}" class="btn-primary py-1 px-3 text-xs">Enter Results</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No active orders waiting for technician processing.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
</div>
@endsection
