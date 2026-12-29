@extends('layouts.app')
@section('title', 'Pharmacy Settings')
@section('header', 'Pharmacy Compliance & POS Settings')

@section('content')
<form method="POST" action="{{ route('pharmacy.settings.update') }}" class="card-surface p-6 max-w-3xl space-y-5">
    @csrf @method('PUT')
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="form-label">Drug License Number (Form 20/21)</label><input type="text" name="drug_license_number" value="{{ old('drug_license_number', $settings->drug_license_number) }}" class="form-input"></div>
        <div><label class="form-label">Registered Pharmacist Name</label><input type="text" name="pharmacist_name" value="{{ old('pharmacist_name', $settings->pharmacist_name) }}" class="form-input"></div>
        <div><label class="form-label">Pharmacist Council Reg. No.</label><input type="text" name="pharmacist_reg_number" value="{{ old('pharmacist_reg_number', $settings->pharmacist_reg_number) }}" class="form-input"></div>
        <div><label class="form-label">Invoice Prefix *</label><input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings->invoice_prefix) }}" required class="form-input"></div>
        <div><label class="form-label">Next Invoice # *</label><input type="number" name="next_invoice_number" value="{{ old('next_invoice_number', $settings->next_invoice_number) }}" required class="form-input"></div>
        <div>
            <label class="form-label">Default Print Format</label>
            <select name="default_print_format" class="form-input">
                <option value="a4" @selected($settings->default_print_format === 'a4')>A4 Tax Invoice</option>
                <option value="thermal" @selected($settings->default_print_format === 'thermal')>Thermal 80mm Receipt</option>
            </select>
        </div>
        <div><label class="form-label">Near-Expiry Alert Window (Days)</label><input type="number" name="near_expiry_days" value="{{ old('near_expiry_days', $settings->near_expiry_days) }}" required class="form-input"></div>
        <div><label class="form-label">Default Low-Stock Threshold</label><input type="number" name="default_low_stock_threshold" value="{{ old('default_low_stock_threshold', $settings->default_low_stock_threshold) }}" required class="form-input"></div>
        <div><label class="form-label">Loyalty Points per ₹100</label><input type="number" step="0.01" name="loyalty_points_per_100" value="{{ old('loyalty_points_per_100', $settings->loyalty_points_per_100) }}" required class="form-input"></div>
        <div class="sm:col-span-2"><label class="form-label">Invoice Footer Disclaimer</label><textarea name="invoice_footer" rows="2" class="form-input">{{ old('invoice_footer', $settings->invoice_footer) }}</textarea></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-3 text-xs pt-3 border-t border-slate-100">
        <label class="flex items-center gap-2"><input type="checkbox" name="require_rx_for_schedule_h" value="1" @checked($settings->require_rx_for_schedule_h)> Enforce Doctor/Rx details for Schedule H/H1/X</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="prices_include_gst" value="1" @checked($settings->prices_include_gst)> Selling prices are GST-inclusive</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="allow_negative_stock" value="1" @checked($settings->allow_negative_stock)> Allow negative stock (audited override)</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="loyalty_enabled" value="1" @checked($settings->loyalty_enabled)> Enable customer loyalty points</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="low_stock_alerts_enabled" value="1" @checked($settings->low_stock_alerts_enabled)> Low-stock automated alerts</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="expiry_alerts_enabled" value="1" @checked($settings->expiry_alerts_enabled)> Near-expiry automated alerts</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="whatsapp_alerts_enabled" value="1" @checked($settings->whatsapp_alerts_enabled)> Enable WhatsApp sharing</label>
    </div>

    <button type="submit" class="btn-primary">Save Pharmacy Settings</button>
</form>
@endsection
