@extends('layouts.app')
@section('title', 'Users Directory')
@section('header', 'Global Users Directory')

@section('content')
<div class="space-y-4">
    <form method="GET" class="card-surface p-4 flex gap-3">
        <input type="text" name="search" value="{{ request('search') }}" class="form-input py-2 max-w-md" placeholder="Search name, email, or mobile...">
        <button type="submit" class="btn-primary py-2 text-xs">Search</button>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">User</th>
                        <th class="table-th">Type</th>
                        <th class="table-th">Business</th>
                        <th class="table-th">Last Login</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td class="table-td">
                                <p class="font-semibold text-slate-900 text-xs">{{ $u->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $u->email }} {{ $u->mobile ? '• '.$u->mobile : '' }}</p>
                            </td>
                            <td class="table-td text-xs capitalize">{{ $u->is_super_admin ? 'Super Admin' : $u->user_type }}</td>
                            <td class="table-td text-xs">{{ $u->tenants->pluck('name')->implode(', ') ?: 'Platform' }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="table-td">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="table-td text-right">
                                @unless($u->is_super_admin)
                                    <form method="POST" action="{{ route('super-admin.users.toggle-status', $u) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $users->links() }}</div>
    </div>
</div>
@endsection
