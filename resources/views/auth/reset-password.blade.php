@extends('layouts.guest')
@section('title', 'Set New Password')

@section('content')
<div class="w-full max-w-md card-surface p-7 sm:p-8 shadow-lg shadow-slate-200/50">
    <h1 class="text-xl font-bold text-slate-900">Set new password</h1>
    <p class="mt-1 text-sm text-slate-500">Choose a strong password for your account.</p>

    @if($errors->any())
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="form-label">Email Address</label>
            <input type="email" name="email" value="{{ old('email', $email) }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">New Password</label>
            <input type="password" name="password" required class="form-input">
        </div>
        <div>
            <label class="form-label">Confirm Password</label>
            <input type="password" name="password_confirmation" required class="form-input">
        </div>
        <button type="submit" class="btn-primary w-full">Reset Password</button>
    </form>
</div>
@endsection
