@extends('layouts.guest')
@section('title', 'Forgot Password')

@section('content')
<div class="w-full max-w-md card-surface p-7 sm:p-8 shadow-lg shadow-slate-200/50">
    <h1 class="text-xl font-bold text-slate-900">Reset your password</h1>
    <p class="mt-1 text-sm text-slate-500">Enter your registered email address to receive a password reset link.</p>

    @if(session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label class="form-label">Email Address</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="form-input" placeholder="you@healthcare.in">
        </div>
        <button type="submit" class="btn-primary w-full">Send Reset Link</button>
    </form>
    <p class="mt-5 text-center text-xs"><a href="{{ route('login') }}" class="font-semibold text-teal-600">Back to Sign In</a></p>
</div>
@endsection
