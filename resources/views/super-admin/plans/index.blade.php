@extends('layouts.app')
@section('title', 'Subscription Plans')
@section('header', 'Configurable Subscription Plans & Pricing')

@section('content')
<div class="space-y-6" x-data="{ editing: null }">
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($plans as $plan)
            <div class="card-surface p-5 flex flex-col justify-between {{ $plan->is_featured ? 'ring-2 ring-teal-500' : '' }}">
                <div>
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $plan->name }}</h3>
                            <p class="text-[11px] font-mono text-slate-400">{{ $plan->code }} &bull; {{ $plan->subscriptions_count }} active tenant(s)</p>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $plan->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $plan->is_active ? 'Active' : 'Hidden' }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-slate-600">{{ $plan->description }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                        <div class="rounded-lg bg-slate-50 p-2.5"><span class="text-slate-500">Monthly</span><p class="font-bold text-slate-900">₹{{ number_format((float) $plan->monthly_price, 0) }}</p></div>
                        <div class="rounded-lg bg-slate-50 p-2.5"><span class="text-slate-500">Yearly</span><p class="font-bold text-slate-900">₹{{ number_format((float) $plan->yearly_price, 0) }}</p></div>
                        <div class="rounded-lg bg-slate-50 p-2.5"><span class="text-slate-500">Users</span><p class="font-bold text-slate-900">{{ $plan->userLimitLabel() }}</p></div>
                        <div class="rounded-lg bg-slate-50 p-2.5"><span class="text-slate-500">Branches</span><p class="font-bold text-slate-900">{{ $plan->branchLimitLabel() }}</p></div>
                    </div>
                </div>
                <button type="button" @click="editing = editing === {{ $plan->id }} ? null : {{ $plan->id }}" class="btn-secondary mt-4 py-2 text-xs">
                    Edit Plan Settings
                </button>

                <form x-show="editing === {{ $plan->id }}" x-cloak method="POST" action="{{ route('super-admin.plans.update', $plan) }}" class="mt-4 pt-4 border-t border-slate-100 space-y-2.5 text-xs">
                    @csrf @method('PUT')
                    <input type="hidden" name="code" value="{{ $plan->code }}">
                    <input type="hidden" name="currency" value="{{ $plan->currency }}">
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="form-label">Name</label><input type="text" name="name" value="{{ $plan->name }}" class="form-input py-1.5 text-xs"></div>
                        <div><label class="form-label">Trial Days</label><input type="number" name="trial_days" value="{{ $plan->trial_days }}" class="form-input py-1.5 text-xs"></div>
                        <div><label class="form-label">Monthly (₹)</label><input type="number" step="0.01" name="monthly_price" value="{{ $plan->monthly_price }}" class="form-input py-1.5 text-xs"></div>
                        <div><label class="form-label">Yearly (₹)</label><input type="number" step="0.01" name="yearly_price" value="{{ $plan->yearly_price }}" class="form-input py-1.5 text-xs"></div>
                        <div><label class="form-label">Max Users (-1=∞)</label><input type="number" name="max_users" value="{{ $plan->max_users }}" class="form-input py-1.5 text-xs"></div>
                        <div><label class="form-label">Max Branches</label><input type="number" name="max_branches" value="{{ $plan->max_branches }}" class="form-input py-1.5 text-xs"></div>
                    </div>
                    <input type="hidden" name="storage_limit_mb" value="{{ $plan->storage_limit_mb }}">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)> Active</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" @checked($plan->is_featured)> Featured</label>
                    <button type="submit" class="btn-primary w-full py-1.5 text-xs">Save Changes</button>
                </form>
            </div>
        @endforeach
    </div>

    <!-- Add New Plan -->
    <form method="POST" action="{{ route('super-admin.plans.store') }}" class="card-surface p-6 space-y-4">
        @csrf
        <h2 class="text-sm font-bold text-slate-900">Create New Subscription Plan</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Code *</label><input type="text" name="code" required class="form-input py-2 text-xs" placeholder="growth"></div>
            <div><label class="form-label">Name *</label><input type="text" name="name" required class="form-input py-2 text-xs" placeholder="Growth"></div>
            <div><label class="form-label">Monthly Price (₹)</label><input type="number" step="0.01" name="monthly_price" value="1499" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Yearly Price (₹)</label><input type="number" step="0.01" name="yearly_price" value="14990" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Trial Days</label><input type="number" name="trial_days" value="14" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Max Users (-1 = Unlimited)</label><input type="number" name="max_users" value="15" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Max Branches</label><input type="number" name="max_branches" value="3" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Storage (MB)</label><input type="number" name="storage_limit_mb" value="2048" class="form-input py-2 text-xs"></div>
            <input type="hidden" name="currency" value="INR">
            <div class="sm:col-span-2"><label class="form-label">Description</label><input type="text" name="description" class="form-input py-2 text-xs"></div>
            <div class="sm:col-span-2"><label class="form-label">Features (one per line)</label><textarea name="features_text" rows="2" class="form-input py-2 text-xs" placeholder="Multi-branch management&#10;Priority support"></textarea></div>
        </div>
        <div class="flex items-center gap-4">
            <label class="text-xs flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
            <label class="text-xs flex items-center gap-2"><input type="checkbox" name="is_featured" value="1"> Featured</label>
            <label class="text-xs flex items-center gap-2"><input type="checkbox" name="is_custom" value="1"> Custom Pricing</label>
        </div>
        <button type="submit" class="btn-primary text-xs">Create Plan</button>
    </form>
</div>
@endsection
