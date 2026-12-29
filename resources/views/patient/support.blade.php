@extends('layouts.app')
@section('title', 'Support')
@section('header', 'Patient Support Tickets')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('patient.support.store') }}" class="card-surface p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-bold text-slate-900">Submit a Support Request</h3>
        <div class="grid sm:grid-cols-3 gap-3">
            <select name="category" class="form-input py-2 text-xs"><option>Appointment issue</option><option>Payment issue</option><option>Medicine order</option><option>Laboratory report</option><option>Account issue</option><option>General enquiry</option></select>
            <input type="text" name="subject" required placeholder="Subject *" class="form-input py-2 text-xs sm:col-span-2">
        </div>
        <textarea name="message" rows="3" required placeholder="Describe how we can help..." class="form-input text-xs"></textarea>
        <button type="submit" class="btn-primary py-2 text-xs">Submit Ticket</button>
    </form>

    <div class="space-y-4">
        @forelse($tickets as $t)
            <div class="card-surface p-5 space-y-3">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="font-mono text-xs font-bold text-teal-700">{{ $t->ticket_number }} &bull; {{ $t->category }}</p>
                        <h3 class="text-sm font-bold text-slate-900">{{ $t->subject }}</h3>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-slate-700">{{ $t->status }}</span>
                </div>
                <div class="space-y-2 text-xs">
                    @foreach($t->messages as $msg)
                        <div class="rounded-lg bg-slate-50 p-3 border border-slate-100"><strong>{{ $msg->sender?->name }}:</strong> {{ $msg->message }}</div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('patient.support.reply', $t) }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="message" required placeholder="Add a reply..." class="form-input py-1.5 text-xs">
                    <button type="submit" class="btn-secondary py-1.5 px-3 text-xs shrink-0">Reply</button>
                </form>
            </div>
        @empty
            <div class="card-surface p-8 text-center text-slate-400">No support tickets submitted yet.</div>
        @endforelse
    </div>
</div>
@endsection
