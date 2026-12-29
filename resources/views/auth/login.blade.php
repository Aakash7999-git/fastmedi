@extends('layouts.guest')
@section('title', 'Sign In')

@section('content')
<div class="w-full max-w-md">
    <div class="card-surface p-7 sm:p-8 shadow-lg shadow-slate-200/50">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Welcome back</h1>
            <p class="mt-1 text-sm text-slate-500">Sign in to your healthcare workspace</p>
        </div>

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

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500 space-y-1.5">
            <p>New healthcare business? <a href="{{ route('register') }}" class="font-semibold text-teal-600 hover:text-teal-700">Register your organization</a></p>
            <p>Looking for doctors, labs or medicines? <a href="{{ route('patient.register') }}" class="font-semibold text-sky-600 hover:text-sky-700">Create a Patient Account</a></p>
        </div>
    </div>
</div>
@endsection
