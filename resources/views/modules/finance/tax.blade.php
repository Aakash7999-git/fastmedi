@extends('layouts.app')
@section('title', 'GST & Tax Management')
@section('header', 'GST & Tax Summary (India)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/80 p-4">
        <form method="GET" class="flex items-center gap-2 text-xs">
            <select name="preset" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-slate-50">
                <option value="this_month" @selected($preset==='this_month')>This Month</option>
                <option value="prev_month" @selected($preset==='prev_month')>Previous Month</option>
                <option value="fy" @selected($preset==='fy')>This Financial Year</option>
            </select>
            <span class="text-slate-500">{{ $from }} &rarr; {{ $to }}</span>
        </form>
        <a href="{{ route('finance.exports.csv', ['type' => 'gst', 'from' => $from, 'to' => $to]) }}" class="rounded-xl bg-teal-600 text-white px-4 py-2 text-xs font-semibold">Export GST CSV</a>
    </div>

    <p class="text-xs text-slate-600 bg-sky-50 border border-sky-200/70 rounded-xl px-4 py-2.5">
        Note: Tax summaries are compiled from recorded module invoices and approved expenses to assist qualified accountants. Verify applicability and exemptions under current GST rules before statutory filing.
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs uppercase font-semibold text-slate-500">Taxable Sales</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₹{{ number_format($summary['taxable_sales'], 2) }}</p>
            <p class="text-xs text-slate-500">Exempt: ₹{{ number_format($summary['exempt_sales'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs uppercase font-semibold text-slate-500">Output GST</p>
            <p class="mt-2 text-xl font-bold text-rose-700">₹{{ number_format($summary['output_gst'], 2) }}</p>
            <p class="text-xs text-slate-500">CGST ₹{{ number_format($summary['cgst_output'], 2) }} | SGST ₹{{ number_format($summary['sgst_output'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <p class="text-xs uppercase font-semibold text-slate-500">Input Tax Credit</p>
            <p class="mt-2 text-xl font-bold text-emerald-700">₹{{ number_format($summary['input_gst'], 2) }}</p>
            <p class="text-xs text-slate-500">CGST ₹{{ number_format($summary['cgst_input'], 2) }} | SGST ₹{{ number_format($summary['sgst_input'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-slate-900 text-white p-5">
            <p class="text-xs uppercase font-semibold text-slate-400">Net Tax Payable / (Credit)</p>
            <p class="mt-2 text-xl font-bold">₹{{ number_format($summary['net_tax_liability'], 2) }}</p>
        </div>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Configure Tax Slabs (HSN / SAC)</h2>
        <form method="POST" action="{{ route('finance.tax.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 text-sm mb-6">
            @csrf
            <input name="name" required placeholder="e.g. Standard Medicines 12%" class="md:col-span-2 rounded-xl border border-slate-200 px-3 py-2">
            <input name="hsn_sac_code" placeholder="HSN/SAC (3004)" class="rounded-xl border border-slate-200 px-3 py-2">
            <select name="module" class="rounded-xl border border-slate-200 px-3 py-2">
                <option value="pharmacy">Pharmacy</option>
                <option value="clinic">Clinic</option>
                <option value="hospital">Hospital</option>
                <option value="laboratory">Laboratory</option>
                <option value="general">General</option>
            </select>
            <input type="number" step="0.01" min="0" max="28" name="gst_rate" value="12" class="rounded-xl border border-slate-200 px-3 py-2">
            <button class="rounded-xl bg-teal-600 text-white px-4 py-2 text-xs font-semibold">Add Rule</button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-2.5 text-left">Name</th><th class="px-4 py-2.5 text-left">HSN/SAC</th><th class="px-4 py-2.5 text-left">Module</th><th class="px-4 py-2.5 text-right">GST %</th><th class="px-4 py-2.5 text-right">CGST / SGST</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($configs as $c)
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $c->name }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $c->hsn_sac_code ?: '—' }}</td>
                            <td class="px-4 py-2.5 capitalize text-xs">{{ $c->module }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ $c->is_exempt ? 'Exempt' : $c->gst_rate.'%' }}</td>
                            <td class="px-4 py-2.5 text-right text-xs text-slate-600">{{ $c->cgst_rate }}% / {{ $c->sgst_rate }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-5 text-center text-slate-500">No custom tax rules configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
