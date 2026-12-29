@extends('layouts.app')
@section('title', 'Barcodes')
@section('header', 'Barcode Generator & Label Printing')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('pharmacy.barcodes.store') }}" class="no-print card-surface p-5 grid sm:grid-cols-4 gap-3 items-end">
        @csrf
        <div class="sm:col-span-2">
            <label class="form-label">Select Medicine *</label>
            <select name="medicine_id" required class="form-input py-2 text-xs">
                @foreach($medicines as $m)
                    <option value="{{ $m->id }}" @selected($selectedMedicine?->id === $m->id)>{{ $m->name }} ({{ $m->barcode ?? 'auto' }})</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label">Copies *</label><input type="number" name="copies" min="1" max="60" value="{{ $copies }}" class="form-input py-2 text-xs"></div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary py-2 text-xs flex-1">Generate</button>
            <button type="button" onclick="window.print()" class="btn-secondary py-2 text-xs">Print</button>
        </div>
    </form>

    @if($selectedMedicine)
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            @for($i = 0; $i < $copies; $i++)
                <div class="border border-dashed border-slate-300 bg-white rounded-xl p-3 text-center">
                    <p class="text-[11px] font-bold text-slate-900 truncate">{{ $selectedMedicine->name }}</p>
                    <p class="text-[10px] text-slate-500">MRP: ₹{{ number_format((float) ($selectedBatch?->mrp ?? $selectedMedicine->mrp), 2) }}</p>
                    <div class="mt-1 flex justify-center">{!! $svg !!}</div>
                </div>
            @endfor
        </div>
    @endif
</div>
@endsection
