@extends('layouts.app')
@section('title', $tenant->name)
@section('header', 'Business Verification & Details')

@section('content')
<div class="space-y-6">
    <!-- Header Card -->
    <div class="card-surface p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-xl font-bold text-slate-900">{{ $tenant->name }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $tenant->business_type->badgeClasses() }}">{{ $tenant->business_type->shortLabel() }}</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $tenant->status->badgeClasses() }}">{{ $tenant->status->label() }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Code: <span class="font-mono font-semibold text-slate-700">{{ $tenant->code }}</span> &bull; UUID: <span class="font-mono">{{ $tenant->uuid }}</span></p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('super-admin.businesses.switch', $tenant) }}">
                @csrf
                <button type="submit" class="btn-sky py-2 text-xs">Switch Into Tenant</button>
            </form>
            @if($tenant->status !== \App\Enums\TenantStatus::ACTIVE)
                <form method="POST" action="{{ route('super-admin.businesses.approve', $tenant) }}">
                    @csrf
                    <button type="submit" class="btn-primary py-2 text-xs">Approve &amp; Activate</button>
                </form>
            @endif
            @if($tenant->status === \App\Enums\TenantStatus::SUSPENDED)
                <form method="POST" action="{{ route('super-admin.businesses.activate', $tenant) }}">
                    @csrf
                    <button type="submit" class="btn-primary py-2 text-xs">Reactivate</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <!-- Profile & Licenses -->
        <div class="card-surface p-5 lg:col-span-2 space-y-4">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Business Profile &amp; Licenses</h3>
            <dl class="grid sm:grid-cols-2 gap-4 text-xs">
                <div><dt class="text-slate-400 font-semibold uppercase">Owner</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $tenant->profile?->owner_name }}</dd></div>
                <div><dt class="text-slate-400 font-semibold uppercase">Email / Mobile</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $tenant->profile?->email }} &bull; {{ $tenant->profile?->mobile }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-400 font-semibold uppercase">Address</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $tenant->profile?->fullAddress() }}</dd></div>
                <div><dt class="text-slate-400 font-semibold uppercase">GSTIN</dt><dd class="mt-0.5 font-mono text-slate-800">{{ $tenant->profile?->gstin ?? 'Not provided' }}</dd></div>
                <div><dt class="text-slate-400 font-semibold uppercase">Primary License No.</dt><dd class="mt-0.5 font-mono text-slate-800">{{ $tenant->profile?->license_number ?? 'Not provided' }}</dd></div>
            </dl>
            @if(!empty($tenant->profile?->license_details))
                <div class="pt-3 border-t border-slate-100">
                    <p class="text-[11px] font-bold uppercase text-slate-500 mb-2">Vertical-Specific License Fields</p>
                    <div class="grid sm:grid-cols-2 gap-2 text-xs">
                        @foreach($tenant->profile->license_details as $k => $v)
                            <div class="rounded-lg bg-slate-50 px-3 py-2 border border-slate-100">
                                <span class="text-slate-500 capitalize">{{ str_replace('_', ' ', $k) }}:</span>
                                <span class="font-semibold text-slate-800 ml-1">{{ $v ?: '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Suspend / Reject Actions -->
        <div class="space-y-4">
            <div class="card-surface p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-2">Current Subscription</h3>
                @if($tenant->currentSubscription)
                    <p class="text-base font-bold text-teal-700">{{ $tenant->currentSubscription->plan?->name }}</p>
                    <p class="text-xs text-slate-500 mt-1">Status: {{ $tenant->currentSubscription->status->label() }}</p>
                    <p class="text-xs text-slate-500">Expires: {{ $tenant->currentSubscription->ends_at?->format('d M Y') ?? 'N/A' }}</p>
                @else
                    <p class="text-xs text-slate-400">No active subscription.</p>
                @endif
            </div>

            @if($tenant->status === \App\Enums\TenantStatus::ACTIVE)
                <form method="POST" action="{{ route('super-admin.businesses.suspend', $tenant) }}" class="card-surface p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-rose-700">Suspend Business</h3>
                    <textarea name="reason" rows="2" required class="form-input text-xs" placeholder="Reason for suspension..."></textarea>
                    <button type="submit" class="btn-danger w-full py-2 text-xs">Suspend Account</button>
                </form>
            @elseif(in_array($tenant->status, [\App\Enums\TenantStatus::PENDING_VERIFICATION, \App\Enums\TenantStatus::PENDING_APPROVAL], true))
                <form method="POST" action="{{ route('super-admin.businesses.reject', $tenant) }}" class="card-surface p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-slate-800">Reject Registration</h3>
                    <textarea name="reason" rows="2" required class="form-input text-xs" placeholder="Reason for rejection..."></textarea>
                    <button type="submit" class="btn-danger w-full py-2 text-xs">Reject Application</button>
                </form>
            @endif
        </div>
    </div>

    <!-- Verification Documents -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900">Verification Documents</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Document</th>
                        <th class="table-th">File</th>
                        <th class="table-th">Status</th>
                        <th class="table-th">Review Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenant->documents as $doc)
                        <tr>
                            <td class="table-td">
                                <p class="font-semibold text-slate-800 text-xs">{{ $doc->document_label }}</p>
                                <p class="text-[11px] text-slate-500">{{ $doc->document_type }} {{ $doc->document_number ? '• '.$doc->document_number : '' }}</p>
                            </td>
                            <td class="table-td text-xs">
                                <a href="{{ route('super-admin.businesses.documents.download', [$tenant, $doc]) }}" class="text-teal-600 font-semibold hover:underline">
                                    {{ $doc->original_name }} ({{ $doc->humanFileSize() }})
                                </a>
                            </td>
                            <td class="table-td">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $doc->status->badgeClasses() }}">{{ $doc->status->label() }}</span>
                            </td>
                            <td class="table-td">
                                <form method="POST" action="{{ route('super-admin.businesses.documents.review', [$tenant, $doc]) }}" class="flex items-center gap-2">
                                    @csrf
                                    <select name="status" class="form-input py-1.5 text-xs w-28">
                                        <option value="verified" @selected($doc->status->value === 'verified')>Verify</option>
                                        <option value="rejected" @selected($doc->status->value === 'rejected')>Reject</option>
                                    </select>
                                    <input type="text" name="review_notes" placeholder="Notes..." value="{{ $doc->review_notes }}" class="form-input py-1.5 text-xs w-40">
                                    <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-td text-center text-slate-400 py-8">No documents uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
