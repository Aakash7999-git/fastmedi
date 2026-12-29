@extends('layouts.app')
@section('title', 'Subscription & Billing')
@section('header', 'Subscription & Billing')

@section('content')
<div class="space-y-6">
    @if($currentSubscription)
        <div class="card-surface p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-l-4 border-l-teal-600">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-lg font-bold text-slate-900">{{ $currentSubscription->plan?->name }} Plan</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $currentSubscription->status->badgeClasses() }}">{{ $currentSubscription->status->label() }}</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Valid until: <strong>{{ $currentSubscription->ends_at?->format('d M Y') ?? 'Unlimited' }}</strong>
                    @if($currentSubscription->daysRemaining() !== null) &bull; {{ $currentSubscription->daysRemaining() }} days left @endif
                </p>
            </div>
            <div class="flex items-center gap-6 text-xs">
                <div><span class="text-slate-400">Staff Usage</span><p class="text-base font-bold text-slate-900">{{ $userCount }} / {{ $tenant->effectiveUserLimit() < 0 ? '∞' : $tenant->effectiveUserLimit() }}</p></div>
                <div><span class="text-slate-400">Branch Usage</span><p class="text-base font-bold text-slate-900">{{ $branchCount }} / {{ $tenant->effectiveBranchLimit() < 0 ? '∞' : $tenant->effectiveBranchLimit() }}</p></div>
            </div>
        </div>
    @endif

    <!-- Plan Comparison -->
    <div class="grid md:grid-cols-2 xl:grid-cols-5 gap-4">
        @foreach($plans as $plan)
            <div class="card-surface p-5 flex flex-col justify-between {{ $currentSubscription?->subscription_plan_id === $plan->id ? 'ring-2 ring-teal-500' : '' }}">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $plan->name }}</h3>
                    <p class="mt-1 text-xl font-extrabold text-slate-900">
                        @if($plan->is_custom) Custom @else ₹{{ number_format((float) $plan->monthly_price, 0) }}<span class="text-xs font-normal text-slate-500">/mo</span> @endif
                    </p>
                    <p class="text-[11px] text-slate-500">{{ $plan->is_custom ? 'Contact sales' : '₹'.number_format((float) $plan->yearly_price, 0).'/yr' }}</p>
                    <ul class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-600">
                        <li>{{ $plan->userLimitLabel() }} Users &bull; {{ $plan->branchLimitLabel() }} Branches</li>
                        @foreach($plan->features->take(4) as $f)
                            <li class="{{ $f->is_enabled ? '' : 'line-through text-slate-400' }}">{{ $f->feature_label }}</li>
                        @endforeach
                    </ul>
                </div>
                @if($currentSubscription?->subscription_plan_id === $plan->id)
                    <span class="mt-4 block text-center rounded-xl bg-teal-50 py-2 text-xs font-semibold text-teal-700">Current Plan</span>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Submit Manual Payment (Razorpay Scaffold Ready) -->
    <form method="POST" action="{{ route('owner.subscription.payments.store') }}" enctype="multipart/form-data" class="card-surface p-6 space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Upgrade / Renew via Manual Payment</h2>
                <p class="text-xs text-slate-500">GST ({{ $gstRate }}%) applied automatically. Razorpay online gateway is architected and activates when keys are configured in <code>.env</code>.</p>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="form-label">Select Plan *</label>
                <select name="subscription_plan_id" required class="form-input py-2 text-xs">
                    @foreach($plans->where('is_custom', false) as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }} (₹{{ number_format((float) $plan->monthly_price, 0) }}/mo)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Billing Cycle *</label>
                <select name="billing_cycle" class="form-input py-2 text-xs">
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div>
                <label class="form-label">Payment Method *</label>
                <select name="payment_method" class="form-input py-2 text-xs">
                    <option value="upi">UPI</option>
                    <option value="bank_transfer">Bank Transfer (NEFT/IMPS)</option>
                    <option value="cheque">Cheque</option>
                    <option value="cash">Cash</option>
                </select>
            </div>
            <div><label class="form-label">Transaction / UTR Ref *</label><input type="text" name="reference_number" required class="form-input py-2 text-xs" placeholder="UTR / Ref No."></div>
            <button type="submit" class="btn-primary py-2 text-xs">Submit for Approval</button>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <input type="text" name="notes" placeholder="Optional remarks" class="form-input py-2 text-xs">
            <input type="file" name="proof_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-input py-1.5 text-xs">
        </div>
    </form>

    <!-- Payments History -->
    <div class="card-surface overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">Payment History &amp; Invoices</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Invoice</th>
                        <th class="table-th">Plan</th>
                        <th class="table-th">Total (incl. GST)</th>
                        <th class="table-th">Status</th>
                        <th class="table-th text-right">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $pay)
                        <tr>
                            <td class="table-td font-mono text-xs font-semibold">{{ $pay->invoice_number }}</td>
                            <td class="table-td text-xs">{{ $pay->plan?->name }} ({{ $pay->billing_cycle->label() }})</td>
                            <td class="table-td text-xs font-bold">₹{{ number_format((float) $pay->total_amount, 2) }}</td>
                            <td class="table-td"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $pay->status->badgeClasses() }}">{{ $pay->status->label() }}</span></td>
                            <td class="table-td text-right"><a href="{{ route('owner.subscription.payments.invoice', $pay) }}" class="btn-secondary py-1 px-3 text-xs">View Invoice</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No payments submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
