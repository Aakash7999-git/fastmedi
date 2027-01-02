@extends('layouts.app')
@section('title', 'Sample Tracking')
@section('header', 'Sample Collection & Lifecycle Tracking')

@section('content')
<div class="card-surface overflow-hidden">
    <form method="GET" class="p-4 border-b border-slate-100 flex flex-wrap gap-2 items-center">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search sample ID, order #, patient..." class="form-input py-1.5 text-xs max-w-xs">
        <select name="status" class="form-input py-1.5 text-xs max-w-[170px]">
            <option value="">All Status</option>
            @foreach(['collection_pending', 'collected', 'received', 'accepted', 'processing', 'rejected'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Filter</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Sample ID</th><th class="table-th">Order / Patient</th><th class="table-th">Type / Container</th><th class="table-th">Status</th><th class="table-th">Update</th></tr></thead>
            <tbody>
                @forelse($samples as $s)
                    <tr>
                        <td class="table-td font-mono font-bold text-cyan-700">{{ $s->sample_code }}</td>
                        <td class="table-td"><a href="{{ route('laboratory.orders.show', $s->order) }}" class="font-semibold hover:text-teal-700">{{ $s->order?->order_number }}</a><div class="text-[10px] text-slate-400">{{ $s->patient?->full_name }}</div></td>
                        <td class="table-td">{{ $s->sample_type }}<div class="text-[10px] text-slate-400">{{ $s->container_type }}</div></td>
                        <td class="table-td uppercase font-bold">{{ str_replace('_', ' ', $s->status) }}</td>
                        <td class="table-td">
                            <form method="POST" action="{{ route('laboratory.samples.status', $s) }}" class="flex gap-1.5">
                                @csrf
                                <select name="status" class="rounded border border-slate-200 px-2 py-1 text-xs">
                                    @foreach(['collected', 'received', 'accepted', 'processing', 'rejected'] as $st)<option value="{{ $st }}">{{ ucfirst($st) }}</option>@endforeach
                                </select>
                                <button type="submit" class="btn-secondary py-1 px-2 text-xs">Go</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No samples in queue.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-100">{{ $samples->links() }}</div>
</div>
@endsection
