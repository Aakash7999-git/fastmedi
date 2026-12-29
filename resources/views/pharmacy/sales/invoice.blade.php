@extends('layouts.app')
@section('title', 'Invoice '.$sale->invoice_number)
@section('header', 'Pharmacy Tax Invoice')

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-wrap items-center justify-between gap-2">
        <div class="flex gap-2">
            <a href="{{ route('pharmacy.sales.index') }}" class="btn-secondary py-2 text-xs">&larr; All Sales</a>
            <a href="{{ route('pharmacy.sales.invoice', [$sale, 'format' => 'a4']) }}" class="btn-secondary py-2 text-xs">A4 View</a>
            <a href="{{ route('pharmacy.sales.invoice', [$sale, 'format' => 'thermal']) }}" class="btn-secondary py-2 text-xs">Thermal 80mm</a>
        </div>
        <div class="flex gap-2">
            @if($sale->customer_mobile)
                @php
                    $waPhone = preg_replace('/\D/', '', $sale->customer_mobile);
                    $waText = rawurlencode("Invoice {$sale->invoice_number} from {$tenant->name}. Total: INR {$sale->grand_total}. Date: {$sale->sale_date->format('d M Y')}. Thank you!");
                @endphp
                <a href="https://wa.me/91{{ $waPhone }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn-sky py-2 text-xs">Share on WhatsApp</a>
            @endif
            <button type="button" onclick="window.print()" class="btn-primary py-2 text-xs">Print Invoice / PDF</button>
        </div>
    </div>

    <!-- Printable Invoice Sheet -->
    <div class="card-surface p-6 sm:p-8 {{ $format === 'thermal' ? 'max-w-[320px] mx-auto thermal-receipt' : 'max-w-4xl mx-auto' }}">
        <div class="flex items-start justify-between border-b border-slate-200 pb-4 gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">{{ $tenant->name }}</h2>
                <p class="text-[11px] text-slate-600">{{ $tenant->profile?->fullAddress() }}</p>
                @if($settings->drug_license_number)
                    <p class="text-[11px] font-mono text-slate-600">DL: {{ $settings->drug_license_number }}</p>
                @endif
                @if($tenant->profile?->gstin)
                    <p class="text-[11px] font-mono text-slate-600">GSTIN: {{ $tenant->profile->gstin }}</p>
                @endif
            </div>
            <div class="text-right text-[11px]">
                <p class="font-mono font-bold text-slate-900 text-sm">{{ $sale->invoice_number }}</p>
                <p class="text-slate-500">{{ $sale->sale_date->format('d M Y') }}</p>
                <p class="mt-1 uppercase font-bold text-teal-700">{{ $sale->payment_status }}</p>
            </div>
        </div>

        <div class="py-3 text-[11px] flex flex-wrap justify-between gap-2 border-b border-slate-100">
            <div><strong>Customer:</strong> {{ $sale->customer_name }} {{ $sale->customer_mobile ? '('.$sale->customer_mobile.')' : '' }}</div>
            @if($sale->prescribing_doctor)
                <div><strong>Doctor:</strong> {{ $sale->prescribing_doctor }} {{ $sale->prescription_reference ? '• Rx: '.$sale->prescription_reference : '' }}</div>
            @endif
        </div>

        <div class="overflow-x-auto my-4">
            <table class="w-full text-[11px]">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-slate-500">
                        <th class="py-2">Medicine</th>
                        <th class="py-2">Batch / Exp</th>
                        <th class="py-2 text-right">Qty</th>
                        <th class="py-2 text-right">Rate</th>
                        <th class="py-2 text-right">GST%</th>
                        <th class="py-2 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="py-2 font-semibold text-slate-900">{{ $item->medicine_name }}</td>
                            <td class="py-2 font-mono text-slate-600">{{ $item->batch_number }}<br>{{ $item->expiry_date->format('m/Y') }}</td>
                            <td class="py-2 text-right">{{ $item->quantity }}</td>
                            <td class="py-2 text-right">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="py-2 text-right">{{ $item->gst_rate }}%</td>
                            <td class="py-2 text-right font-semibold">₹{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 pt-3 ml-auto max-w-xs space-y-1 text-xs">
            <div class="flex justify-between"><span>Subtotal</span><span>₹{{ number_format((float) $sale->subtotal, 2) }}</span></div>
            <div class="flex justify-between text-rose-600"><span>Discount</span><span>-₹{{ number_format((float) $sale->discount_amount, 2) }}</span></div>
            <div class="flex justify-between"><span>GST</span><span>₹{{ number_format((float) $sale->tax_amount, 2) }}</span></div>
            <div class="flex justify-between font-extrabold text-sm text-slate-900 pt-2 border-t border-slate-200">
                <span>Grand Total</span><span>₹{{ number_format((float) $sale->grand_total, 2) }}</span>
            </div>
            <div class="flex justify-between text-[11px] text-slate-500"><span>Paid / Due</span><span>₹{{ number_format((float) $sale->paid_amount, 2) }} / ₹{{ number_format((float) $sale->due_amount, 2) }}</span></div>
        </div>

        @if($settings->invoice_footer)
            <p class="mt-6 pt-3 border-t border-dashed border-slate-300 text-center text-[10px] text-slate-500">{{ $settings->invoice_footer }}</p>
        @endif
    </div>

    <!-- Return / Cancel Controls -->
    @if($sale->status !== 'cancelled')
        <div class="no-print max-w-4xl mx-auto grid md:grid-cols-2 gap-5">
            <form method="POST" action="{{ route('pharmacy.sales.return', $sale) }}" class="card-surface p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Process Sales Return</h3>
                @foreach($sale->items as $idx => $item)
                    @if($item->returnableQuantity() > 0)
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="truncate">{{ $item->medicine_name }} ({{ $item->batch_number }}, max {{ $item->returnableQuantity() }})</span>
                            <input type="hidden" name="items[{{ $idx }}][sale_item_id]" value="{{ $item->id }}">
                            <input type="number" name="items[{{ $idx }}][quantity]" min="0" max="{{ $item->returnableQuantity() }}" value="0" class="w-16 rounded border border-slate-200 px-2 py-1 text-center">
                        </div>
                    @endif
                @endforeach
                <select name="refund_method" class="form-input py-1.5 text-xs">
                    <option value="cash">Cash Refund</option>
                    <option value="upi">UPI Refund</option>
                    <option value="credit_note">Credit Note</option>
                    <option value="adjust_due">Adjust Customer Due</option>
                </select>
                <input type="text" name="reason" required placeholder="Return reason" class="form-input py-1.5 text-xs">
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="restock_items" value="1" checked> Restock returned items into original batch</label>
                <button type="submit" class="btn-secondary w-full py-2 text-xs">Issue Sales Return &amp; Credit Note</button>
            </form>

            <form method="POST" action="{{ route('pharmacy.sales.cancel', $sale) }}" class="card-surface p-5 space-y-3" onsubmit="return confirm('Cancel this invoice and restore stock?')">
                @csrf
                <h3 class="text-sm font-bold text-rose-700">Cancel Invoice (Authorized)</h3>
                <p class="text-xs text-slate-500">Reverses batch stock deductions and customer credit balance.</p>
                <textarea name="reason" rows="3" required placeholder="Reason for cancellation..." class="form-input text-xs"></textarea>
                <button type="submit" class="btn-danger w-full py-2 text-xs">Cancel Invoice</button>
            </form>
        </div>
    @endif
</div>
@endsection
