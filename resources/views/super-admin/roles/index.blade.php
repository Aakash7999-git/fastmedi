@extends('layouts.app')
@section('title', 'Global Roles')
@section('header', 'Global Roles & Permission Matrix')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('super-admin.roles.store') }}" class="card-surface p-5 flex flex-col sm:flex-row gap-3 items-end">
        @csrf
        <div class="flex-1">
            <label class="form-label">New Global Role Name</label>
            <input type="text" name="name" required class="form-input py-2 text-xs" placeholder="e.g. Support Auditor">
        </div>
        <div class="flex-1">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-input py-2 text-xs" placeholder="Role purpose">
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Create Role</button>
    </form>

    <div class="space-y-4">
        @foreach($roles as $role)
            <div class="card-surface p-5" x-data="{ open: false }">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ $role->name }} <span class="ml-2 text-[11px] font-mono text-slate-400">{{ $role->slug }}</span></h3>
                        <p class="text-xs text-slate-500">{{ $role->description }} &bull; {{ $role->permissions->count() }} permissions assigned</p>
                    </div>
                    <button type="button" @click="open = !open" class="btn-secondary py-1.5 px-3 text-xs">Configure Matrix</button>
                </div>

                <form x-show="open" x-cloak method="POST" action="{{ route('super-admin.roles.permissions.update', $role) }}" class="mt-4 pt-4 border-t border-slate-100 space-y-4">
                    @csrf @method('PUT')
                    @php $rolePermIds = $role->permissions->pluck('id')->all(); @endphp
                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($groupedPermissions as $module => $perms)
                            <div class="rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                                <p class="text-xs font-bold text-slate-800 capitalize mb-2">{{ str_replace('_', ' ', $module) }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($perms as $perm)
                                        <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-700 bg-white px-2 py-1 rounded-lg border border-slate-200 cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array($perm->id, $rolePermIds, true)) class="rounded text-teal-600">
                                            <span>{{ $perm->action }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn-primary py-2 text-xs">Save Permissions</button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
