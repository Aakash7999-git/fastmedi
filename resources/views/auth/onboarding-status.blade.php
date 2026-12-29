@extends('layouts.guest')
@section('title', 'Onboarding & Verification')

@section('content')
<div class="w-full max-w-4xl space-y-6">
    @if(session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
    @endif

    <div class="card-surface p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-teal-600">Business Onboarding Status</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $tenant?->name ?? 'Pending Business' }}</h1>
                @if($tenant)
                    <p class="text-sm text-slate-500 mt-0.5">Business ID: <span class="font-mono font-semibold text-slate-700">{{ $tenant->code }}</span> &bull; {{ $tenant->business_type->label() }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                @if($tenant)
                    <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $tenant->status->badgeClasses() }}">
                        {{ $tenant->status->label() }}
                    </span>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary py-2 text-xs">Sign Out</button>
                </form>
            </div>
        </div>

        @if($tenant && $tenant->status === \App\Enums\TenantStatus::SUSPENDED)
            <div class="mt-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <strong>Account Suspended:</strong> {{ $tenant->suspension_reason ?? 'Please contact platform support for assistance.' }}
            </div>
        @endif

        @if($tenant && $tenant->status === \App\Enums\TenantStatus::REJECTED)
            <div class="mt-5 rounded-xl bg-slate-100 border border-slate-300 p-4 text-sm text-slate-800">
                <strong>Registration Rejected:</strong> {{ $tenant->rejection_reason ?? 'Please update your verification documents and contact support.' }}
            </div>
        @endif

        <div class="mt-6 grid md:grid-cols-2 gap-5">
            <!-- Email Verification -->
            <div class="rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">1. Email Verification</h3>
                    <span class="text-xs font-semibold {{ $user->hasVerifiedEmail() ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $user->hasVerifiedEmail() ? 'Verified' : 'Pending' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ $user->email }}</p>
                @unless($user->hasVerifiedEmail())
                    <form method="POST" action="{{ route('verification.send') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn-secondary text-xs py-2">Resend Verification Link</button>
                    </form>
                @endunless
            </div>

            <!-- Mobile OTP -->
            <div class="rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">2. Mobile OTP Verification</h3>
                    <span class="text-xs font-semibold {{ $user->hasVerifiedMobile() ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $user->hasVerifiedMobile() ? 'Verified' : 'Pending' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ $user->mobile ?? 'Not provided' }}</p>

                @if(session('dev_otp_hint'))
                    <div class="mt-2 rounded-lg bg-sky-50 border border-sky-200 px-3 py-1.5 text-[11px] text-sky-800">
                        Local Dev OTP Hint: <strong class="font-mono">{{ session('dev_otp_hint') }}</strong>
                    </div>
                @endif

                @unless($user->hasVerifiedMobile())
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('onboarding.otp.verify') }}" class="flex gap-2 flex-1">
                            @csrf
                            <input type="text" name="otp" maxlength="6" required placeholder="6-digit OTP" class="form-input py-2 text-xs font-mono">
                            <button type="submit" class="btn-primary py-2 text-xs shrink-0">Verify</button>
                        </form>
                        <form method="POST" action="{{ route('onboarding.otp.send') }}">
                            @csrf
                            <button type="submit" class="btn-secondary py-2 text-xs">Send OTP</button>
                        </form>
                    </div>
                @endunless
            </div>
        </div>

        <!-- Business-specific document upload -->
        @if($tenant)
            <div class="mt-6 pt-6 border-t border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 mb-3">3. Verification Documents ({{ $tenant->business_type->shortLabel() }})</h3>
                <div class="grid md:grid-cols-2 gap-4 mb-5">
                    @foreach($checklist as $item)
                        @php $uploaded = $documents->firstWhere('document_type', $item['type']); @endphp
                        <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-slate-900">
                                    {{ $item['label'] }}
                                    @if($item['required']) <span class="text-rose-500">*</span> @endif
                                </p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $uploaded ? $uploaded->original_name : 'Not uploaded yet' }}
                                </p>
                            </div>
                            @if($uploaded)
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $uploaded->status->badgeClasses() }}">
                                    {{ $uploaded->status->label() }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('onboarding.documents.store') }}" enctype="multipart/form-data" class="rounded-xl bg-slate-50 border border-slate-200 p-4 grid sm:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="form-label">Document Type</label>
                        <select name="document_type" required class="form-input py-2 text-xs">
                            @foreach($checklist as $item)
                                <option value="{{ $item['type'] }}">{{ $item['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Document Label</label>
                        <input type="text" name="document_label" required class="form-input py-2 text-xs" placeholder="e.g. Drug License 2026">
                    </div>
                    <div>
                        <label class="form-label">File (PDF/Image)</label>
                        <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-input py-1.5 text-xs">
                    </div>
                    <button type="submit" class="btn-primary py-2 text-xs">Upload Document</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
