<div class="relative" @click.outside="$wire.open && $wire.set('open', false)">
    <button type="button" wire:click="toggle"
        class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-teal-600"
        title="Notifications">
        <x-icon name="bell" class="w-5 h-5" />
        @if($unreadCount > 0)
            <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    @if($open)
        <div class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-xl z-50 overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 bg-slate-50/70">
                <h3 class="text-sm font-semibold text-slate-800">Notifications</h3>
                @if($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="text-xs font-medium text-teal-600 hover:text-teal-700">
                        Mark all read
                    </button>
                @endif
            </div>
            <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                @forelse($items as $item)
                    <button type="button" wire:click="markRead('{{ $item->id }}')"
                        class="w-full text-left px-4 py-3 transition hover:bg-slate-50 {{ is_null($item->read_at) ? 'bg-teal-50/30' : '' }}">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ is_null($item->read_at) ? 'bg-teal-500' : 'bg-slate-300' }}"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ $item->data['title'] ?? 'Alert' }}</p>
                                <p class="mt-0.5 text-xs text-slate-600 line-clamp-2">{{ $item->data['message'] ?? '' }}</p>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $item->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="px-4 py-8 text-center text-sm text-slate-400">
                        No notifications yet.
                    </div>
                @endforelse
            </div>
            <a href="{{ route('notifications.index') }}" class="block px-4 py-2.5 text-center text-xs font-semibold text-teal-600 hover:bg-slate-50 border-t border-slate-100">
                View all notifications
            </a>
        </div>
    @endif
</div>
