@extends('layouts.app')
@section('title', 'Business Settings')
@section('header', 'Business Settings & Branding')

@section('content')
<div class="space-y-6" x-data="{ tab: 'profile' }">
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        @foreach(['profile' => 'Profile & Address', 'branding' => 'Logo & Branding', 'preferences' => 'Invoice, Tax & Alerts', 'documents' => 'Verification Documents'] as $key => $label)
            <button type="button" @click="tab = '{{ $key }}'"
                :class="tab === '{{ $key }}' ? 'bg-teal-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50'"
                class="rounded-xl px-4 py-2 text-xs font-semibold transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <!-- Profile -->
    <form x-show="tab === 'profile'" method="POST" action="{{ route('owner.settings.profile.update') }}" class="card-surface p-6 space-y-4">
        @csrf @method('PUT')
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="form-label">Display Business Name *</label><input type="text" name="display_name" value="{{ old('display_name', $profile?->display_name ?? $tenant->name) }}" required class="form-input"></div>
            <div><label class="form-label">Legal Name</label><input type="text" name="legal_name" value="{{ old('legal_name', $profile?->legal_name) }}" class="form-input"></div>
            <div><label class="form-label">Owner Name *</label><input type="text" name="owner_name" value="{{ old('owner_name', $profile?->owner_name) }}" required class="form-input"></div>
            <div><label class="form-label">Business Email *</label><input type="email" name="email" value="{{ old('email', $profile?->email) }}" required class="form-input"></div>
            <div><label class="form-label">Primary Mobile *</label><input type="text" name="mobile" value="{{ old('mobile', $profile?->mobile) }}" required class="form-input"></div>
            <div><label class="form-label">GSTIN</label><input type="text" name="gstin" value="{{ old('gstin', $profile?->gstin) }}" class="form-input uppercase"></div>
            <div class="sm:col-span-2"><label class="form-label">Address Line 1 *</label><input type="text" name="address_line_1" value="{{ old('address_line_1', $profile?->address_line_1) }}" required class="form-input"></div>
            <div><label class="form-label">City *</label><input type="text" name="city" value="{{ old('city', $profile?->city) }}" required class="form-input"></div>
            <div><label class="form-label">District *</label><input type="text" name="district" value="{{ old('district', $profile?->district) }}" required class="form-input"></div>
            <div>
                <label class="form-label">State *</label>
                <select name="state" required class="form-input">
                    @foreach($states as $st)
                        <option value="{{ $st }}" @selected(old('state', $profile?->state) === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="form-label">PIN Code *</label><input type="text" name="pin_code" value="{{ old('pin_code', $profile?->pin_code) }}" required class="form-input"></div>
        </div>
        <button type="submit" class="btn-primary">Save Business Profile</button>
    </form>

    <!-- Branding -->
    <form x-show="tab === 'branding'" x-cloak method="POST" action="{{ route('owner.settings.branding.update') }}" enctype="multipart/form-data" class="card-surface p-6 max-w-xl space-y-4">
        @csrf @method('PUT')
        @if($tenant->logo_url)
            <div class="flex items-center gap-4">
                <img src="{{ $tenant->logo_url }}" alt="Logo" class="h-16 w-16 rounded-2xl object-cover border border-slate-200">
                <p class="text-xs text-slate-500">Current business logo (isolated under tenant storage).</p>
            </div>
        @endif
        <div>
            <label class="form-label">Upload New Logo</label>
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-input py-2">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="form-label">Primary Brand Color</label><input type="color" name="primary_color" value="{{ $tenant->primary_color ?? '#0d9488' }}" class="h-11 w-full rounded-xl border border-slate-200 p-1"></div>
            <div><label class="form-label">Secondary Accent Color</label><input type="color" name="secondary_color" value="{{ $tenant->secondary_color ?? '#0284c7' }}" class="h-11 w-full rounded-xl border border-slate-200 p-1"></div>
        </div>
        <button type="submit" class="btn-primary">Save Branding</button>
    </form>

    <!-- Preferences -->
    <form x-show="tab === 'preferences'" x-cloak method="POST" action="{{ route('owner.settings.preferences.update') }}" class="card-surface p-6 space-y-5">
        @csrf @method('PUT')
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="form-label">Currency</label>
                <select name="currency" class="form-input">
                    @foreach(['INR', 'USD', 'EUR', 'GBP'] as $c)
                        <option value="{{ $c }}" @selected(($settings['general.currency'] ?? 'INR') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="form-label">Timezone</label><input type="text" name="timezone" value="{{ $settings['general.timezone'] ?? 'Asia/Kolkata' }}" class="form-input"></div>
            <div>
                <label class="form-label">Date Format</label>
                <select name="date_format" class="form-input">
                    @foreach(['d-m-Y', 'd/m/Y', 'Y-m-d', 'd M Y'] as $df)
                        <option value="{{ $df }}" @selected(($settings['general.date_format'] ?? 'd-m-Y') === $df)>{{ $df }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Time Format</label>
                <select name="time_format" class="form-input">
                    <option value="h:i A" @selected(($settings['general.time_format'] ?? 'h:i A') === 'h:i A')>12-hour (AM/PM)</option>
                    <option value="H:i" @selected(($settings['general.time_format'] ?? '') === 'H:i')>24-hour</option>
                </select>
            </div>
            <div><label class="form-label">Invoice Prefix</label><input type="text" name="invoice_prefix" value="{{ $settings['invoice.prefix'] ?? 'INV-' }}" class="form-input"></div>
            <div><label class="form-label">Next Invoice #</label><input type="number" name="invoice_next_number" value="{{ $settings['invoice.next_number'] ?? 1001 }}" class="form-input"></div>
            <div><label class="form-label">Default GST Rate (%)</label><input type="number" step="0.01" name="default_gst_rate" value="{{ $settings['tax.default_gst_rate'] ?? 18 }}" class="form-input"></div>
            <div class="sm:col-span-2 lg:col-span-4"><label class="form-label">Invoice Footer Note</label><input type="text" name="invoice_footer_note" value="{{ $settings['invoice.footer_note'] ?? '' }}" class="form-input"></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3 text-xs pt-2 border-t border-slate-100">
            <label class="flex items-center gap-2"><input type="checkbox" name="tax_enabled" value="1" @checked($settings['tax.tax_enabled'] ?? true)> Enable tax calculation</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="tax_inclusive" value="1" @checked($settings['tax.tax_inclusive'] ?? false)> Prices are tax-inclusive</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="email_alerts" value="1" @checked($settings['notifications.email_alerts'] ?? true)> Email alert notifications</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="sms_alerts" value="1" @checked($settings['notifications.sms_alerts'] ?? false)> SMS alert notifications</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="renewal_alerts" value="1" @checked($settings['notifications.renewal_alerts'] ?? true)> Subscription renewal reminders</label>
        </div>
        <button type="submit" class="btn-primary">Save Preferences</button>
    </form>

    <!-- Documents -->
    <div x-show="tab === 'documents'" x-cloak class="space-y-5">
        <form method="POST" action="{{ route('owner.settings.documents.upload') }}" enctype="multipart/form-data" class="card-surface p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @csrf
            <div>
                <label class="form-label">Document Type</label>
                <select name="document_type" required class="form-input py-2 text-xs">
                    @foreach($checklist as $item)
                        <option value="{{ $item['type'] }}">{{ $item['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="form-label">Label *</label><input type="text" name="document_label" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">License / Ref No.</label><input type="text" name="document_number" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Private File *</label><input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-input py-1.5 text-xs"></div>
            <button type="submit" class="btn-primary py-2 text-xs">Upload Securely</button>
        </form>

        <div class="card-surface overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="table-th">Document</th>
                            <th class="table-th">File</th>
                            <th class="table-th">Status</th>
                            <th class="table-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $doc)
                            <tr>
                                <td class="table-td text-xs font-semibold">{{ $doc->document_label }} <div class="text-[11px] font-normal text-slate-400">{{ $doc->document_number }}</div></td>
                                <td class="table-td text-xs">{{ $doc->original_name }} ({{ $doc->humanFileSize() }})</td>
                                <td class="table-td"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $doc->status->badgeClasses() }}">{{ $doc->status->label() }}</span></td>
                                <td class="table-td text-right space-x-1 whitespace-nowrap">
                                    <a href="{{ route('owner.settings.documents.download', $doc) }}" class="btn-secondary py-1 px-2.5 text-xs">Download</a>
                                    <form method="POST" action="{{ route('owner.settings.documents.delete', $doc) }}" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-danger py-1 px-2.5 text-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-td py-8 text-center text-slate-400">No documents uploaded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
