@extends('layouts.app')
@section('title', 'Staff & Users')
@section('header', 'Staff & User Management')

@section('content')
<div class="space-y-6">
    <div class="card-surface p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Add Staff Account</h2>
                <p class="text-xs text-slate-500">User limit: {{ $userLimit < 0 ? 'Unlimited' : $userLimit }} active user(s)</p>
            </div>
            @unless($canAddUser)
                <a href="{{ route('owner.subscription.index') }}" class="text-xs font-semibold text-amber-700 bg-amber-50 px-3 py-1.5 rounded-lg ring-1 ring-amber-200">Limit reached — Upgrade plan &rarr;</a>
            @endunless
        </div>
        <form method="POST" action="{{ route('owner.staff.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            @csrf
            <div><label class="form-label">Full Name *</label><input type="text" name="name" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Email *</label><input type="email" name="email" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Mobile</label><input type="text" name="mobile" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Temporary Password *</label><input type="password" name="password" required class="form-input py-2 text-xs" placeholder="Min 8 chars + number"></div>
            <div>
                <label class="form-label">Role *</label>
                <select name="role_id" required class="form-input py-2 text-xs">
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Assigned Branch</label>
                <select name="branch_id" class="form-input py-2 text-xs">
                    <option value="">All / Primary Branch</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="form-label">Designation</label><input type="text" name="designation" class="form-input py-2 text-xs" placeholder="e.g. Senior Pharmacist"></div>
            <button type="submit" @disabled(! $canAddUser) class="btn-primary py-2 text-xs">Add Staff Member</button>
        </form>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Staff Member</th>
                        <th class="table-th">Role</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staff as $member)
                        @php $currentRole = $member->roles->first(); @endphp
                        <tr>
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 text-xs">{{ $member->name }} @if($member->pivot->is_owner)<span class="ml-1 rounded bg-teal-50 px-1.5 py-0.5 text-[10px] text-teal-700">Owner</span>@endif</p>
                                <p class="text-[11px] text-slate-500">{{ $member->email }} {{ $member->mobile ? '• '.$member->mobile : '' }}</p>
                            </td>
                            <td class="table-td text-xs">
                                @if($member->pivot->is_owner)
                                    <span class="font-semibold text-teal-700">Business Owner</span>
                                @else
                                    <form method="POST" action="{{ route('owner.staff.role.update', $member) }}" class="flex items-center gap-2">
                                        @csrf @method('PUT')
                                        <select name="role_id" class="form-input py-1 text-xs w-40">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->id }}" @selected($currentRole?->id === $role->id)>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="branch_id" class="form-input py-1 text-xs w-36">
                                            <option value="">Any Branch</option>
                                            @foreach($branches as $b)
                                                <option value="{{ $b->id }}" @selected($member->pivot->branch_id == $b->id)>{{ $b->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">Update</button>
                                    </form>
                                @endif
                            </td>
                            <td class="table-td">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $member->pivot->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($member->pivot->status) }}</span>
                            </td>
                            <td class="table-td text-right">
                                @unless($member->pivot->is_owner)
                                    <form method="POST" action="{{ route('owner.staff.toggle-status', $member) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary py-1 px-3 text-xs">{{ $member->pivot->status === 'active' ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $staff->links() }}</div>
    </div>
</div>
@endsection
