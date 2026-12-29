@extends('layouts.app')
@section('title', 'Lab Settings')
@section('header', 'Laboratory Profile & Signatory Settings')

@section('content')
<form method="POST" action="{{ route('laboratory.settings.update') }}" class="card-surface p-6 max-w-3xl space-y-4">
    @csrf @method('PUT')
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="form-label">Lab License No.</label><input type="text" name="license_number" value="{{ $profile->license_number }}" class="form-input"></div>
        <div><label class="form-label">NABL Accreditation (Optional)</label><input type="text" name="nabl_number" value="{{ $profile->nabl_number }}" class="form-input"></div>
        <div><label class="form-label">Authorized Signatory Name</label><input type="text" name="authorized_signatory_name" value="{{ $profile->authorized_signatory_name }}" class="form-input"></div>
        <div><label class="form-label">Signatory Council Reg. No.</label><input type="text" name="authorized_signatory_reg" value="{{ $profile->authorized_signatory_reg }}" class="form-input"></div>
        <div><label class="form-label">Order Prefix *</label><input type="text" name="order_prefix" value="{{ $profile->order_prefix }}" required class="form-input"></div>
        <div><label class="form-label">Sample Prefix *</label><input type="text" name="sample_prefix" value="{{ $profile->sample_prefix }}" required class="form-input"></div>
        <div><label class="form-label">Report Prefix *</label><input type="text" name="report_prefix" value="{{ $profile->report_prefix }}" required class="form-input"></div>
        <div><label class="form-label">Home Collection Fee (₹)</label><input type="number" step="0.01" name="home_collection_fee" value="{{ $profile->home_collection_fee }}" required class="form-input"></div>
        <div><label class="form-label">Default Tax Rate (%)</label><input type="number" step="0.01" name="default_tax_rate" value="{{ $profile->default_tax_rate }}" required class="form-input"></div>
        <div class="sm:col-span-2"><label class="form-label">Report Footer</label><textarea name="report_footer" rows="2" class="form-input">{{ $profile->report_footer }}</textarea></div>
    </div>
    <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="home_collection_enabled" value="1" @checked($profile->home_collection_enabled)> Enable Home Sample Collection</label>
    <button type="submit" class="btn-primary">Save Lab Settings</button>
</form>
@endsection
