@extends('layouts.app')
@section('title', 'POS Billing')
@section('header', 'Fast Pharmacy POS Billing')

@section('content')
<div x-data="posApp({
    searchUrl: '{{ route('pharmacy.pos.search') }}',
    checkoutUrl: '{{ route('pharmacy.pos.checkout') }}',
    csrf: '{{ csrf_token() }}',
    branchId: {{ $branches->first()?->id ?? 'null' }},
    idempotencyKey: '{{ $idempotencyKey }}',
    pricesIncludeGst: {{ $settings->prices_include_gst ? 'true' : 'false' }},
})" @keydown.window="handleShortcut($event)" class="grid lg:grid-cols-12 gap-5 items-start">

    <!-- Left: Search + Cart (8 cols) -->
    <div class="lg:col-span-8 min-w-0 space-y-4">
        <!-- Keyboard-First Search & Barcode Input -->
        <div class="card-surface p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-slate-700">Shortcuts:</span>
                    <kbd class="rounded bg-slate-100 px-1.5 py-0.5 font-mono border border-slate-200">F2</kbd> Search/Scan
                    <kbd class="rounded bg-slate-100 px-1.5 py-0.5 font-mono border border-slate-200">F4</kbd> Customer
                    <kbd class="rounded bg-slate-100 px-1.5 py-0.5 font-mono border border-slate-200">F9</kbd> Bill
                    <kbd class="rounded bg-slate-100 px-1.5 py-0.5 font-mono border border-slate-200">Esc</kbd> Clear
                </div>
                <select x-model="branchId" @change="fetchMedicines()" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="relative">
                <input x-ref="searchInput" type="text" x-model="query"
                    @input.debounce.200ms="fetchMedicines()"
                    @keydown.enter.prevent="handleBarcodeEnter()"
                    autofocus
                    class="form-input pl-4 pr-20 py-3 text-sm font-medium border-teal-300 focus:border-teal-600"
                    placeholder="Scan barcode or search medicine name, generic, brand...">
                <button type="button" @click="query = ''; results = []; $refs.searchInput.focus()" x-show="query"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-slate-600">Clear</button>
            </div>

            <!-- Live Search Dropdown -->
            <div x-show="results.length > 0" x-cloak class="rounded-xl border border-slate-200 bg-white divide-y divide-slate-100 max-h-64 overflow-y-auto shadow-md">
                <template x-for="med in results" :key="med.id">
                    <button type="button" @click="addToCart(med)"
                        class="w-full px-4 py-2.5 text-left hover:bg-teal-50/60 transition flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate">
                                <span x-text="med.name"></span>
                                <span x-show="med.strength" class="text-xs font-normal text-slate-500" x-text="' ' + med.strength"></span>
                                <span x-show="med.is_restricted" class="ml-1.5 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 ring-1 ring-rose-200" x-text="'Sch ' + med.prescription_category"></span>
                            </p>
                            <p class="text-[11px] text-slate-500">
                                <span x-text="med.generic_name || med.dosage_form || 'Medicine'"></span>
                                &bull; Barcode: <span class="font-mono" x-text="med.barcode || '—'"></span>
                                &bull; GST: <span x-text="med.gst_rate + '%'"></span>
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-teal-700" x-text="'₹' + Number(med.selling_price).toFixed(2)"></p>
                            <p class="text-[11px] font-semibold" :class="med.total_stock > 0 ? 'text-emerald-600' : 'text-rose-600'"
                                x-text="med.total_stock > 0 ? (med.total_stock + ' in stock (FEFO)') : 'No sellable stock'"></p>
                        </div>
                    </button>
                </template>
            </div>
        </div>

        <!-- Cart Table -->
        <div class="card-surface overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Invoice Items (<span x-text="cart.length"></span>)</h3>
                <button type="button" x-show="cart.length > 0" @click="cart = []" class="text-xs font-semibold text-rose-600 hover:underline">Clear Cart</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr>
                            <th class="table-th">Medicine</th>
                            <th class="table-th">Batch (FEFO)</th>
                            <th class="table-th w-20">Qty</th>
                            <th class="table-th w-24">Rate (₹)</th>
                            <th class="table-th w-16">Disc%</th>
                            <th class="table-th">GST%</th>
                            <th class="table-th text-right">Total</th>
                            <th class="table-th w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, idx) in cart" :key="item.uid">
                            <tr class="hover:bg-slate-50/60">
                                <td class="table-td font-semibold text-slate-900">
                                    <span x-text="item.name"></span>
                                    <span x-show="item.is_restricted" class="block text-[10px] font-bold text-rose-600">Prescription Required (Sch <span x-text="item.prescription_category"></span>)</span>
                                </td>
                                <td class="table-td">
                                    <select x-model="item.batch_id" @change="onBatchChange(item)" class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] max-w-[155px]">
                                        <template x-for="b in item.batches" :key="b.id">
                                            <option :value="b.id" x-text="b.batch_number + ' (' + b.expiry_label + ', ' + b.available_quantity + ')'"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="table-td"><input type="number" min="1" x-model.number="item.quantity" class="w-16 rounded-lg border border-slate-200 px-2 py-1 text-center font-semibold"></td>
                                <td class="table-td"><input type="number" step="0.01" min="0" x-model.number="item.unit_price" class="w-20 rounded-lg border border-slate-200 px-2 py-1 text-right"></td>
                                <td class="table-td"><input type="number" step="0.1" min="0" max="100" x-model.number="item.discount_percent" class="w-14 rounded-lg border border-slate-200 px-1.5 py-1 text-center"></td>
                                <td class="table-td text-slate-500" x-text="item.gst_rate + '%'"></td>
                                <td class="table-td text-right font-bold text-slate-900" x-text="'₹' + lineTotal(item).toFixed(2)"></td>
                                <td class="table-td text-right">
                                    <button type="button" @click="cart.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="cart.length === 0">
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                Scan a barcode or press <kbd class="px-1.5 py-0.5 bg-slate-100 rounded border">F2</kbd> to add medicines to the invoice.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right: Customer, Rx, Summary & Payment (4 cols) -->
    <div class="lg:col-span-4 min-w-0 space-y-4">
        <div class="card-surface p-5 space-y-4">
            <div x-show="errorMessage" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-medium text-rose-700" x-text="errorMessage"></div>

            <div>
                <label class="form-label">Customer (F4)</label>
                <select x-ref="customerSelect" x-model="customerId" class="form-input py-2 text-xs">
                    <option value="">Walk-in Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} {{ $c->mobile ? '('.$c->mobile.')' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2" x-show="!customerId">
                <input type="text" x-model="customerName" placeholder="Walk-in name" class="form-input py-1.5 text-xs">
                <input type="text" x-model="customerMobile" placeholder="Mobile (optional)" class="form-input py-1.5 text-xs">
            </div>

            <div x-show="hasRestricted" x-cloak class="rounded-xl bg-rose-50/80 border border-rose-200 p-3 space-y-2">
                <p class="text-[11px] font-bold text-rose-700">Schedule H / H1 / X Medicine Detected</p>
                <input type="text" x-model="prescribingDoctor" placeholder="Prescribing Doctor Name *" class="form-input py-1.5 text-xs">
                <input type="text" x-model="prescriptionRef" placeholder="Prescription Ref / Reg No." class="form-input py-1.5 text-xs">
            </div>

            <!-- Totals -->
            <div class="border-t border-b border-slate-100 py-3 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600"><span>Subtotal</span><span x-text="'₹' + totals.subtotal.toFixed(2)"></span></div>
                <div class="flex justify-between text-slate-600"><span>Line Discounts</span><span class="text-rose-600" x-text="'-₹' + totals.discount.toFixed(2)"></span></div>
                <div class="flex justify-between items-center text-slate-600">
                    <span>Extra Bill Discount</span>
                    <input type="number" step="0.01" min="0" x-model.number="extraDiscount" class="w-20 rounded border border-slate-200 px-2 py-0.5 text-right text-xs">
                </div>
                <div class="flex justify-between text-slate-600"><span>GST (Configurable Slab)</span><span x-text="'₹' + totals.tax.toFixed(2)"></span></div>
                <div class="flex justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-slate-100">
                    <span>Net Payable</span>
                    <span class="text-teal-700" x-text="'₹' + totals.grandTotal.toFixed(2)"></span>
                </div>
            </div>

            <!-- Payment Mode -->
            <div class="space-y-2.5">
                <label class="form-label mb-0">Payment Mode</label>
                <div class="grid grid-cols-3 gap-1.5 text-xs">
                    @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'credit' => 'Credit', 'split' => 'Split'] as $k => $lbl)
                        <button type="button" @click="paymentMode = '{{ $k }}'"
                            :class="paymentMode === '{{ $k }}' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="rounded-lg py-2 font-semibold transition">{{ $lbl }}</button>
                    @endforeach
                </div>

                <div x-show="paymentMode === 'upi' || paymentMode === 'card'" x-cloak>
                    <input type="text" x-model="paymentRef" placeholder="UPI / Card Reference No." class="form-input py-1.5 text-xs">
                </div>

                <div x-show="paymentMode === 'split'" x-cloak class="space-y-1.5 rounded-xl bg-slate-50 p-3 border border-slate-200 text-xs">
                    <div class="flex items-center justify-between gap-2"><span>Cash (₹)</span><input type="number" step="0.01" min="0" x-model.number="split.cash" class="w-24 rounded border border-slate-200 px-2 py-1 text-right"></div>
                    <div class="flex items-center justify-between gap-2"><span>UPI (₹)</span><input type="number" step="0.01" min="0" x-model.number="split.upi" class="w-24 rounded border border-slate-200 px-2 py-1 text-right"></div>
                    <div class="flex items-center justify-between gap-2"><span>Card (₹)</span><input type="number" step="0.01" min="0" x-model.number="split.card" class="w-24 rounded border border-slate-200 px-2 py-1 text-right"></div>
                    <div class="flex items-center justify-between gap-2"><span>Credit Due (₹)</span><input type="number" step="0.01" min="0" x-model.number="split.credit" class="w-24 rounded border border-slate-200 px-2 py-1 text-right"></div>
                </div>
            </div>

            <button type="button" @click="submitSale()" :disabled="submitting || cart.length === 0" class="btn-primary w-full py-3 text-sm">
                <span x-show="!submitting">Generate Invoice (F9)</span>
                <span x-show="submitting">Processing safely...</span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function posApp(cfg) {
    return {
        query: '',
        results: [],
        cart: [],
        branchId: cfg.branchId,
        customerId: '',
        customerName: 'Walk-in Customer',
        customerMobile: '',
        prescribingDoctor: '',
        prescriptionRef: '',
        extraDiscount: 0,
        paymentMode: 'cash',
        paymentRef: '',
        split: { cash: 0, upi: 0, card: 0, credit: 0 },
        submitting: false,
        errorMessage: '',

        get hasRestricted() {
            return this.cart.some(i => i.is_restricted);
        },
        get totals() {
            let subtotal = 0, discount = 0, tax = 0;
            this.cart.forEach(item => {
                const gross = (item.quantity || 0) * (item.unit_price || 0);
                const disc = gross * ((item.discount_percent || 0) / 100);
                const net = gross - disc;
                const itemTax = cfg.pricesIncludeGst
                    ? (net - (net / (1 + (item.gst_rate / 100))))
                    : (net * (item.gst_rate / 100));
                subtotal += gross;
                discount += disc;
                tax += itemTax;
            });
            const totalDisc = discount + (Number(this.extraDiscount) || 0);
            const raw = cfg.pricesIncludeGst ? (subtotal - totalDisc) : (subtotal - totalDisc + tax);
            return { subtotal, discount: totalDisc, tax, grandTotal: Math.max(0, Math.round(raw)) };
        },
        lineTotal(item) {
            const gross = (item.quantity || 0) * (item.unit_price || 0);
            const net = gross - (gross * ((item.discount_percent || 0) / 100));
            return cfg.pricesIncludeGst ? net : net * (1 + (item.gst_rate / 100));
        },
        async fetchMedicines() {
            const q = this.query.trim();
            if (!q) { this.results = []; return; }
            const res = await fetch(`${cfg.searchUrl}?q=${encodeURIComponent(q)}&branch_id=${this.branchId || ''}`);
            const json = await res.json();
            this.results = json.data || [];
        },
        async handleBarcodeEnter() {
            await this.fetchMedicines();
            if (this.results.length === 1) {
                this.addToCart(this.results[0]);
            }
        },
        addToCart(med) {
            if (!med.batches || med.batches.length === 0) {
                this.errorMessage = `${med.name} has no non-expired sellable stock in this branch.`;
                return;
            }
            this.errorMessage = '';
            const firstBatch = med.batches[0]; // FEFO auto-selected
            const existing = this.cart.find(i => i.medicine_id === med.id && i.batch_id == firstBatch.id);
            if (existing) {
                existing.quantity += 1;
            } else {
                this.cart.push({
                    uid: Date.now() + Math.random(),
                    medicine_id: med.id,
                    name: med.name,
                    batch_id: firstBatch.id,
                    batches: med.batches,
                    quantity: 1,
                    unit_price: firstBatch.selling_price > 0 ? firstBatch.selling_price : med.selling_price,
                    gst_rate: firstBatch.gst_rate ?? med.gst_rate,
                    discount_percent: 0,
                    is_restricted: med.is_restricted,
                    prescription_category: med.prescription_category,
                });
            }
            this.query = '';
            this.results = [];
            this.$refs.searchInput.focus();
        },
        onBatchChange(item) {
            const b = item.batches.find(x => x.id == item.batch_id);
            if (b) {
                item.unit_price = b.selling_price;
                item.gst_rate = b.gst_rate;
            }
        },
        handleShortcut(e) {
            if (e.key === 'F2') { e.preventDefault(); this.$refs.searchInput.focus(); }
            if (e.key === 'F4') { e.preventDefault(); this.$refs.customerSelect.focus(); }
            if (e.key === 'F9') { e.preventDefault(); if (this.cart.length > 0) this.submitSale(); }
            if (e.key === 'Escape') { this.query = ''; this.results = []; }
        },
        async submitSale() {
            if (this.submitting || this.cart.length === 0) return;
            this.submitting = true;
            this.errorMessage = '';

            let payments = [];
            if (this.paymentMode === 'split') {
                ['cash', 'upi', 'card', 'credit'].forEach(m => {
                    if (Number(this.split[m]) > 0) payments.push({ method: m, amount: Number(this.split[m]) });
                });
            } else {
                payments.push({ method: this.paymentMode, amount: this.totals.grandTotal, reference_number: this.paymentRef });
            }

            try {
                const res = await fetch(cfg.checkoutUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrf,
                    },
                    body: JSON.stringify({
                        branch_id: this.branchId,
                        customer_id: this.customerId || null,
                        customer_name: this.customerName,
                        customer_mobile: this.customerMobile,
                        prescribing_doctor: this.prescribingDoctor,
                        prescription_reference: this.prescriptionRef,
                        idempotency_key: cfg.idempotencyKey,
                        extra_discount: Number(this.extraDiscount) || 0,
                        payments,
                        items: this.cart.map(i => ({
                            medicine_id: i.medicine_id,
                            batch_id: i.batch_id,
                            quantity: i.quantity,
                            unit_price: i.unit_price,
                            discount_percent: i.discount_percent,
                        })),
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.errorMessage = Object.values(data.errors || {})[0]?.[0] || data.message || 'Unable to generate invoice.';
                    this.submitting = false;
                    return;
                }
                window.location.href = data.redirect_url;
            } catch (err) {
                this.errorMessage = 'Network error while generating invoice.';
                this.submitting = false;
            }
        }
    };
}
</script>
@endpush
