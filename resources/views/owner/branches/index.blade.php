@extends('layouts.app')
@section('title', 'Branch Management')
@section('header', 'Branches')

@section('content')
<div class="space-y-6" x-data="{ editingId: null }">
    <div class="card-surface p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Add New Branch</h2>
                <p class="text-xs text-slate-500">Plan limit: {{ $branchLimit < 0 ? 'Unlimited' : $branchLimit }} branch(es)</p>
            </div>
            @unless($canAddBranch)
                <a href="{{ route('owner.subscription.index') }}" class="text-xs font-semibold text-amber-700 bg-amber-50 px-3 py-1.5 rounded-lg ring-1 ring-amber-200">Limit reached — Upgrade plan &rarr;</a>
            @endunless
        </div>

        <form method="POST" action="{{ route('owner.branches.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            @csrf
            <div><label class="form-label">Branch Name *</label><input type="text" name="name" required class="form-input py-2 text-xs" placeholder="e.g. City Center Branch"></div>
            <div><label class="form-label">Branch Code *</label><input type="text" name="code" required class="form-input py-2 text-xs uppercase" placeholder="e.g. BR-02"></div>
            <div><label class="form-label">Phone</label><input type="text" name="phone" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Manager Name</label><input type="text" name="manager_name" class="form-input py-2 text-xs"></div>
            <div class="sm:col-span-2"><label class="form-label">Address</label><input type="text" name="address_line_1" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">City</label><input type="text" name="city" class="form-input py-2 text-xs"></div>
            <button type="submit" @disabled(! $canAddBranch) class="btn-primary py-2 text-xs">Create Branch</button>
        </form>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Branch</th>
                        <th class="table-th">Contact</th>
                        <th class="table-th">Location</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($branches as $branch)
                        <tr>
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 text-xs">{{ $branch->name }} @if($branch->is_main)<span class="ml-1 rounded bg-teal-50 px-1.5 py-0.5 text-[10px] text-teal-700 font-semibold">HQ</span>@endif</p>
                                <p class="text-[11px] font-mono text-slate-500">{{ $branch->code }}</p>
                            </td>
                            <td class="table-td text-xs">{{ $branch->phone ?? '—' }}<div class="text-[11px] text-slate-400">{{ $branch->manager_name }}</div></td>
                            <td class="table-td text-xs">{{ $branch->fullAddress() ?: '—' }}</td>
                            <td class="table-td">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $branch->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="table-td text-right whitespace-nowrap space-x-1">
                                <button type="button" @click="editingId = editingId === {{ $branch->id }} ? null : {{ $branch->id }}" class="btn-secondary py-1 px-2.5 text-xs">Edit</button>
                                @unless($branch->is_main)
                                    <form method="POST" action="{{ route('owner.branches.destroy', $branch) }}" class="inline" onsubmit="return confirm('Delete this branch?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-danger py-1 px-2.5 text-xs">Delete</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                        <tr x-show="editingId === {{ $branch->id }}" x-cloak class="bg-slate-50/70">
                            <td colspan="5" class="p-4">
                                <form method="POST" action="{{ route('owner.branches.update', $branch) }}" class="grid sm:grid-cols-4 gap-3 items-end">
                                    @csrf @method('PUT')
                                    <div><label class="form-label">Name</label><input type="text" name="name" value="{{ $branch->name }}" required class="form-input py-1.5 text-xs"></div>
                                    <div><label class="form-label">Code</label><input type="text" name="code" value="{{ $branch->code }}" required class="form-input py-1.5 text-xs"></div>
                                    <div><label class="form-label">Phone</label><input type="text" name="phone" value="{{ $branch->phone }}" class="form-input py-1.5 text-xs"></div>
                                    <div><label class="form-label">Manager</label><input type="text" name="manager_name" value="{{ $branch->manager_name }}" class="form-input py-1.5 text-xs"></div>
                                    <div class="sm:col-span-2"><label class="form-label">City</label><input type="text" name="city" value="{{ $branch->city }}" class="form-input py-1.5 text-xs"></div>
                                    <label class="flex items-center gap-2 text-xs pb-2"><input type="checkbox" name="is_active" value="1" @checked($branch->is_active) @disabled($branch->is_main)> Active</label>
                                    <button type="submit" class="btn-primary py-1.5 text-xs">Save Changes</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $branches->links() }}</div>
    </div>
</div>
@endsection
