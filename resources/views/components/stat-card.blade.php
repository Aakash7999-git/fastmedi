@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'dashboard',
    'tone' => 'teal',
])
@php
$tones = [
    'teal' => 'bg-teal-50 text-teal-600 ring-teal-500/15',
    'sky' => 'bg-sky-50 text-sky-600 ring-sky-500/15',
    'indigo' => 'bg-indigo-50 text-indigo-600 ring-indigo-500/15',
    'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-500/15',
    'amber' => 'bg-amber-50 text-amber-600 ring-amber-500/15',
    'rose' => 'bg-rose-50 text-rose-600 ring-rose-500/15',
    'cyan' => 'bg-cyan-50 text-cyan-600 ring-cyan-500/15',
];
@endphp
<div class="card-surface p-5 flex items-start justify-between gap-4 transition hover:shadow-sm">
    <div class="min-w-0">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 truncate">{{ $label }}</p>
        <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
        @if($hint)
            <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
        @endif
    </div>
    <div class="shrink-0 flex h-11 w-11 items-center justify-center rounded-xl ring-1 {{ $tones[$tone] ?? $tones['teal'] }}">
        <x-icon :name="$icon" class="w-5 h-5" />
    </div>
</div>
