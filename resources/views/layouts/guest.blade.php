<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('fastmedi.name', 'FastMedi')) — Healthcare SaaS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-teal-50/40 text-slate-800">
    <div class="min-h-screen flex flex-col">
        <header class="px-4 sm:px-8 py-4 flex items-center justify-between max-w-7xl w-full mx-auto">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-teal-600 to-sky-600 text-white shadow-sm">
                    <x-icon name="pill" class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-lg font-bold tracking-tight text-slate-900">{{ config('fastmedi.name', 'FastMedi') }}</span>
                    <span class="hidden sm:block text-[10px] font-semibold uppercase tracking-widest text-teal-600">Healthcare SaaS</span>
                </div>
            </a>
            <div class="flex items-center gap-3 text-sm">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-secondary">Go to Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="font-medium text-slate-600 hover:text-teal-700">Sign In</a>
                    <a href="{{ route('register') }}" class="btn-primary py-2">Register Business</a>
                @endauth
            </div>
        </header>

        <main class="flex-1 flex items-center justify-center px-4 py-8">
            @yield('content')
        </main>

        <footer class="py-5 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} {{ config('fastmedi.name', 'FastMedi') }}. Multi-Tenant Healthcare SaaS Platform &bull; DPDP-Ready Foundation.
        </footer>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
