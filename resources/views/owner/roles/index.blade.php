@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('header', 'Roles & Access Permissions')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('owner.roles.store') }}" class="card-surface p-5 space-y-4">
        @csrf
        <h2 class="text-sm font-bold text-slate-900">Create Custom Role for {{ $tenant->name }}</h2>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="form-label">Role Name *</label><input type="text" name="name" required class="form-input py-2 text-xs" placeholder="e.g. Evening Pharmacist"></div>
            <div><label class="form-label">Description</label><input type="text" name="description" class="form-input py-2 text-xs" placeholder="Tailored permission set"></div>
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Create Custom Role</button>
    </form>

    <div class="space-y-4">
        @foreach($roles as $role)
            <div class="card-surface p-5" x-data="{ open: false }">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $role->name }}</h3>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $role->isGlobal() ? 'bg-slate-100 text-slate-600' : 'bg-teal-50 text-teal-700' }}">
                                {{ $role->isGlobal() ? 'Global Template' : 'Custom Role' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $role->description }} &bull; {{ $role->permissions->count() }} permissions</p>
                    </div>
                    <button type="button" @click="open = !open" class="btn-secondary py-1.5 px-3 text-xs">
                        {{ $role->isGlobal() ? 'View Permissions' : 'Edit Permissions' }}
                    </button>
                </div>

                <div x-show="open" x-cloak class="mt-4 pt-4 border-t border-slate-100">
                    @php $rolePermIds = $role->permissions->pluck('id')->all(); @endphp
                    @if($role->isGlobal())
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($role->permissions as $perm)
                                <span class="rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1 text-[11px] text-slate-700">{{ $perm->name }}</span>
                            @empty
                                <span class="text-xs text-slate-400">No permissions assigned.</span>
                            @endforelse
                        </div>
                    @else
                        <form method="POST" action="{{ route('owner.roles.permissions.update', $role) }}" class="space-y-4">
                            @csrf @method('PUT')
                            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach($groupedPermissions as $module => $perms)
                                    <div class="rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                                        <p class="text-xs font-bold text-slate-800 capitalize mb-2">{{ str_replace('_', ' ', $module) }}</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($perms as $perm)
                                                <label class="inline-flex items-center gap-1.5 text-[11px] bg-white px-2 py-1 rounded-lg border border-slate-200 cursor-pointer">
                                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array($perm->id, $rolePermIds, true)) class="rounded text-teal-600">
                                                    <span>{{ $perm->action }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="submit" class="btn-primary py-2 text-xs">Save Role Permissions</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
