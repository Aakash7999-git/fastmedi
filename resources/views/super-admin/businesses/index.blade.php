@extends('layouts.app')
@section('title', 'Businesses')
@section('header', 'Registered Healthcare Businesses')

@section('content')
<div class="space-y-5">
    <form method="GET" class="card-surface p-4 grid sm:grid-cols-4 gap-3 items-end">
        <div class="sm:col-span-2">
            <label class="form-label">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-input py-2" placeholder="Business name, code, city, email, mobile...">
        </div>
        <div>
            <label class="form-label">Business Type</label>
            <select name="type" class="form-input py-2">
                <option value="">All types</option>
                @foreach($businessTypes as $type)
                    <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->shortLabel() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <div class="flex-1">
                <label class="form-label">Status</label>
                <select name="status" class="form-input py-2">
                    <option value="">All</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary self-end py-2">Filter</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Business</th>
                        <th class="table-th">Vertical</th>
                        <th class="table-th">Owner / Location</th>
                        <th class="table-th">Branches / Users</th>
                        <th class="table-th">Plan</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($businesses as $biz)
                        <tr class="hover:bg-slate-50/70">
                            <td class="table-td">
                                <a href="{{ route('super-admin.businesses.show', $biz) }}" class="font-semibold text-slate-900 hover:text-teal-700">{{ $biz->name }}</a>
                                <div class="text-[11px] font-mono text-slate-500">{{ $biz->code }}</div>
                            </td>
                            <td class="table-td">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $biz->business_type->badgeClasses() }}">
                                    {{ $biz->business_type->shortLabel() }}
                                </span>
                            </td>
                            <td class="table-td text-xs">
                                <div class="font-medium text-slate-800">{{ $biz->profile?->owner_name ?? $biz->owner?->name }}</div>
                                <div class="text-slate-500">{{ $biz->profile?->city }}, {{ $biz->profile?->state }}</div>
                            </td>
                            <td class="table-td text-xs">{{ $biz->branches_count }} / {{ $biz->users_count }}</td>
                            <td class="table-td text-xs">{{ $biz->currentSubscription?->plan?->name ?? 'None' }}</td>
                            <td class="table-td">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $biz->status->badgeClasses() }}">
                                    {{ $biz->status->label() }}
                                </span>
                            </td>
                            <td class="table-td text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('super-admin.businesses.show', $biz) }}" class="btn-secondary py-1.5 px-3 text-xs">Manage</a>
                                <form method="POST" action="{{ route('super-admin.businesses.switch', $biz) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-sky py-1.5 px-3 text-xs">Switch</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-10 text-center text-slate-400">No matching businesses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $businesses->links() }}</div>
    </div>
</div>
@endsection
