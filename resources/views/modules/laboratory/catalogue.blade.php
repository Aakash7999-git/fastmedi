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
            <div class="card-surface p-5 space-y-2.5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-mono text-[11px] font-bold text-cyan-700">{{ $test->code }} &bull; {{ $test->category }}</p>
                        <h3 class="text-sm font-bold text-slate-900">{{ $test->name }}</h3>
                        <p class="text-[11px] text-slate-500">{{ $test->sample_type }} &bull; {{ $test->container_type }} &bull; TAT {{ $test->turnaround_hours }}h</p>
                    </div>
                    <span class="text-sm font-extrabold text-teal-700">₹{{ number_format((float) $test->price, 0) }}</span>
                </div>
                <div class="space-y-1 text-[11px] border-t border-slate-100 pt-2">
                    @foreach($test->parameters as $p)
                        <div class="flex justify-between text-slate-600">
                            <span>{{ $p->name }} {{ $p->unit ? '('.$p->unit.')' : '' }}</span>
                            <span class="font-mono">Ref: {{ $p->rangeForSex(null)['label'] }}</span>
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
