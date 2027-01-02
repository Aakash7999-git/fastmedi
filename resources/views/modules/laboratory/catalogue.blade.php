@extends('layouts.app')
@section('title', 'Test Catalogue')
@section('header', 'Diagnostic Test Catalogue & Packages')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('laboratory.catalogue.tests.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Add Diagnostic Test</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="text" name="code" required placeholder="Code (e.g. CBC) *" class="form-input py-2 text-xs uppercase">
            <input type="text" name="name" required placeholder="Test Name *" class="form-input py-2 text-xs">
            <input type="text" name="category" required placeholder="Category (Hematology) *" class="form-input py-2 text-xs">
            <input type="number" step="0.01" name="price" required placeholder="Price (₹) *" class="form-input py-2 text-xs">
            <input type="text" name="sample_type" value="Blood (EDTA)" required class="form-input py-2 text-xs">
            <input type="text" name="container_type" value="Purple Top Tube" required class="form-input py-2 text-xs">
            <input type="number" name="turnaround_hours" value="12" required placeholder="TAT hrs" class="form-input py-2 text-xs">
            <input type="text" name="param_name" placeholder="First parameter (optional)" class="form-input py-2 text-xs">
            <input type="text" name="param_unit" placeholder="Unit (g/dL)" class="form-input py-2 text-xs">
            <input type="number" step="0.0001" name="ref_min" placeholder="Ref Min" class="form-input py-2 text-xs">
            <input type="number" step="0.0001" name="ref_max" placeholder="Ref Max" class="form-input py-2 text-xs">
            <button type="submit" class="btn-primary py-2 text-xs">Add Test</button>
        </div>
    </form>

    <div class="grid md:grid-cols-2 gap-4">
        @foreach($tests as $test)
            <div class="card-surface p-5 space-y-2.5" x-data="{ editing: false }">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-mono text-[11px] font-bold text-cyan-700">{{ $test->code }} &bull; {{ $test->category }}</p>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $test->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $test->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900">{{ $test->name }}</h3>
                        <p class="text-[11px] text-slate-500">{{ $test->sample_type }} &bull; {{ $test->container_type }} &bull; TAT {{ $test->turnaround_hours }}h</p>
                    </div>
                    <div class="text-right shrink-0 space-y-1">
                        <p class="text-sm font-extrabold text-teal-700">₹{{ number_format((float) $test->price, 0) }}</p>
                        <button type="button" @click="editing = !editing" class="text-[11px] font-semibold text-teal-600 hover:underline"><span x-text="editing ? 'Close' : 'Edit'"></span></button>
                    </div>
                </div>
                <form x-show="editing" x-cloak method="POST" action="{{ route('laboratory.catalogue.tests.update', $test) }}" class="rounded-xl bg-slate-50 p-3 border border-slate-200/80 space-y-2 text-[11px]">
                    @csrf @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-2">
                        <input type="text" name="name" value="{{ $test->name }}" required class="form-input py-1.5 text-xs">
                        <input type="text" name="category" value="{{ $test->category }}" required class="form-input py-1.5 text-xs">
                        <input type="text" name="sample_type" value="{{ $test->sample_type }}" required class="form-input py-1.5 text-xs">
                        <input type="text" name="container_type" value="{{ $test->container_type }}" required class="form-input py-1.5 text-xs">
                        <input type="number" name="turnaround_hours" value="{{ $test->turnaround_hours }}" required class="form-input py-1.5 text-xs">
                        <input type="number" step="0.01" name="price" value="{{ $test->price }}" required class="form-input py-1.5 text-xs">
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" @checked($test->is_active)> Active</label>
                        <button type="submit" class="btn-primary py-1 px-3 text-xs">Save</button>
                    </div>
                </form>
                <div class="space-y-1 text-[11px] border-t border-slate-100 pt-2">
                    @foreach($test->parameters as $p)
                        <div class="flex items-center justify-between gap-2 text-slate-600">
                            <span>{{ $p->name }} {{ $p->unit ? '('.$p->unit.')' : '' }}</span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono">Ref: {{ $p->rangeForSex(null)['label'] }}</span>
                                <form method="POST" action="{{ route('laboratory.catalogue.parameters.destroy', [$test, $p]) }}" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold" title="Remove parameter">&times;</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('laboratory.catalogue.parameters.store', $test) }}" class="pt-2 border-t border-slate-100 grid grid-cols-5 gap-1.5 text-[11px]">
                    @csrf
                    <input type="hidden" name="result_type" value="numeric">
                    <input type="text" name="name" required placeholder="Param" class="rounded border border-slate-200 px-2 py-1 col-span-2">
                    <input type="text" name="unit" placeholder="Unit" class="rounded border border-slate-200 px-2 py-1">
                    <input type="number" step="0.01" name="ref_min" placeholder="Min" class="rounded border border-slate-200 px-2 py-1">
                    <button type="submit" class="btn-secondary py-1 px-2 text-[10px]">+ Add</button>
                </form>
            </div>
        @endforeach
    </div>

    <!-- Packages -->
    <form method="POST" action="{{ route('laboratory.catalogue.packages.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Create Diagnostic Test Package</h3>
        <div class="grid sm:grid-cols-3 gap-3">
            <input type="text" name="code" required placeholder="Package Code (e.g. FULLBODY)" class="form-input py-2 text-xs uppercase">
            <input type="text" name="name" required placeholder="Package Name" class="form-input py-2 text-xs">
            <input type="number" step="0.01" name="price" required placeholder="Package Price (₹)" class="form-input py-2 text-xs">
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            @foreach($tests as $t)
                <label class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1 cursor-pointer">
                    <input type="checkbox" name="test_ids[]" value="{{ $t->id }}"> {{ $t->name }}
                </label>
            @endforeach
        </div>
        <button type="submit" class="btn-primary py-2 text-xs">Create Package</button>
    </form>
</div>
@endsection
