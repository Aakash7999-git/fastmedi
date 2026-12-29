@extends('layouts.app')
@section('title', 'Security & MFA')
@section('header', 'Account Security, MFA & Sessions')

@section('content')
<div class="space-y-6">
    @if(session('recovery_codes'))
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5">
            <h3 class="text-sm font-bold text-amber-900">Save Your MFA Recovery Codes</h3>
            <p class="text-xs text-amber-800 mt-1">Store these one-time codes safely. They will not be shown again.</p>
            <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-xs font-bold text-amber-950">
                @foreach(session('recovery_codes') as $rc)
                    <div class="rounded-lg bg-white px-3 py-2 border border-amber-200 text-center">{{ $rc }}</div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid lg:grid-cols-2 gap-6">
        <!-- Password -->
        <form method="POST" action="{{ route('account.password.update') }}" class="card-surface p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="text-sm font-bold text-slate-900">Change Password</h2>
            <div><label class="form-label">Current Password</label><input type="password" name="current_password" required class="form-input"></div>
            <div><label class="form-label">New Password</label><input type="password" name="password" required class="form-input"></div>
            <div><label class="form-label">Confirm New Password</label><input type="password" name="password_confirmation" required class="form-input"></div>
            <button type="submit" class="btn-primary text-xs">Update Password</button>
        </form>

        <!-- MFA -->
        <div class="card-surface p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Two-Factor Authentication (TOTP)</h2>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $user->mfa_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                    {{ $user->mfa_enabled ? 'Enabled' : 'Disabled' }}
                </span>
            </div>

            @if($user->mfa_enabled)
                <p class="text-xs text-slate-600">MFA is protecting your account. Enabled on {{ $user->mfa_confirmed_at?->format('d M Y') }}.</p>
                <form method="POST" action="{{ route('account.mfa.disable') }}" class="space-y-3 pt-2">
                    @csrf @method('DELETE')
                    <div><label class="form-label">Confirm Current Password</label><input type="password" name="current_password" required class="form-input"></div>
                    <button type="submit" class="btn-danger text-xs">Disable MFA</button>
                </form>
            @else
                <p class="text-xs text-slate-600">Add this secret key to Google Authenticator, Authy, or 1Password, then enter the 6-digit code to enable MFA.</p>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs">
                    <p class="text-[10px] font-bold uppercase text-slate-400">Setup Key</p>
                    <p class="font-mono font-bold text-slate-900 mt-1 break-all">{{ $setupSecret }}</p>
                    <p class="text-[10px] text-slate-400 mt-2 break-all">{{ $otpAuthUri }}</p>
                </div>
                <form method="POST" action="{{ route('account.mfa.enable') }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="code" maxlength="6" required placeholder="6-digit code" class="form-input font-mono">
                    <button type="submit" class="btn-primary text-xs shrink-0">Enable MFA</button>
                </form>
            @endif
        </div>
    </div>

    <!-- Active Sessions -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Active Browser Sessions</h2>
            @if($sessions->count() > 1)
                <form method="POST" action="{{ route('account.sessions.revoke-others') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Sign Out Other Devices</button>
                </form>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead><tr><th class="table-th">Device / Agent</th><th class="table-th">IP Address</th><th class="table-th">Last Active</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($sessions as $s)
                        <tr>
                            <td class="table-td text-xs max-w-md truncate">{{ $s->user_agent }} @if($s->is_current)<span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">Current</span>@endif</td>
                            <td class="table-td text-xs font-mono">{{ $s->ip_address }}</td>
                            <td class="table-td text-xs text-slate-500">{{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}</td>
                            <td class="table-td text-right">
                                @unless($s->is_current)
                                    <form method="POST" action="{{ route('account.sessions.revoke', $s->id) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-danger py-1 px-2.5 text-xs">Revoke</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-td py-6 text-center text-slate-400">Session tracking uses database session driver (currently: {{ config('session.driver') }}).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Login History -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="text-sm font-bold text-slate-900">Your Recent Login Activity</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead><tr><th class="table-th">Time</th><th class="table-th">Status</th><th class="table-th">IP</th><th class="table-th">Notes</th></tr></thead>
                <tbody>
                    @foreach($loginActivities as $act)
                        <tr>
                            <td class="table-td text-xs text-slate-500">{{ $act->logged_in_at->format('d M Y H:i') }}</td>
                            <td class="table-td text-xs uppercase font-semibold">{{ $act->status }}</td>
                            <td class="table-td text-xs font-mono">{{ $act->ip_address }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $act->failure_reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
