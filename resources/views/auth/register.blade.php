@extends('layouts.guest')
@section('title', 'Register Business')

@section('content')
<div class="w-full max-w-4xl" x-data="{
    businessType: @js(old('business_type', 'medical_store')),
    schemas: @js($businessSchemas),
    get activeFields() {
        return this.schemas[this.businessType]?.fields ?? [];
    }
}">
    <div class="card-surface p-6 sm:p-8 shadow-lg shadow-slate-200/50">
        <div class="mb-6 pb-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Register Your Healthcare Business</h1>
                <p class="mt-1 text-sm text-slate-500">Create your isolated multi-tenant workspace with a free trial subscription.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 ring-1 ring-teal-600/20">
                Auto Tenant Provisioning
            </span>
        </div>

        @if($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold mb-1">Please review the highlighted fields:</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="space-y-7">
            @csrf

            <!-- 1. Business Type -->
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs text-white">1</span>
                    Select Business Type
                </h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach(\App\Enums\BusinessType::cases() as $type)
                        <label @click="businessType = '{{ $type->value }}'"
                            :class="businessType === '{{ $type->value }}' ? 'border-teal-600 bg-teal-50/60 ring-2 ring-teal-500/20' : 'border-slate-200 bg-white hover:bg-slate-50'"
                            class="cursor-pointer rounded-xl border p-3.5 transition">
                            <input type="radio" name="business_type" value="{{ $type->value }}" x-model="businessType" class="sr-only">
                            <p class="text-sm font-bold text-slate-900">{{ $type->shortLabel() }}</p>
                            <p class="mt-1 text-[11px] text-slate-500 leading-snug">{{ \Illuminate\Support\Str::limit($type->description(), 58) }}</p>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 2. Business & Owner Details -->
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs text-white">2</span>
                    Business &amp; Owner Account
                </h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Business Name *</label>
                        <input type="text" name="business_name" value="{{ old('business_name') }}" required class="form-input" placeholder="e.g. Aarogya Care Pharmacy">
                    </div>
                    <div>
                        <label class="form-label">Owner Full Name *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" required class="form-input" placeholder="e.g. Dr. Rajesh Sharma">
                    </div>
                    <div>
                        <label class="form-label">Business Email *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="form-input" placeholder="owner@business.in">
                    </div>
                    <div>
                        <label class="form-label">Mobile Number *</label>
                        <input type="text" name="mobile" value="{{ old('mobile') }}" required class="form-input" placeholder="e.g. 9876543210">
                    </div>
                    <div>
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" required class="form-input" placeholder="Min 8 chars, letters & numbers">
                    </div>
                    <div>
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" name="password_confirmation" required class="form-input" placeholder="Repeat password">
                    </div>
                </div>
            </div>

            <!-- 3. Address & Location -->
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs text-white">3</span>
                    Address &amp; Tax Details
                </h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="form-label">Business Address Line 1 *</label>
                        <input type="text" name="address_line_1" value="{{ old('address_line_1') }}" required class="form-input" placeholder="Street, Building, Landmark">
                    </div>
                    <div>
                        <label class="form-label">State *</label>
                        <select name="state" required class="form-input">
                            <option value="">Select state</option>
                            @foreach($states as $state)
                                <option value="{{ $state }}" @selected(old('state') === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">District *</label>
                        <input type="text" name="district" value="{{ old('district') }}" required class="form-input" placeholder="District">
                    </div>
                    <div>
                        <label class="form-label">City *</label>
                        <input type="text" name="city" value="{{ old('city') }}" required class="form-input" placeholder="City">
                    </div>
                    <div>
                        <label class="form-label">PIN Code *</label>
                        <input type="text" name="pin_code" value="{{ old('pin_code') }}" maxlength="6" required class="form-input" placeholder="6-digit PIN">
                    </div>
                    <div>
                        <label class="form-label">GSTIN (if applicable)</label>
                        <input type="text" name="gstin" value="{{ old('gstin') }}" maxlength="15" class="form-input uppercase" placeholder="22AAAAA0000A1Z5">
                    </div>
                    <div>
                        <label class="form-label">Starting Plan</label>
                        <select name="plan_id" class="form-input">
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" @selected(old('plan_id', $selectedPlanId) == $plan->id)>
                                    {{ $plan->name }} — ₹{{ number_format((float) $plan->monthly_price, 0) }}/mo ({{ $plan->trial_days }}-day trial)
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- 4. Dynamic Business-Specific Licenses -->
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs text-white">4</span>
                    <span x-text="(schemas[businessType]?.label ?? 'Business') + ' Licensing & Verification'"></span>
                </h2>
                <div class="grid sm:grid-cols-2 gap-4 rounded-xl bg-slate-50/80 border border-slate-200/80 p-4">
                    <template x-for="field in activeFields" :key="field.key">
                        <div>
                            <label class="form-label">
                                <span x-text="field.label"></span>
                                <span x-show="field.required" class="text-rose-500">*</span>
                            </label>
                            <input type="text" :name="'license_details[' + field.key + ']'" :required="field.required" :placeholder="field.placeholder" class="form-input">
                            <p class="mt-1 text-[11px] text-slate-500" x-text="field.help"></p>
                        </div>
                    </template>
                    <div>
                        <label class="form-label">Business Logo (Optional)</label>
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-input py-2">
                        <p class="mt-1 text-[11px] text-slate-500">PNG, JPG or WEBP. Max 2 MB.</p>
                    </div>
                </div>
            </div>

            <!-- DPDP Consent -->
            <label class="flex items-start gap-3 rounded-xl border border-teal-200 bg-teal-50/40 p-4 cursor-pointer text-xs text-slate-700">
                <input type="checkbox" name="dpdp_consent" value="1" @checked(old('dpdp_consent')) required class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                <span>
                    I confirm I am authorized to register this healthcare business and consent to confidential data processing in accordance with the <strong>DPDP Act 2023</strong> privacy framework and platform terms (Version {{ config('fastmedi.dpdp_policy_version') }}).
                </span>
            </label>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700">Already have an account? Sign in</a>
                <button type="submit" class="btn-primary px-8 py-3">Create Business Workspace</button>
            </div>
        </form>
    </div>
</div>
@endsection
