@extends('layouts.guest')
@section('title', 'Two-Factor Verification')

@section('content')
<div class="w-full max-w-md card-surface p-7 sm:p-8 shadow-lg shadow-slate-200/50">
    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-50 text-teal-600 mb-4">
        <x-icon name="shield" class="w-6 h-6" />
    </div>
    <h1 class="text-xl font-bold text-slate-900">Two-Factor Authentication</h1>
    <p class="mt-1 text-sm text-slate-500">Enter the 6-digit code from your authenticator app or one of your recovery codes.</p>

    @if($errors->any())
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('mfa.verify') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label class="form-label">Verification Code</label>
            <input type="text" name="code" required autofocus class="form-input text-center tracking-widest font-mono text-lg" placeholder="123456">
        </div>
        <button type="submit" class="btn-primary w-full">Verify &amp; Continue</button>
    </form>
</div>
@endsection
