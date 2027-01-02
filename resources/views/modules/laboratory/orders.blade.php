@extends('layouts.app')
@section('title', 'Lab Bookings')
@section('header', 'Diagnostic Test Bookings & Orders')

@section('content')
<div class="space-y-6" x-data="{ source: 'walk_in' }">
    <form method="POST" action="{{ route('laboratory.orders.store') }}" class="card-surface p-5 space-y-4">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Create Test Booking / Order</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div><label class="form-label">Patient *</label><select name="patient_id" required class="form-input py-2 text-xs">@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->patient_code }})</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input py-2 text-xs">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Source *</label><select name="booking_source" x-model="source" class="form-input py-2 text-xs"><option value="walk_in">Walk-in</option><option value="doctor">Doctor Referred</option><option value="hospital">Hospital Order</option><option value="home_collection">Home Collection</option><option value="online">Online</option><option value="corporate">Corporate</option><option value="emergency">Emergency</option></select></div>
            <div><label class="form-label">Priority *</label><select name="priority" class="form-input py-2 text-xs"><option value="normal">Normal</option><option value="urgent">Urgent</option><option value="stat">STAT</option></select></div>
            <div><label class="form-label">Paid Now (₹)</label><input type="number" step="0.01" min="0" name="paid_amount" value="0" class="form-input py-2 text-xs"></div>
        </div>

        <div x-show="source === 'home_collection'" x-cloak class="grid sm:grid-cols-3 gap-3 rounded-xl bg-sky-50/70 border border-sky-200 p-3">
            <input type="text" name="hc_address" placeholder="Full home collection address *" class="form-input py-1.5 text-xs">
            <input type="date" name="preferred_date" value="{{ now()->toDateString() }}" class="form-input py-1.5 text-xs">
            <div class="flex gap-1.5"><input type="time" name="slot_start" value="07:30" class="form-input py-1.5 text-xs"><input type="time" name="slot_end" value="08:30" class="form-input py-1.5 text-xs"></div>
        </div>

        <div class="space-y-2">
            <p class="form-label mb-0">Select Diagnostic Tests</p>
            <div class="flex flex-wrap gap-2 text-xs">
                @foreach($tests as $t)
                    <label class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
                        <input type="checkbox" name="test_ids[]" value="{{ $t->id }}"> {{ $t->name }} (₹{{ number_format((float) $t->price, 0) }})
                    </label>
                @endforeach
            </div>
        </div>

        @if($packages->isNotEmpty())
            <div class="space-y-2">
                <p class="form-label mb-0">Or Health Packages</p>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach($packages as $pkg)
                        <label class="inline-flex items-center gap-1.5 bg-teal-50 border border-teal-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
                            <input type="checkbox" name="package_ids[]" value="{{ $pkg->id }}"> {{ $pkg->name }} (₹{{ number_format((float) $pkg->price, 0) }})
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <button type="submit" class="btn-primary py-2 text-xs">Book Order, Invoice &amp; Generate Sample Barcode</button>
    </form>

    <div class="card-surface overflow-hidden">
        <form method="GET" class="p-4 border-b border-slate-100 flex flex-wrap gap-2 items-center">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search order # or patient..." class="form-input py-1.5 text-xs max-w-xs">
            <select name="status" class="form-input py-1.5 text-xs max-w-[160px]">
                <option value="">All Status</option>
                @foreach(['ordered', 'sample_collected', 'processing', 'pending_approval', 'completed', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Filter</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Order #</th><th class="table-th">Patient</th><th class="table-th">Source / Priority</th><th class="table-th">Status</th><th class="table-th">Total</th><th class="table-th text-right">Open</th></tr></thead>
                <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td class="table-td font-mono font-semibold text-teal-700">{{ $o->order_number }}</td>
                            <td class="table-td font-semibold">{{ $o->patient?->full_name }}</td>
                            <td class="table-td capitalize">{{ str_replace('_', ' ', $o->booking_source) }} &bull; <span class="uppercase font-bold">{{ $o->priority }}</span></td>
                            <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $o->status) }}</td>
                            <td class="table-td font-bold">₹{{ number_format((float) $o->grand_total, 2) }}</td>
                            <td class="table-td text-right"><a href="{{ route('laboratory.orders.show', $o) }}" class="btn-secondary py-1 px-2.5 text-xs">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-td py-8 text-center text-slate-400">No laboratory bookings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
