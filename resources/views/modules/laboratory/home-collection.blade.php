@extends('layouts.app')
@section('title', 'Home Sample Collection')
@section('header', 'Home Sample Collection Schedule')

@section('content')
<div class="card-surface overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead><tr><th class="table-th">Order / Patient</th><th class="table-th">Date / Slot</th><th class="table-th">Address</th><th class="table-th">Fee</th><th class="table-th">Status / Update</th></tr></thead>
            <tbody>
                @forelse($requests as $hc)
                    <tr>
                        <td class="table-td font-semibold">{{ $hc->patient?->full_name }}<div class="font-mono text-[10px] text-cyan-700">{{ $hc->order?->order_number }}</div></td>
                        <td class="table-td">{{ $hc->preferred_date->format('d M Y') }}<div class="font-mono text-[10px] text-slate-500">{{ substr($hc->slot_start, 0, 5) }}–{{ substr($hc->slot_end, 0, 5) }}</div></td>
                        <td class="table-td max-w-xs truncate">{{ $hc->address }}</td>
                        <td class="table-td font-bold">₹{{ number_format((float) $hc->travel_charge, 0) }}</td>
                        <td class="table-td">
                            <form method="POST" action="{{ route('laboratory.home-collections.update', $hc) }}" class="flex gap-1.5">
                                @csrf
                                <select name="status" class="rounded border border-slate-200 px-2 py-1 text-xs">
                                    @foreach(['assigned', 'accepted', 'on_the_way', 'arrived', 'collected', 'cancelled', 'rescheduled'] as $st)
                                        <option value="{{ $st }}" @selected($hc->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-secondary py-1 px-2 text-xs">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No home collection requests yet. Book one from Test Bookings.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-100">{{ $requests->links() }}</div>
</div>
@endsection
