@extends('layouts.app')
@section('title', 'Business Automation')
@section('header', 'Automation Rules & Execution History')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/80 p-4">
        <p class="text-sm text-slate-600">Automated operational alerts run safely via scheduled jobs — sensitive financial postings always require human approval.</p>
        <form method="POST" action="{{ route('finance.automation.run') }}">
            @csrf
            <button class="rounded-xl bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 text-xs font-semibold">Run Active Rules Now</button>
        </form>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Create Automation Rule</h2>
        <form method="POST" action="{{ route('finance.automation.rules.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 text-sm">
            @csrf
            <input name="name" required placeholder="Rule Name" class="md:col-span-2 rounded-xl border border-slate-200 px-3 py-2">
            <select name="trigger_event" class="rounded-xl border border-slate-200 px-3 py-2">
                <option value="low_stock">Low Stock Alert</option>
                <option value="near_expiry">Near Expiry Alert</option>
                <option value="overdue_receivables">Overdue Receivables</option>
                <option value="upcoming_payables">Upcoming Supplier Payables</option>
                <option value="pending_expenses">Pending Expense Approvals</option>
                <option value="pending_lab_approvals">Pending Lab Approvals</option>
            </select>
            <select name="channel" class="rounded-xl border border-slate-200 px-3 py-2">
                <option value="in_app">In-App</option>
                <option value="email">Email (Queued)</option>
                <option value="sms">SMS Provider</option>
                <option value="whatsapp">WhatsApp Provider</option>
            </select>
            <input type="number" name="threshold_value" min="1" value="15" class="rounded-xl border border-slate-200 px-3 py-2" title="Days or Stock Threshold">
            <input type="hidden" name="schedule_frequency" value="daily">
            <button class="rounded-xl bg-slate-900 text-white px-4 py-2 text-xs font-semibold">Save Rule</button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Configured Rules</div>
            <div class="divide-y divide-slate-100">
                @forelse($rules as $rule)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $rule->name }}</p>
                            <p class="text-xs text-slate-500">{{ str_replace('_', ' ', $rule->trigger_event) }} &bull; Threshold: {{ $rule->threshold_value }} &bull; {{ strtoupper($rule->channel) }}</p>
                        </div>
                        <form method="POST" action="{{ route('finance.automation.rules.toggle', $rule) }}">
                            @csrf
                            <button class="rounded-full px-3 py-1 text-xs font-semibold {{ $rule->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $rule->is_active ? 'Active' : 'Paused' }}</button>
                        </form>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">No automation rules configured yet.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Recent Execution Logs</div>
            <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                @forelse($logs as $log)
                    <div class="px-5 py-3 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-900">{{ str_replace('_', ' ', $log->trigger_event) }}</span>
                            <span class="text-slate-400">{{ $log->executed_at->format('d M, H:i') }}</span>
                        </div>
                        <p class="mt-0.5 text-slate-600">{{ $log->summary }}</p>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">No automation runs logged yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
