@extends('layouts.app')
@section('title', 'Journal Entries')
@section('header', 'Double-Entry Journal Vouchers')

@section('content')
<div class="space-y-6" x-data="{
    lines: [
        { account_id: '', description: '', debit: 0, credit: 0 },
        { account_id: '', description: '', debit: 0, credit: 0 },
    ],
    get totalDebit() { return this.lines.reduce((s, l) => s + (parseFloat(l.debit) || 0), 0); },
    get totalCredit() { return this.lines.reduce((s, l) => s + (parseFloat(l.credit) || 0), 0); },
    get balanced() { return this.totalDebit > 0 && Math.abs(this.totalDebit - this.totalCredit) < 0.01; }
}">
    @if(auth()->user()->hasPermission('finance_accounting.create') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating())
    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Create Journal Voucher</h2>
        <form method="POST" action="{{ route('accounting.journals.store') }}" class="space-y-4 text-sm">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <input type="date" name="entry_date" required value="{{ now()->toDateString() }}" class="rounded-xl border border-slate-200 px-3 py-2">
                <select name="branch_id" class="rounded-xl border border-slate-200 px-3 py-2">
                    <option value="">Organization-wide</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                </select>
                <input name="narration" required placeholder="Narration / Purpose of voucher" class="md:col-span-2 rounded-xl border border-slate-200 px-3 py-2">
            </div>

            <div class="space-y-2">
                <template x-for="(line, i) in lines" :key="i">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                        <select :name="`lines[${i}][account_id]`" x-model="line.account_id" required class="md:col-span-4 rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="">Select GL Account</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} ({{ ucfirst($acc->account_type) }})</option>
                            @endforeach
                        </select>
                        <input :name="`lines[${i}][description]`" x-model="line.description" placeholder="Line memo" class="md:col-span-3 rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <input type="number" step="0.01" min="0" :name="`lines[${i}][debit]`" x-model="line.debit" placeholder="Debit ₹" class="md:col-span-2 rounded-xl border border-slate-200 px-3 py-2 text-xs text-right">
                        <input type="number" step="0.01" min="0" :name="`lines[${i}][credit]`" x-model="line.credit" placeholder="Credit ₹" class="md:col-span-2 rounded-xl border border-slate-200 px-3 py-2 text-xs text-right">
                        <button type="button" @click="if(lines.length > 2) lines.splice(i, 1)" class="text-rose-500 text-xs font-bold md:col-span-1">✕</button>
                    </div>
                </template>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <button type="button" @click="lines.push({ account_id: '', description: '', debit: 0, credit: 0 })" class="text-xs font-semibold text-teal-600 hover:underline">+ Add Line</button>
                <div class="flex items-center gap-4 text-xs font-semibold">
                    <span>Dr: ₹<span x-text="totalDebit.toFixed(2)"></span></span>
                    <span>Cr: ₹<span x-text="totalCredit.toFixed(2)"></span></span>
                    <span :class="balanced ? 'text-emerald-600' : 'text-rose-600'" x-text="balanced ? 'Balanced ✓' : 'Unbalanced'"></span>
                    <label class="inline-flex items-center gap-1.5 text-slate-700 font-normal"><input type="checkbox" name="post_now" value="1" class="rounded border-slate-300"> Post immediately</label>
                    <button class="rounded-xl bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 text-xs font-semibold">Save Voucher</button>
                </div>
            </div>
        </form>
    </div>
    @endif

    <div class="rounded-2xl bg-white border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Journal Register</div>
        <div class="divide-y divide-slate-100">
            @forelse($entries as $entry)
                <div class="p-5 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-bold text-slate-900">{{ $entry->voucher_number }}</span>
                            <span class="text-xs text-slate-500 ml-2">{{ $entry->entry_date->format('d M Y') }} &bull; {{ ucfirst($entry->entry_type) }}</span>
                            <span class="ml-2 rounded-full px-2 py-0.5 text-[11px] font-semibold capitalize {{ match($entry->status) { 'posted' => 'bg-emerald-50 text-emerald-700', 'reversed' => 'bg-rose-50 text-rose-700', default => 'bg-amber-50 text-amber-700' } }}">{{ $entry->status }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="font-semibold">₹{{ number_format($entry->total_debit, 2) }}</span>
                            @if($entry->status === 'draft' && (auth()->user()->hasPermission('finance_accounting.approve') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating()))
                                <form method="POST" action="{{ route('accounting.journals.post', $entry) }}">@csrf<button class="rounded-lg bg-emerald-600 text-white px-2.5 py-1 font-semibold">Post</button></form>
                            @endif
                            @if($entry->status === 'posted' && (auth()->user()->hasPermission('finance_accounting.approve') || app(\App\Services\Tenant\TenantContext::class)->isImpersonating()))
                                <form method="POST" action="{{ route('accounting.journals.reverse', $entry) }}" class="flex items-center gap-1">
                                    @csrf
                                    <input name="reason" required placeholder="Reversal reason" class="rounded-lg border border-slate-200 px-2 py-1 text-xs w-36">
                                    <button class="rounded-lg bg-rose-100 text-rose-700 px-2.5 py-1 font-semibold">Reverse</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <p class="text-xs text-slate-600">{{ $entry->narration }}</p>
                    <table class="min-w-full text-xs bg-slate-50 rounded-xl overflow-hidden">
                        <tbody>
                            @foreach($entry->lines as $l)
                                <tr>
                                    <td class="px-3 py-1.5 font-mono text-slate-500 w-16">{{ $l->account?->code }}</td>
                                    <td class="px-3 py-1.5 font-medium text-slate-800">{{ $l->account?->name }}</td>
                                    <td class="px-3 py-1.5 text-slate-500">{{ $l->description }}</td>
                                    <td class="px-3 py-1.5 text-right w-28">{{ $l->debit > 0 ? '₹'.number_format($l->debit, 2) : '' }}</td>
                                    <td class="px-3 py-1.5 text-right w-28">{{ $l->credit > 0 ? '₹'.number_format($l->credit, 2) : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">No journal entries yet. Sync module transactions or create a manual voucher.</div>
            @endforelse
        </div>
        <div class="p-4">{{ $entries->links() }}</div>
    </div>
</div>
@endsection
