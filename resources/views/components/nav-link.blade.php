@props(['href', 'active' => false, 'icon' => 'dashboard'])
<a href="{{ $href }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $active ? 'bg-gradient-to-r from-teal-50 to-sky-50 text-teal-700 ring-1 ring-teal-200/70' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
    <x-icon :name="$icon" class="w-4.5 h-4.5 shrink-0 {{ $active ? 'text-teal-600' : 'text-slate-400' }}" />
    <span class="truncate">{{ $slot }}</span>
</a>
