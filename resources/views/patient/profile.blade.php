@extends('layouts.app')
@section('title', 'Profile & Preferences')
@section('header', 'Account Profile & Communication Preferences')

@section('content')
<div class="grid lg:grid-cols-2 gap-6">
    <form method="POST" action="{{ route('patient.profile.update') }}" class="card-surface p-6 space-y-4">
        @csrf @method('PUT')
        <h3 class="text-sm font-bold text-slate-900">Personal Details &amp; Alerts</h3>
        <div><label class="form-label">Full Name</label><input type="text" name="name" value="{{ $user->name }}" required class="form-input"></div>
        <div><label class="form-label">Mobile Number</label><input type="text" name="mobile" value="{{ $user->mobile }}" class="form-input"></div>
        <div>
            <label class="form-label">Preferred Language</label>
            <select name="preferred_language" class="form-input">
                @foreach(['en' => 'English', 'hi' => 'Hindi', 'mr' => 'Marathi', 'ta' => 'Tamil', 'te' => 'Telugu', 'bn' => 'Bengali'] as $code => $lang)
                    <option value="{{ $code }}" @selected($prefs->preferred_language === $code)>{{ $lang }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
            <label class="flex items-center gap-2"><input type="checkbox" name="email_notifications" value="1" @checked($prefs->email_notifications)> Email Alerts</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="sms_notifications" value="1" @checked($prefs->sms_notifications)> SMS Alerts</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="appointment_reminders" value="1" @checked($prefs->appointment_reminders)> Appointment Reminders</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="report_alerts" value="1" @checked($prefs->report_alerts)> Lab Report Alerts</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="order_updates" value="1" @checked($prefs->order_updates)> Order Updates</label>
        </div>
        <button type="submit" class="btn-primary">Save Preferences</button>
    </form>

    <div class="space-y-4">
        <form method="POST" action="{{ route('patient.profile.addresses.store') }}" class="card-surface p-6 space-y-3">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Add Delivery / Home Collection Address</h3>
            <input type="text" name="label" value="Home" required placeholder="Label (Home, Office)" class="form-input py-2 text-xs">
            <textarea name="address_line" rows="2" required placeholder="Full street address..." class="form-input text-xs"></textarea>
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="city" required placeholder="City" class="form-input py-2 text-xs">
                <input type="text" name="state" required placeholder="State" class="form-input py-2 text-xs">
                <input type="text" name="pin_code" maxlength="6" required placeholder="PIN" class="form-input py-2 text-xs">
            </div>
            <button type="submit" class="btn-secondary text-xs">Save Address</button>
        </form>

        <div class="card-surface p-5 space-y-2 text-xs">
            <h3 class="text-sm font-bold text-slate-900">Saved Addresses</h3>
            @forelse($addresses as $addr)
                <div class="rounded-lg bg-slate-50 p-3 border border-slate-100"><strong>{{ $addr->label }}:</strong> {{ $addr->formatted() }}</div>
            @empty
                <p class="text-slate-400">No saved addresses yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
