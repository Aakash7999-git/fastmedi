@extends('layouts.app')
@section('title', 'Medicines')
@section('header', 'Medicine Catalogue Management')

@section('content')
<div class="space-y-6" x-data="{ showAdd: false, showImport: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, generic, barcode..." class="form-input py-2 text-xs max-w-xs">
            <select name="category_id" class="form-input py-2 text-xs w-40">
                <option value="">All categories</option>
                @foreach($categories as $c) <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option> @endforeach
            </select>
            <select name="rx" class="form-input py-2 text-xs w-32">
                <option value="">All Rx</option>
                @foreach(['OTC', 'Rx', 'H', 'H1', 'X'] as $r) <option value="{{ $r }}" @selected(request('rx') === $r)>{{ $r }}</option> @endforeach
            </select>
            <button type="submit" class="btn-secondary py-2 text-xs">Filter</button>
        </form>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="showImport = !showImport" class="btn-secondary py-2 text-xs">Bulk Import</button>
            <a href="{{ route('pharmacy.medicines.export') }}" class="btn-secondary py-2 text-xs">Export Excel/CSV</a>
            <button type="button" @click="showAdd = !showAdd" class="btn-primary py-2 text-xs">+ Add Medicine</button>
        </div>
    </div>

    <!-- Bulk Import Form -->
    <form x-show="showImport" x-cloak method="POST" action="{{ route('pharmacy.medicines.import') }}" enctype="multipart/form-data" class="card-surface p-5 flex flex-wrap items-end gap-3">
        @csrf
        <div class="flex-1 min-w-[220px]">
            <label class="form-label">CSV File (Name, Generic, Brand, Form, Strength, Unit, HSN, GST%, MRP, Purchase, Selling, Rx)</label>
            <input type="file" name="csv_file" required accept=".csv,.txt" class="form-input py-1.5 text-xs">
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Import Medicines</button>
    </form>

    <!-- Add Medicine Form -->
    <form x-show="showAdd" x-cloak method="POST" action="{{ route('pharmacy.medicines.store') }}" enctype="multipart/form-data" class="card-surface p-6 space-y-4">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Add New Medicine</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><label class="form-label">Medicine Name *</label><input type="text" name="name" value="{{ old('name') }}" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Generic Name</label><input type="text" name="generic_name" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Brand Name</label><input type="text" name="brand_name" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Strength (e.g. 500mg)</label><input type="text" name="strength" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Dosage Form</label><input type="text" name="dosage_form" value="Tablet" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Unit Type *</label><input type="text" name="unit_type" value="Strip" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Pack Size</label><input type="text" name="pack_size" placeholder="10x10" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">HSN Code</label><input type="text" name="hsn_code" placeholder="3004" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Category</label><select name="category_id" class="form-input py-2 text-xs"><option value="">Select</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Manufacturer</label><select name="manufacturer_id" class="form-input py-2 text-xs"><option value="">Select</option>@foreach($manufacturers as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
            <div><label class="form-label">GST Rate % *</label><input type="number" step="0.01" name="gst_rate" value="12" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Rx Category *</label><select name="prescription_category" class="form-input py-2 text-xs"><option value="OTC">OTC</option><option value="Rx">Rx</option><option value="H">Schedule H</option><option value="H1">Schedule H1</option><option value="X">Schedule X</option></select></div>
            <div><label class="form-label">MRP (₹) *</label><input type="number" step="0.01" name="mrp" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Purchase Price (₹) *</label><input type="number" step="0.01" name="purchase_price" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Selling Price (₹) *</label><input type="number" step="0.01" name="selling_price" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Barcode (auto if blank)</label><input type="text" name="barcode" class="form-input py-2 text-xs font-mono"></div>
            <div><label class="form-label">Low Stock Alert</label><input type="number" name="low_stock_threshold" value="10" class="form-input py-2 text-xs"></div>
            <div class="sm:col-span-2"><label class="form-label">Composition / Storage</label><input type="text" name="composition" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Image</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-input py-1.5 text-xs"></div>
        </div>
        <button type="submit" class="btn-primary text-xs">Save Medicine</button>
    </form>

    <!-- Medicines Table -->
    <div class="card-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="table-th">Medicine</th>
                        <th class="table-th">Category / Mfg</th>
                        <th class="table-th">GST / HSN</th>
                        <th class="table-th">MRP / Selling</th>
                        <th class="table-th">Sellable Stock</th>
                        <th class="table-th">Rx</th>
                        <th class="table-th text-right">View</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($medicines as $m)
                        @php $stock = (int) ($m->sellable_stock ?? 0); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="table-td">
                                <a href="{{ route('pharmacy.medicines.show', $m) }}" class="font-semibold text-xs text-slate-900 hover:text-teal-700">{{ $m->name }} {{ $m->strength }}</a>
                                <div class="text-[11px] text-slate-400">{{ $m->generic_name }} &bull; <span class="font-mono">{{ $m->barcode }}</span></div>
                            </td>
                            <td class="table-td text-xs">{{ $m->category?->name ?? '—' }}<div class="text-[10px] text-slate-400">{{ $m->manufacturer?->name }}</div></td>
                            <td class="table-td text-xs">{{ $m->gst_rate }}% <div class="text-[10px] font-mono text-slate-400">{{ $m->hsn_code }}</div></td>
                            <td class="table-td text-xs">₹{{ number_format((float) $m->mrp, 2) }} / <strong class="text-teal-700">₹{{ number_format((float) $m->selling_price, 2) }}</strong></td>
                            <td class="table-td">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $stock <= 0 ? 'bg-rose-50 text-rose-700' : ($stock <= $m->low_stock_threshold ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }}">
                                    {{ $stock }} {{ $m->unit_type }}
                                </span>
                            </td>
                            <td class="table-td text-xs font-semibold {{ $m->is_restricted ? 'text-rose-700' : 'text-slate-600' }}">{{ $m->prescription_category }}</td>
                            <td class="table-td text-right"><a href="{{ route('pharmacy.medicines.show', $m) }}" class="btn-secondary py-1 px-2.5 text-xs">Details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-td py-10 text-center text-slate-400">No medicines found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $medicines->links() }}</div>
    </div>

    <!-- Quick Add Category / Manufacturer -->
    <div class="grid md:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('pharmacy.medicines.categories.store') }}" class="card-surface p-4 flex gap-2 items-end">
            @csrf
            <div class="flex-1"><label class="form-label">Add Category</label><input type="text" name="name" required placeholder="e.g. Antibiotics" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-secondary py-2 text-xs">Add</button>
        </form>
        <form method="POST" action="{{ route('pharmacy.medicines.manufacturers.store') }}" class="card-surface p-4 flex gap-2 items-end">
            @csrf
            <div class="flex-1"><label class="form-label">Add Manufacturer</label><input type="text" name="name" required placeholder="e.g. Sun Pharma" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-secondary py-2 text-xs">Add</button>
        </form>
    </div>
</div>
@endsection
