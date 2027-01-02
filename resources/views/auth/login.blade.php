@extends('layouts.guest')
@section('title', 'Sign In')

@section('content')
<div class="w-full {{ ($quickLoginEnabled ?? false) ? 'max-w-xl' : 'max-w-md' }}"
     x-data="{ tab: 'standard', submitting: null }">
    <div class="card-surface p-7 sm:p-8 shadow-lg shadow-slate-200/50">
        <div class="text-center mb-5">
            <h1 class="text-2xl font-bold text-slate-900">Welcome back</h1>
            <p class="mt-1 text-sm text-slate-500">Sign in to your healthcare workspace</p>
        </div>

        @if($quickLoginEnabled ?? false)
            <div class="mb-5 grid grid-cols-2 rounded-xl bg-slate-100 p-1 text-xs font-semibold" role="tablist" aria-label="Login mode">
                <button type="button" role="tab" :aria-selected="tab === 'standard'"
                    @click="tab = 'standard'"
                    :class="tab === 'standard' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                    class="rounded-lg py-2 px-3 transition-all">
                    Standard Login
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'quick'"
                    @click="tab = 'quick'"
                    :class="tab === 'quick' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                    class="rounded-lg py-2 px-3 transition-all flex items-center justify-center gap-1.5">
                    <span>Quick Login</span>
                    <span class="rounded bg-teal-50 px-1.5 py-0.5 text-[10px] font-bold text-teal-700 ring-1 ring-teal-200/80">DEV</span>
                </button>
            </div>
        @endif

        @if(session('status'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-show="tab === 'standard'">
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label" for="email">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="form-input" placeholder="you@healthcare.in">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="form-label mb-0" for="password">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">Forgot password?</a>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input" placeholder="••••••••">
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span>Keep me signed in on this device</span>
                </label>

                <button type="submit" class="btn-primary w-full py-2.5">Sign In</button>
            </form>
        </div>

        @if($quickLoginEnabled ?? false)
            <div x-show="tab === 'quick'" x-cloak class="space-y-3">
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2 text-[11px] font-medium text-amber-800">
                    Local development mode only. Uses standard session, MFA, lockout &amp; tenant checks.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @php
                        $toneClasses = [
                            'slate' => 'bg-slate-100 text-slate-700',
                            'teal' => 'bg-teal-50 text-teal-700',
                            'emerald' => 'bg-emerald-50 text-emerald-700',
                            'sky' => 'bg-sky-50 text-sky-700',
                            'indigo' => 'bg-indigo-50 text-indigo-700',
                            'cyan' => 'bg-cyan-50 text-cyan-700',
                            'amber' => 'bg-amber-50 text-amber-700',
                        ];
                    @endphp
                    @forelse($quickAccounts as $account)
                        <form method="POST" action="{{ route('login.quick') }}"
                              @submit="if (submitting) { $event.preventDefault(); return; } submitting = '{{ $account['email'] }}';">
                            @csrf
                            <input type="hidden" name="email" value="{{ $account['email'] }}">
                            <button type="submit"
                                :disabled="submitting !== null"
                                :class="submitting === '{{ $account['email'] }}' ? 'border-teal-400 bg-teal-50/60' : 'border-slate-200 bg-white hover:border-teal-300 hover:bg-teal-50/30'"
                                class="w-full rounded-xl border p-3 text-left transition-all flex items-center gap-3 disabled:opacity-60 disabled:cursor-not-allowed">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $toneClasses[$account['tone']] ?? 'bg-slate-100 text-slate-700' }}">
                                    <svg x-show="submitting === '{{ $account['email'] }}'" x-cloak class="h-4 w-4 animate-spin text-teal-600" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span x-show="submitting !== '{{ $account['email'] }}'">
                                        <x-icon :name="$account['icon']" class="w-4 h-4" />
                                    </span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-xs font-bold text-slate-900 truncate">{{ $account['label'] }}</p>
                                        @if(!empty($account['badge']))
                                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold uppercase text-amber-800">{{ $account['badge'] }}</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $account['name'] }} &bull; {{ $account['role'] }}</p>
                                </div>
                            </button>
                        </form>
                    @empty
                        <p class="col-span-full py-6 text-center text-xs text-slate-400">No demo accounts found in the database.</p>
                    @endforelse
                </div>
            </div>
        @endif

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500 space-y-1.5">
            <p>New healthcare business? <a href="{{ route('register') }}" class="font-semibold text-teal-600 hover:text-teal-700">Register your organization</a></p>
            <p>Looking for doctors, labs or medicines? <a href="{{ route('patient.register') }}" class="font-semibold text-sky-600 hover:text-sky-700">Create a Patient Account</a></p>
        </div>
    </div>
</div>
@endsection
