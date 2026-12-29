@extends('layouts.guest')
@section('title', 'Patient Sign Up')

@section('content')
<div class="w-full max-w-md card-surface p-7 sm:p-8 shadow-lg shadow-slate-200/50">
    <div class="text-center mb-6">
        <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-200">Patient Portal</span>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">Create Your Health Account</h1>
        <p class="mt-1 text-sm text-slate-500">Book appointments, access released lab reports &amp; order medicines safely.</p>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('patient.register') }}" class="space-y-4">
        @csrf
        <div><label class="form-label">Full Name *</label><input type="text" name="name" value="{{ old('name') }}" required class="form-input"></div>
        <div><label class="form-label">Email Address *</label><input type="email" name="email" value="{{ old('email') }}" required class="form-input"></div>
        <div><label class="form-label">Mobile Number *</label><input type="text" name="mobile" value="{{ old('mobile') }}" required class="form-input" placeholder="10-digit mobile number"></div>
        <div><label class="form-label">Password *</label><input type="password" name="password" required class="form-input" placeholder="Min 8 chars, letters & numbers"></div>
        <div><label class="form-label">Confirm Password *</label><input type="password" name="password_confirmation" required class="form-input"></div>
        <label class="flex items-start gap-2.5 text-xs text-slate-600">
            <input type="checkbox" name="dpdp_consent" value="1" required class="mt-0.5 rounded text-teal-600">
            <span>I consent to secure storage and access of my healthcare account data under the DPDP Act 2023 framework.</span>
        </label>
        <button type="submit" class="btn-primary w-full py-2.5">Create Patient Account</button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-500">Already registered? <a href="{{ route('login') }}" class="font-semibold text-teal-600">Sign In</a></p>
</div>
@endsection
