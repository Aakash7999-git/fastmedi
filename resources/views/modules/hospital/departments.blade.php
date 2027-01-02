@extends('layouts.app')
@section('title', 'Departments')
@section('header', 'Hospital Departments')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('hospital.departments.store') }}" class="card-surface p-5 grid sm:grid-cols-4 gap-3 items-end">
        @csrf
        <div><label class="form-label">Department Name *</label><input type="text" name="name" required placeholder="e.g. Cardiology" class="form-input py-2 text-xs"></div>
        <div><label class="form-label">Code *</label><input type="text" name="code" required placeholder="CARD" class="form-input py-2 text-xs uppercase"></div>
        <div><label class="form-label">Head of Dept.</label><input type="text" name="head_name" class="form-input py-2 text-xs"></div>
        <button type="submit" class="btn-primary py-2 text-xs">Add Department</button>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($departments as $dept)
            <div class="card-surface p-5 space-y-3" x-data="{ editing: false }">
                <div>
                    <span class="font-mono text-[11px] font-bold text-indigo-600">{{ $dept->code }}</span>
                    <h3 class="mt-1 text-base font-bold text-slate-900">{{ $dept->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Head: {{ $dept->head_name ?? 'Unassigned' }}</p>
                    <p class="text-xs text-slate-600 mt-2">{{ $dept->doctors->count() }} doctor(s) &bull; {{ $dept->wards->count() }} ward(s)</p>
                </div>
                <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="editing = !editing" class="btn-secondary py-1 px-2.5 text-[11px]"><span x-text="editing ? 'Close' : 'Edit'"></span></button>
                    <form method="POST" action="{{ route('hospital.departments.destroy', $dept) }}" onsubmit="return confirm('Delete this department?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100">Delete</button>
                    </form>
                </div>
                <form x-show="editing" x-cloak method="POST" action="{{ route('hospital.departments.update', $dept) }}" class="space-y-2 rounded-xl bg-slate-50 p-3 border border-slate-200/80 text-xs">
                    @csrf @method('PUT')
                    <input type="text" name="name" value="{{ $dept->name }}" required class="form-input py-1.5 text-xs">
                    <input type="text" name="code" value="{{ $dept->code }}" required class="form-input py-1.5 text-xs uppercase">
                    <input type="text" name="head_name" value="{{ $dept->head_name }}" placeholder="Head of Dept." class="form-input py-1.5 text-xs">
                    <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Save</button>
                </form>
            </div>
        @empty
            <div class="card-surface p-8 text-center text-slate-400 sm:col-span-3">No departments configured yet.</div>
        @endforelse
    </div>
</div>
@endsection
