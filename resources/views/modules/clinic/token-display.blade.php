<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="20">
    <title>OPD Token Display</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-white min-h-screen p-8">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <h1 class="text-3xl font-extrabold tracking-tight">OPD Token Queue Display</h1>
            <p class="text-sm text-teal-400 font-mono">{{ now()->format('d M Y • h:i A') }}</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($queues as $q)
                <div class="rounded-2xl p-6 {{ $q->status === 'in_consultation' ? 'bg-teal-600' : 'bg-slate-900 border border-slate-800' }}">
                    <p class="text-xs uppercase font-bold tracking-widest opacity-80">{{ str_replace('_', ' ', $q->status) }}</p>
                    <p class="mt-2 text-5xl font-black font-mono">#{{ $q->token_number }}</p>
                    <p class="mt-3 text-lg font-bold">{{ $q->patient?->full_name }}</p>
                    <p class="text-sm opacity-80">Dr. {{ $q->doctor?->name }}</p>
                </div>
            @empty
                <p class="text-slate-500 text-lg col-span-3 text-center py-20">No active tokens in queue.</p>
            @endforelse
        </div>
    </div>
</body>
</html>
