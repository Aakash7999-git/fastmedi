@extends('layouts.app')
@section('title', 'Clinic Settings')
@section('header', 'Clinic Settings & Service Fees')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('clinic.settings.update') }}" class="card-surface p-6 max-w-3xl space-y-4">
        @csrf @method('PUT')
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="form-label">Clinic Reg. No.</label><input type="text" name="registration_number" value="{{ $profile->registration_number }}" class="form-input"></div>
            <div><label class="form-label">Medical Council</label><input type="text" name="medical_council" value="{{ $profile->medical_council }}" class="form-input"></div>
            <div><label class="form-label">Default Slot Minutes</label><input type="number" name="default_slot_minutes" value="{{ $profile->default_slot_minutes }}" required class="form-input"></div>
            <div><label class="form-label">Default Registration Fee (₹)</label><input type="number" step="0.01" name="default_registration_fee" value="{{ $profile->default_registration_fee }}" required class="form-input"></div>
            <div><label class="form-label">Invoice Prefix</label><input type="text" name="invoice_prefix" value="{{ $profile->invoice_prefix }}" required class="form-input"></div>
            <div><label class="form-label">Prescription Prefix</label><input type="text" name="prescription_prefix" value="{{ $profile->prescription_prefix }}" required class="form-input"></div>
            <div class="sm:col-span-2"><label class="form-label">Prescription Footer</label><textarea name="prescription_footer" rows="2" class="form-input">{{ $profile->prescription_footer }}</textarea></div>
        </div>
        <div class="flex flex-wrap gap-4 text-xs">
            <label class="flex items-center gap-2"><input type="checkbox" name="allow_walk_ins" value="1" @checked($profile->allow_walk_ins)> Allow Walk-ins</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="allow_online_booking" value="1" @checked($profile->allow_online_booking)> Allow Online Booking API</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="pharmacy_integration_enabled" value="1" @checked($profile->pharmacy_integration_enabled)> Enable Pharmacy Catalog Lookup</label>
        </div>
        <button type="submit" class="btn-primary">Save Clinic Settings</button>
    </form>

    <form method="POST" action="{{ route('clinic.services.store') }}" class="card-surface p-5 max-w-3xl grid sm:grid-cols-4 gap-3 items-end">
        @csrf
        <select name="category" class="form-input py-2 text-xs"><option value="consultation">Consultation</option><option value="registration">Registration</option><option value="procedure">Procedure</option><option value="investigation">Investigation</option><option value="room">Room/Bed</option></select>
        <input type="text" name="name" required placeholder="Service name" class="form-input py-2 text-xs">
        <input type="number" step="0.01" name="default_fee" required placeholder="Fee (₹)" class="form-input py-2 text-xs">
        <button type="submit" class="btn-secondary py-2 text-xs">Add Service</button>
    </form>
</div>
@endsection
