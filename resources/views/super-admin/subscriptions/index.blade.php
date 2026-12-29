@extends('layouts.app')
@section('title', 'Subscriptions')
@section('header', 'Tenant Subscriptions')

@section('content')
<div class="space-y-6">
    <!-- Assign / Override Subscription -->
    <form method="POST" action="{{ route('super-admin.subscriptions.assign') }}" class="card-surface p-5">
        @csrf
        <h2 class="text-sm font-bold text-slate-900 mb-3">Assign or Update Business Subscription</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="form-label">Business</label>
                <select name="tenant_id" required class="form-input py-2 text-xs">
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Plan</label>
                <select name="subscription_plan_id" required class="form-input py-2 text-xs">
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Cycle</label>
                <select name="billing_cycle" class="form-input py-2 text-xs">
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-input py-2 text-xs">
                    <option value="active">Active</option>
                    <option value="trialing">Free Trial</option>
                    <option value="expired">Expired</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <button type="submit" class="btn-primary py-2 text-xs">Assign Plan</button>
        </div>
    </form>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Active &amp; Historical Current Plans</h2>
            <form method="GET" class="flex gap-2">
                <select name="status" class="form-input py-1.5 text-xs" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Business</th>
                        <th class="table-th">Plan</th>
                        <th class="table-th">Cycle / Amount</th>
                        <th class="table-th">Starts / Expires</th>
                        <th class="table-th">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td class="table-td">
                                <div class="font-semibold text-slate-900 text-xs">{{ $sub->tenant?->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $sub->tenant?->code }}</div>
                            </td>
                            <td class="table-td text-xs font-semibold text-teal-700">{{ $sub->plan?->name }}</td>
                            <td class="table-td text-xs">{{ $sub->billing_cycle->label() }} &bull; ₹{{ number_format((float) $sub->amount, 2) }}</td>
                            <td class="table-td text-xs">{{ $sub->starts_at?->format('d M Y') }} &rarr; {{ $sub->ends_at?->format('d M Y') ?? 'Unlimited' }}</td>
                            <td class="table-td">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $sub->status->badgeClasses() }}">{{ $sub->status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-8 text-center text-slate-400">No subscriptions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $subscriptions->links() }}</div>
    </div>
</div>
@endsection
