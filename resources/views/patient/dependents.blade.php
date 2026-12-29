@extends('layouts.app')
@section('title', 'Family Profiles')
@section('header', 'Authorized Family & Dependent Profiles')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('patient.dependents.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Add Authorized Dependent</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div><label class="form-label">Full Name *</label><input type="text" name="full_name" required class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Relationship *</label><select name="relationship" class="form-input py-2 text-xs"><option>Child</option><option>Parent</option><option>Spouse</option><option>Sibling</option><option>Guardian Ward</option></select></div>
            <div><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-input py-2 text-xs"></div>
            <div><label class="form-label">Blood Group</label><input type="text" name="blood_group" class="form-input py-2 text-xs"></div>
            <button type="submit" class="btn-primary py-2 text-xs">Add Dependent</button>
        </div>
        <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="authorization_confirmed" value="1" required> I confirm I am the authorized guardian or legal representative for this dependent.</label>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($dependents as $dep)
            <div class="card-surface p-5 flex items-start justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $dep->full_name }}</h3>
                    <p class="text-xs text-slate-500">{{ $dep->relationship }} {{ $dep->blood_group ? '• '.$dep->blood_group : '' }}</p>
                    <p class="text-[10px] text-emerald-700 mt-1">Authorized {{ $dep->authorized_at?->format('d M Y') }}</p>
                </div>
                <form method="POST" action="{{ route('patient.dependents.destroy', $dep) }}">@csrf @method('DELETE')<button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button></form>
            </div>
        @empty
            <div class="card-surface p-8 text-center text-slate-400 sm:col-span-3">No family profiles added yet.</div>
        @endforelse
    </div>
</div>
@endsection
