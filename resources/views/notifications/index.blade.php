@extends('layouts.app')
@section('title', 'Notifications')
@section('header', 'Notifications Center')

@section('content')
<div class="card-surface overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">All Notifications</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Mark All Read</button>
        </form>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($notifications as $n)
            <div class="px-5 py-4 flex items-start justify-between gap-4 {{ is_null($n->read_at) ? 'bg-teal-50/30' : '' }}">
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $n->data['title'] ?? 'Notification' }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $n->data['message'] ?? '' }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</p>
                </div>
                <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                    @csrf
                    <button type="submit" class="btn-secondary py-1 px-3 text-xs">{{ is_null($n->read_at) ? 'Open / Read' : 'Open' }}</button>
                </form>
            </div>
        @empty
            <p class="py-10 text-center text-sm text-slate-400">You are all caught up.</p>
        @endforelse
    </div>
    <div class="px-4 py-3 border-t border-slate-100">{{ $notifications->links() }}</div>
</div>
@endsection
