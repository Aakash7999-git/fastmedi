<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="FastMedi is a unified healthcare management platform for medical stores, clinics, hospitals, pathology laboratories, patient services, and double-entry financial accounting.">
    <meta property="og:title" content="{{ config('fastmedi.name', 'FastMedi') }} — Integrated Healthcare Management Platform">
    <meta property="og:description" content="Manage pharmacies, clinics, hospitals, diagnostic labs, patients, and accounting from one secure multi-tenant healthcare platform.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="{{ url()->current() }}">
    <title>{{ config('fastmedi.name', 'FastMedi') }} — Integrated Healthcare Management Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-800 antialiased">
    <!-- Header -->
    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-teal-600 to-sky-600 text-white shadow-sm">
                    <x-icon name="pill" class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-lg font-bold tracking-tight text-slate-900">{{ config('fastmedi.name', 'FastMedi') }}</span>
                    <span class="hidden sm:block text-[10px] font-semibold uppercase tracking-widest text-teal-600">Healthcare Cloud</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-600">
                <a href="#modules" class="hover:text-teal-700 transition">Solutions</a>
                <a href="#security" class="hover:text-teal-700 transition">Security &amp; Multi-Tenancy</a>
                <a href="#pricing" class="hover:text-teal-700 transition">Pricing</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary py-2">Open Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-teal-700 px-3 py-2">Sign In</a>
                    <a href="{{ route('register') }}" class="btn-primary py-2">Start Free Trial</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-gradient-to-b from-teal-50/60 via-sky-50/30 to-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
            <div class="grid lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full bg-teal-50 px-3.5 py-1.5 text-xs font-semibold text-teal-700 ring-1 ring-inset ring-teal-600/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                        Built for Indian Healthcare &bull; DPDP-Ready Architecture
                    </span>
                    <h1 class="mt-6 text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-[1.1]">
                        One Unified SaaS Platform for <span class="bg-gradient-to-r from-teal-600 to-sky-600 bg-clip-text text-transparent">Modern Healthcare</span> Businesses
                    </h1>
                    <p class="mt-5 text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                        Manage Medical Stores, Clinics, Hospitals, and Pathology Laboratories with enterprise multi-tenant data isolation, dynamic RBAC, multi-branch control, and configurable subscriptions.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Register Your Business</a>
                        <a href="{{ route('login') }}" class="btn-secondary px-6 py-3 text-base">Sign In to Console</a>
                    </div>
                    <div class="mt-8 grid grid-cols-3 gap-6 max-w-lg pt-6 border-t border-slate-200/80">
                        <div>
                            <p class="text-2xl font-bold text-slate-900">100%</p>
                            <p class="text-xs text-slate-500">Tenant Data Isolation</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900">4-in-1</p>
                            <p class="text-xs text-slate-500">Healthcare Verticals</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900">RBAC</p>
                            <p class="text-xs text-slate-500">Granular 8-Action ACL</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xl shadow-slate-200/60">
                        <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                            <img src="{{ asset('images/hero-healthcare.jpg') }}"
                                alt="Healthcare clinician using FastMedi digital platform"
                                class="h-full w-full object-cover object-center transition-transform duration-500 hover:scale-[1.02]">
                        </div>
                        <div class="p-5 bg-white">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-teal-600">Integrated Suite</p>
                                    <h3 class="text-sm font-bold text-slate-900">Pharmacy, Clinical, Lab &amp; Accounting</h3>
                                </div>
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-600/20">Production Ready</span>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-2 text-[11px] text-slate-600">
                                <div class="rounded-lg bg-slate-50 px-3 py-2 border border-slate-100 font-medium">FEFO Batch &amp; Expiry Safety</div>
                                <div class="rounded-lg bg-slate-50 px-3 py-2 border border-slate-100 font-medium">GST POS &amp; Thermal Print</div>
                                <div class="rounded-lg bg-slate-50 px-3 py-2 border border-slate-100 font-medium">Strict tenant_id Isolation</div>
                                <div class="rounded-lg bg-slate-50 px-3 py-2 border border-slate-100 font-medium">DPDP-Ready Audit Logs</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Healthcare Modules -->
    <section id="modules" class="py-16 sm:py-20 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <p class="text-xs font-bold uppercase tracking-widest text-teal-600">Tailored Verticals</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Built for Every Healthcare Organization</h2>
                <p class="mt-3 text-slate-600">Independent onboarding rules, document checklists, role hierarchies, and modular dashboards.</p>
            </div>

            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @php
                    $verticalImages = [
                        'medical_store' => 'images/medical-store.jpg',
                        'clinic' => 'images/clinic.jpg',
                        'hospital' => 'images/hospital.jpg',
                        'pathology_lab' => 'images/pathology.jpg',
                    ];
                @endphp
                @foreach(\App\Enums\BusinessType::cases() as $type)
                    <div class="card-interactive overflow-hidden flex flex-col">
                        <div class="aspect-[16/10] bg-slate-100 overflow-hidden">
                            <img src="{{ asset($verticalImages[$type->value] ?? 'images/hero-healthcare.jpg') }}"
                                alt="{{ $type->label() }}"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-500 hover:scale-105">
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset {{ $type->badgeClasses() }}">
                                    {{ $type->codePrefix() }} Module
                                </span>
                                <h3 class="mt-3 text-base font-bold text-slate-900">{{ $type->label() }}</h3>
                                <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">{{ $type->description() }}</p>
                            </div>
                            <a href="{{ route('register') }}" class="mt-5 inline-flex items-center gap-1 text-xs font-semibold text-teal-600 hover:text-teal-700">
                                Onboard {{ $type->shortLabel() }} &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Security -->
    <section id="security" class="py-16 bg-slate-50 border-y border-slate-200/70">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-3 gap-6">
                @foreach([
                    ['title' => 'Zero Cross-Tenant Leakage', 'desc' => 'Global Eloquent scopes, server-side session tenant resolution, and private UUID-partitioned document storage.'],
                    ['title' => 'Dynamic Roles & Policies', 'desc' => 'Supports view, create, edit, delete, approve, export, print, and manage_settings across every module.'],
                    ['title' => 'Full Compliance Audit Trail', 'desc' => 'Every approval, login attempt, role change, payment, and impersonation session is logged with sensitive field redaction.'],
                ] as $feature)
                    <div class="card-surface p-6">
                        <h3 class="text-base font-bold text-slate-900">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $feature['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Pricing (Dynamic from DB) -->
    <section id="pricing" class="py-16 sm:py-20 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <p class="text-xs font-bold uppercase tracking-widest text-teal-600">Configurable SaaS Plans</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Transparent Plans That Scale With You</h2>
                <p class="mt-3 text-slate-600">All prices and limits are dynamically configured from the central platform database.</p>
            </div>

            <div class="mt-12 grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-5">
                @foreach($plans as $plan)
                    <div class="card-surface p-6 flex flex-col justify-between {{ $plan->is_featured ? 'ring-2 ring-teal-500 shadow-lg' : '' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-base font-bold text-slate-900">{{ $plan->name }}</h3>
                                @if($plan->is_featured)
                                    <span class="rounded-full bg-teal-600 px-2 py-0.5 text-[10px] font-bold text-white uppercase">Popular</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500 min-h-[32px]">{{ $plan->description }}</p>
                            <div class="mt-4">
                                @if($plan->is_custom)
                                    <p class="text-2xl font-extrabold text-slate-900">Custom</p>
                                    <p class="text-xs text-slate-500">Tailored enterprise pricing</p>
                                @else
                                    <p class="text-2xl font-extrabold text-slate-900">
                                        ₹{{ number_format((float) $plan->monthly_price, 0) }}
                                        <span class="text-xs font-normal text-slate-500">/mo</span>
                                    </p>
                                    <p class="text-xs text-slate-500">₹{{ number_format((float) $plan->yearly_price, 0) }}/yr &bull; {{ $plan->trial_days }}-day trial</p>
                                @endif
                            </div>
                            <ul class="mt-5 space-y-2 text-xs text-slate-600 border-t border-slate-100 pt-4">
                                <li class="flex items-center gap-2"><x-icon name="check" class="w-4 h-4 text-teal-600 shrink-0" /> {{ $plan->userLimitLabel() }} Users</li>
                                <li class="flex items-center gap-2"><x-icon name="check" class="w-4 h-4 text-teal-600 shrink-0" /> {{ $plan->branchLimitLabel() }} Branches</li>
                                @foreach($plan->features->take(4) as $feat)
                                    <li class="flex items-center gap-2">
                                        <x-icon name="check" class="w-4 h-4 {{ $feat->is_enabled ? 'text-teal-600' : 'text-slate-300' }} shrink-0" />
                                        <span class="{{ $feat->is_enabled ? '' : 'line-through text-slate-400' }}">{{ $feat->feature_label }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <a href="{{ route('register', ['plan' => $plan->id]) }}"
                            class="mt-6 w-full {{ $plan->is_featured ? 'btn-primary' : 'btn-secondary' }} py-2 text-xs">
                            {{ $plan->is_custom ? 'Request Custom Setup' : 'Get Started' }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <footer class="border-t border-slate-200 bg-slate-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} {{ config('fastmedi.name', 'FastMedi') }} Integrated Healthcare Management Platform.</p>
            <div class="flex items-center gap-5">
                <a href="{{ route('login') }}" class="hover:text-teal-700">Sign In</a>
                <a href="{{ route('register') }}" class="hover:text-teal-700">Register Business</a>
            </div>
        </div>
    </footer>
</body>
</html>
