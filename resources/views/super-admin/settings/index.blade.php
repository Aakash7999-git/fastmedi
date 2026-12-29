@extends('layouts.app')
@section('title', 'Platform Settings')
@section('header', 'Global Platform Settings')

@section('content')
<form method="POST" action="{{ route('super-admin.settings.update') }}" class="card-surface p-6 max-w-3xl space-y-5">
    @csrf @method('PUT')
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="form-label">Platform Name</label>
            <input type="text" name="platform_name" value="{{ old('platform_name', $settings['platform_name']->value ?? config('fastmedi.name')) }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">Support Email</label>
            <input type="email" name="support_email" value="{{ old('support_email', $settings['support_email']->value ?? 'support@fastmedi.in') }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">Default Currency</label>
            <input type="text" name="default_currency" value="{{ old('default_currency', $settings['default_currency']->value ?? 'INR') }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">Default Free Trial Days</label>
            <input type="number" name="default_trial_days" value="{{ old('default_trial_days', $settings['default_trial_days']->value ?? 14) }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">Platform GST Rate (%)</label>
            <input type="number" step="0.01" name="platform_gst_rate" value="{{ old('platform_gst_rate', $settings['platform_gst_rate']->value ?? 18) }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">Mobile OTP Provider</label>
            @php $otpProvider = $settings['otp_provider']->value ?? 'log'; @endphp
            <select name="otp_provider" class="form-input">
                <option value="log" @selected($otpProvider === 'log')>Log Driver (Development)</option>
                <option value="msg91" @selected($otpProvider === 'msg91')>MSG91 (Production Ready)</option>
                <option value="twilio" @selected($otpProvider === 'twilio')>Twilio</option>
                <option value="fast2sms" @selected($otpProvider === 'fast2sms')>Fast2SMS</option>
            </select>
        </div>
        <div>
            <label class="form-label">DPDP Consent Policy Version</label>
            <input type="text" name="dpdp_policy_version" value="{{ old('dpdp_policy_version', $settings['dpdp_policy_version']->value ?? '2026.1') }}" required class="form-input">
        </div>
    </div>

    <div class="pt-3 border-t border-slate-100 space-y-2.5 text-sm">
        <label class="flex items-center gap-2.5">
            <input type="checkbox" name="allow_self_registration" value="1" @checked(($settings['allow_self_registration']->value ?? '1') === '1') class="rounded text-teal-600">
            <span>Allow public business self-registration</span>
        </label>
        <label class="flex items-center gap-2.5">
            <input type="checkbox" name="require_manual_approval" value="1" @checked(($settings['require_manual_approval']->value ?? '1') === '1') class="rounded text-teal-600">
            <span>Require Super Admin approval before activating businesses</span>
        </label>
    </div>

    <button type="submit" class="btn-primary">Save Platform Settings</button>
</form>
@endsection
