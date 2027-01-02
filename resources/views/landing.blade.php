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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-[#142B45] font-sans antialiased selection:bg-[#E8F6F4] selection:text-[#142B45]">
    <!-- Header -->
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#142B45] text-white">
                    <x-icon name="pill" class="w-4 h-4" />
                </div>
                <div class="leading-tight">
                    <span class="block text-[17px] font-bold tracking-tight text-[#142B45]">{{ config('fastmedi.name', 'FastMedi') }}</span>
                    <span class="hidden sm:block text-[10px] font-semibold uppercase tracking-[0.14em] text-[#079B91]">Healthcare Cloud</span>
                </div>
            </a>

            <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-7 text-[13px] font-medium text-slate-600">
                <a href="#solutions" class="hover:text-[#142B45] transition-colors">Solutions</a>
                <a href="#capabilities" class="hover:text-[#142B45] transition-colors">Capabilities</a>
                <a href="#security" class="hover:text-[#142B45] transition-colors">Security</a>
                <a href="#pricing" class="hover:text-[#142B45] transition-colors">Pricing</a>
            </nav>

            <div class="hidden md:flex items-center gap-3 shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center rounded-lg bg-[#079B91] px-4 py-2 text-[13px] font-semibold text-white transition-colors hover:bg-[#067F77] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#079B91] focus-visible:ring-offset-2">
                        Open Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-[13px] font-medium text-slate-700 hover:text-[#142B45] transition-colors">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-lg bg-[#079B91] px-4 py-2 text-[13px] font-semibold text-white transition-colors hover:bg-[#067F77] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#079B91] focus-visible:ring-offset-2">
                        Start Free Trial
                    </a>
                @endauth
            </div>

            <button type="button" id="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Toggle menu"
                class="md:hidden inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-50">
                <x-icon name="menu" class="w-5 h-5" />
            </button>
        </div>

        <!-- Mobile Navigation -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3">
            <div class="flex flex-col space-y-1 text-sm font-medium text-slate-700">
                <a href="#solutions" class="rounded-lg px-3 py-2 hover:bg-[#F6F8FA]">Solutions</a>
                <a href="#capabilities" class="rounded-lg px-3 py-2 hover:bg-[#F6F8FA]">Capabilities</a>
                <a href="#security" class="rounded-lg px-3 py-2 hover:bg-[#F6F8FA]">Security</a>
                <a href="#pricing" class="rounded-lg px-3 py-2 hover:bg-[#F6F8FA]">Pricing</a>
            </div>
            <div class="pt-3 border-t border-slate-100 flex flex-col gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center rounded-lg bg-[#079B91] px-4 py-2.5 text-sm font-semibold text-white">Open Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-[#142B45]">Sign In</a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-lg bg-[#079B91] px-4 py-2.5 text-sm font-semibold text-white">Start Free Trial</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section class="bg-[#F6F8FA] border-b border-slate-200">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24">
            <div class="grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-7">
                    <p class="inline-flex items-center gap-2 rounded-md border border-[#079B91]/25 bg-[#E8F6F4] px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#067F77]">
                        Enterprise Healthcare Platform
                    </p>
                    <h1 class="mt-5 text-3xl sm:text-4xl lg:text-[46px] font-bold tracking-[-0.025em] text-[#142B45] leading-[1.12]">
                        Integrated Operations for Hospitals, Clinics, Pharmacies &amp; Labs
                    </h1>
                    <p class="mt-5 text-base sm:text-[17px] text-slate-600 leading-relaxed max-w-2xl">
                        Standardize patient care, FEFO inventory, diagnostic reporting, GST billing, and double-entry accounting inside one multi-tenant software platform built for Indian healthcare organizations.
                    </p>

                    <div class="mt-8 flex flex-col sm:flex-row sm:items-center gap-3">
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-lg bg-[#142B45] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0F2136] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#142B45] focus-visible:ring-offset-2">
                            Start Free Trial
                        </a>
                        <a href="#pricing" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-[#142B45] transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#079B91] focus-visible:ring-offset-2">
                            Compare Plans &amp; Pricing
                        </a>
                    </div>

                    <dl class="mt-10 grid grid-cols-2 sm:grid-cols-4 gap-6 pt-7 border-t border-slate-200 max-w-2xl">
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Healthcare Verticals</dt>
                            <dd class="mt-1 text-xl font-bold text-[#142B45]">4-in-1</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Tenant Isolation</dt>
                            <dd class="mt-1 text-xl font-bold text-[#142B45]">Strict</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Access Control</dt>
                            <dd class="mt-1 text-xl font-bold text-[#142B45]">8-Action RBAC</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Accounting Engine</dt>
                            <dd class="mt-1 text-xl font-bold text-[#142B45]">Double-Entry</dd>
                        </div>
                    </dl>
                </div>

                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_8px_24px_rgba(20,43,69,0.06)]">
                        <div class="aspect-[16/10] overflow-hidden bg-slate-100 border-b border-slate-200">
                            <img src="{{ asset('images/hero-healthcare.jpg') }}"
                                alt="Healthcare professional using FastMedi management software"
                                class="h-full w-full object-cover object-center">
                        </div>
                        <div class="p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#079B91]">Unified Workspace</p>
                                    <h2 class="mt-0.5 text-sm font-semibold text-[#142B45]">Multi-Branch Clinical &amp; Retail Suite</h2>
                                </div>
                                <span class="shrink-0 rounded-md bg-[#E8F6F4] px-2.5 py-1 text-[11px] font-semibold text-[#067F77]">DPDP-Ready</span>
                            </div>
                            <ul class="mt-4 divide-y divide-slate-100 text-xs text-slate-600">
                                <li class="py-2 flex items-center justify-between">
                                    <span>FEFO Batch &amp; Expiry Enforcement</span>
                                    <x-icon name="check" class="w-4 h-4 text-[#079B91]" />
                                </li>
                                <li class="py-2 flex items-center justify-between">
                                    <span>GST POS, OPD/IPD &amp; Lab Billing</span>
                                    <x-icon name="check" class="w-4 h-4 text-[#079B91]" />
                                </li>
                                <li class="py-2 flex items-center justify-between">
                                    <span>Role-Based Approvals &amp; Audit Trail</span>
                                    <x-icon name="check" class="w-4 h-4 text-[#079B91]" />
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Solutions (Dynamic BusinessType Enum) -->
    <section id="solutions" class="py-16 sm:py-20 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#079B91]">Solutions by Vertical</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-[#142B45]">Purpose-Built Modules for Every Facility</h2>
                <p class="mt-3 text-sm sm:text-base text-slate-600">Dedicated onboarding checklists, role hierarchies, clinical workflows, and compliance controls for each healthcare business type.</p>
            </div>

            <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @php
                    $verticalImages = [
                        'medical_store' => 'images/medical-store.jpg',
                        'clinic' => 'images/clinic.jpg',
                        'hospital' => 'images/hospital.jpg',
                        'pathology_lab' => 'images/pathology.jpg',
                    ];
                @endphp
                @foreach(\App\Enums\BusinessType::cases() as $type)
                    <article class="group overflow-hidden rounded-xl border border-slate-200 bg-white flex flex-col transition-colors hover:border-[#079B91]/50">
                        <div class="aspect-[16/10] bg-slate-100 overflow-hidden border-b border-slate-100">
                            <img src="{{ asset($verticalImages[$type->value] ?? 'images/hero-healthcare.jpg') }}"
                                alt="{{ $type->label() }}"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#079B91]">{{ $type->codePrefix() }} Module</p>
                                <h3 class="mt-1.5 text-base font-semibold text-[#142B45]">{{ $type->label() }}</h3>
                                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ $type->description() }}</p>
                            </div>
                            <a href="{{ route('register') }}" class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-[#142B45] hover:text-[#079B91] transition-colors">
                                Onboard {{ $type->shortLabel() }}
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Core Capabilities -->
    <section id="capabilities" class="py-16 sm:py-20 bg-[#F6F8FA] border-y border-slate-200">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#079B91]">Platform Capabilities</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-[#142B45]">Connected Operational Workflows</h2>
                <p class="mt-3 text-sm sm:text-base text-slate-600">Every transaction flows cleanly from front-desk intake through clinical care, inventory deduction, billing, and general ledger posting.</p>
            </div>

            <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach([
                    ['icon' => 'pill', 'title' => 'Pharmacy & Inventory Control', 'desc' => 'Batch-level stock tracking, FEFO expiry blocking, purchase receiving, GST POS billing, returns, and supplier/customer ledgers.'],
                    ['icon' => 'heart', 'title' => 'Clinic OPD & Digital EMR', 'desc' => 'Doctor schedules, leave conflicts, token queues, vitals with auto-BMI, consultation history, and authorized digital prescriptions.'],
                    ['icon' => 'building', 'title' => 'Hospital IPD & Bed Matrix', 'desc' => 'Departments, wards, real-time bed availability, admissions, bed transfers, nursing notes, medication logs, and discharge summaries.'],
                    ['icon' => 'beaker', 'title' => 'Diagnostic Laboratory System', 'desc' => 'Configurable test catalogues, barcode sample lifecycles, technician result entry, critical alerts, and pathologist-approved reports.'],
                    ['icon' => 'receipt', 'title' => 'Double-Entry Accounting', 'desc' => 'Chart of accounts, balanced journal entries, immutable reversals, bank reconciliation, GST reporting, trial balance, and P&amp;L statements.'],
                    ['icon' => 'user', 'title' => 'Patient Health Portal', 'desc' => 'Self-registration, appointment booking, authorized prescriptions, released lab reports, online medicine orders, and family profiles.'],
                ] as $cap)
                    <div class="rounded-xl border border-slate-200 bg-white p-6">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#E8F6F4] text-[#079B91]">
                            <x-icon :name="$cap['icon']" class="w-5 h-5" />
                        </div>
                        <h3 class="mt-4 text-[15px] font-semibold text-[#142B45]">{{ $cap['title'] }}</h3>
                        <p class="mt-2 text-xs text-slate-600 leading-relaxed">{!! $cap['desc'] !!}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Security & Multi-Tenancy -->
    <section id="security" class="py-16 sm:py-20 bg-[#142B45] text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#5ED5CC]">Security &amp; Compliance</p>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-white">Built for Regulated Healthcare Data</h2>
                    <p class="mt-3 text-sm text-slate-300 leading-relaxed">
                        Architectural safeguards enforce tenant boundaries at the ORM, middleware, API, and storage layers by default.
                    </p>
                </div>

                <div class="lg:col-span-8 grid sm:grid-cols-3 gap-5">
                    @foreach([
                        ['icon' => 'lock', 'title' => 'Tenant Data Isolation', 'desc' => 'Global tenant scopes, server-side session resolution, and UUID-partitioned private document storage.'],
                        ['icon' => 'key', 'title' => 'RBAC, MFA & Lockout', 'desc' => 'Eight-action permission matrices, TOTP multi-factor authentication, recovery codes, and API lockout controls.'],
                        ['icon' => 'shield', 'title' => 'Immutable Audit Trail', 'desc' => 'Approvals, logins, role changes, payments, and journal reversals are logged with sensitive field redaction.'],
                    ] as $sec)
                        <div class="rounded-xl border border-white/15 bg-white/5 p-5">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#079B91]/20 text-[#5ED5CC]">
                                <x-icon :name="$sec['icon']" class="w-4 h-4" />
                            </div>
                            <h3 class="mt-4 text-sm font-semibold text-white">{{ $sec['title'] }}</h3>
                            <p class="mt-2 text-xs text-slate-300 leading-relaxed">{{ $sec['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing (Dynamic from DB) -->
    @php
        $initialSelectedPlan = $plans->firstWhere('is_featured', true) ?? $plans->first();
        $customPlan = $plans->firstWhere('is_custom', true);
    @endphp
    <section id="pricing" class="py-16 sm:py-20 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#079B91]">Configurable SaaS Plans</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-[#142B45]">Transparent Plans That Scale With You</h2>
                <p class="mt-3 text-sm sm:text-base text-slate-600">Select a plan to compare and proceed directly to workspace setup. All prices and limits are loaded dynamically from the database.</p>
            </div>

            @if(session('custom_enquiry_success'))
                <div role="status" class="mt-8 mx-auto max-w-3xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2.5">
                    <x-icon name="check" class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>{{ session('custom_enquiry_success') }}</span>
                </div>
            @endif

            <div id="pricing-cards" role="radiogroup" aria-label="Subscription plans" class="mt-12 grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 items-stretch">
                @foreach($plans as $plan)
                    @php
                        $isInitiallySelected = $initialSelectedPlan && $initialSelectedPlan->id === $plan->id;
                        $priceText = $plan->is_custom
                            ? 'Custom pricing'
                            : '₹'.number_format((float) $plan->monthly_price, 0).'/mo · '.$plan->trial_days.'-day trial';
                        $registerUrl = $plan->is_custom ? '' : route('register', ['plan' => $plan->id]);
                        $branchWord = is_numeric($plan->branchLimitLabel()) && (int) $plan->branchLimitLabel() === 1 ? 'Branch' : 'Branches';
                    @endphp
                    <div
                        class="pricing-card relative rounded-xl border p-5 flex flex-col justify-between cursor-pointer transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#079B91] focus-visible:ring-offset-2 {{ $isInitiallySelected ? 'border-[#079B91] bg-[#E8F6F4]/55 ring-1 ring-[#079B91] shadow-[0_6px_18px_rgba(7,155,145,0.10)]' : 'border-slate-200 bg-white hover:border-[#079B91]/50' }}"
                        role="radio"
                        tabindex="{{ $isInitiallySelected ? '0' : '-1' }}"
                        aria-checked="{{ $isInitiallySelected ? 'true' : 'false' }}"
                        data-plan-id="{{ $plan->id }}"
                        data-plan-name="{{ $plan->name }}"
                        data-plan-price="{{ $priceText }}"
                        data-plan-custom="{{ $plan->is_custom ? '1' : '0' }}"
                        data-plan-register-url="{{ $registerUrl }}"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2 min-h-[26px]">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <h3 class="text-[15px] font-bold text-[#142B45]">{{ $plan->name }}</h3>
                                    @if($plan->is_featured)
                                        <span class="rounded bg-[#142B45] px-1.5 py-0.5 text-[10px] font-semibold text-white uppercase tracking-wide">Popular</span>
                                    @endif
                                </div>
                                <span class="selected-badge shrink-0 {{ $isInitiallySelected ? 'inline-flex' : 'hidden' }} items-center gap-1 rounded bg-[#079B91] px-1.5 py-0.5 text-[10px] font-semibold text-white uppercase tracking-wide">
                                    <x-icon name="check" class="w-3 h-3" /> Selected
                                </span>
                            </div>

                            <p class="mt-2 text-xs text-slate-500 leading-relaxed min-h-[40px]">{{ $plan->description }}</p>

                            <div class="mt-4 pt-4 border-t border-slate-100">
                                @if($plan->is_custom)
                                    <p class="text-[28px] leading-tight font-bold tracking-tight text-[#142B45]">Custom</p>
                                    <p class="mt-1 text-xs text-slate-500">Tailored enterprise pricing</p>
                                @else
                                    <p class="text-[28px] leading-tight font-bold tracking-tight text-[#142B45]">
                                        ₹{{ number_format((float) $plan->monthly_price, 0) }}<span class="text-xs font-medium text-slate-500">/mo</span>
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">₹{{ number_format((float) $plan->yearly_price, 0) }}/yr &bull; {{ $plan->trial_days }}-day trial</p>
                                @endif
                            </div>

                            <ul class="mt-5 space-y-2.5 text-xs text-slate-700 border-t border-slate-100 pt-4">
                                <li class="flex items-start gap-2">
                                    <x-icon name="check" class="w-4 h-4 text-[#079B91] shrink-0 mt-0.5" />
                                    <span>{{ $plan->userLimitLabel() }} Users</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <x-icon name="check" class="w-4 h-4 text-[#079B91] shrink-0 mt-0.5" />
                                    <span>{{ $plan->branchLimitLabel() }} {{ $branchWord }}</span>
                                </li>
                                @foreach($plan->features->take(4) as $feat)
                                    <li class="flex items-start gap-2">
                                        @if($feat->is_enabled)
                                            <x-icon name="check" class="w-4 h-4 text-[#079B91] shrink-0 mt-0.5" />
                                            <span>{{ $feat->feature_label }}</span>
                                        @else
                                            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center text-slate-300 font-semibold leading-none mt-0.5" aria-hidden="true">&times;</span>
                                            <span class="text-slate-400">{{ $feat->feature_label }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        @if($plan->is_custom)
                            <button type="button"
                                class="plan-cta mt-6 w-full inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-xs font-semibold transition-colors {{ $isInitiallySelected ? 'bg-[#079B91] text-white hover:bg-[#067F77]' : 'border border-slate-300 bg-white text-[#142B45] hover:bg-slate-50' }}"
                                data-action="custom-enquiry">
                                Request Custom Setup
                            </button>
                        @else
                            <a href="{{ $registerUrl }}"
                                class="plan-cta mt-6 w-full inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-xs font-semibold transition-colors {{ $isInitiallySelected ? 'bg-[#079B91] text-white hover:bg-[#067F77]' : 'border border-slate-300 bg-white text-[#142B45] hover:bg-slate-50' }}">
                                Get Started
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Selected Plan Summary Bar -->
            @if($initialSelectedPlan)
                <div id="selected-plan-bar" class="mt-6 rounded-xl border border-[#079B91]/30 bg-[#E8F6F4]/60 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#079B91] text-white">
                            <x-icon name="check" class="w-4 h-4" />
                        </span>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#067F77]">Selected Plan</p>
                            <p class="text-sm font-semibold text-[#142B45]">
                                <span id="selected-plan-name">{{ $initialSelectedPlan->name }}</span>
                                <span class="font-normal text-slate-600" id="selected-plan-price">
                                    — {{ $initialSelectedPlan->is_custom ? 'Custom pricing' : '₹'.number_format((float) $initialSelectedPlan->monthly_price, 0).'/mo · '.$initialSelectedPlan->trial_days.'-day trial' }}
                                </span>
                            </p>
                        </div>
                    </div>
                    <a id="selected-plan-cta"
                       href="{{ $initialSelectedPlan->is_custom ? '#custom-plan-modal' : route('register', ['plan' => $initialSelectedPlan->id]) }}"
                       class="inline-flex items-center justify-center rounded-lg bg-[#142B45] px-5 py-2.5 text-xs sm:text-[13px] font-semibold text-white transition-colors hover:bg-[#0F2136] shrink-0">
                        {{ $initialSelectedPlan->is_custom ? 'Request Custom Setup' : 'Continue with '.$initialSelectedPlan->name }}
                    </a>
                </div>
            @endif
        </div>
    </section>

    <!-- Final Conversion CTA -->
    <section class="py-14 sm:py-16 bg-[#F6F8FA] border-t border-slate-200">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-slate-200 bg-white px-6 py-10 sm:px-10 sm:py-12 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-xl">
                    <h2 class="text-2xl font-bold tracking-tight text-[#142B45]">Ready to modernize your healthcare operations?</h2>
                    <p class="mt-2 text-sm text-slate-600">Provision an isolated workspace for your pharmacy, clinic, hospital, or diagnostic laboratory in minutes.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-lg bg-[#079B91] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#067F77]">
                        Create Business Workspace
                    </a>
                    <a href="{{ route('patient.register') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-[#142B45] transition-colors hover:bg-slate-50">
                        Patient Portal Registration
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#142B45] text-slate-300 border-t border-[#0F2136]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-white/10">
                <div>
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#079B91] text-white">
                            <x-icon name="pill" class="w-4 h-4" />
                        </div>
                        <span class="text-base font-bold text-white">{{ config('fastmedi.name', 'FastMedi') }}</span>
                    </div>
                    <p class="mt-3 text-xs text-slate-400 leading-relaxed max-w-xs">
                        Integrated multi-tenant healthcare management platform for Indian medical stores, clinics, hospitals, and diagnostic laboratories.
                    </p>
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-white">Solutions</h3>
                    <ul class="mt-3 space-y-2 text-xs text-slate-400">
                        <li><a href="#solutions" class="hover:text-white transition-colors">Medical Store / Pharmacy</a></li>
                        <li><a href="#solutions" class="hover:text-white transition-colors">Clinic &amp; Outpatient EMR</a></li>
                        <li><a href="#solutions" class="hover:text-white transition-colors">Hospital IPD &amp; Wards</a></li>
                        <li><a href="#solutions" class="hover:text-white transition-colors">Pathology Laboratory</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-white">Platform</h3>
                    <ul class="mt-3 space-y-2 text-xs text-slate-400">
                        <li><a href="#capabilities" class="hover:text-white transition-colors">Capabilities</a></li>
                        <li><a href="#security" class="hover:text-white transition-colors">Security &amp; Multi-Tenancy</a></li>
                        <li><a href="#pricing" class="hover:text-white transition-colors">Pricing &amp; Plans</a></li>
                        <li><a href="{{ route('sitemap') }}" class="hover:text-white transition-colors">Sitemap</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-white">Access</h3>
                    <ul class="mt-3 space-y-2 text-xs text-slate-400">
                        <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Sign In to Console</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-white transition-colors">Register Business</a></li>
                        <li><a href="{{ route('patient.register') }}" class="hover:text-white transition-colors">Patient Account</a></li>
                    </ul>
                </div>
            </div>
            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} {{ config('fastmedi.name', 'FastMedi') }} Integrated Healthcare Management Platform.</p>
                <p>DPDP-Ready Architecture &bull; Multi-Tenant SaaS</p>
            </div>
        </div>
    </footer>

    <!-- Custom Plan Enquiry Modal -->
    @if($customPlan)
        <div id="custom-plan-modal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="custom-modal-title"
             class="fixed inset-0 z-50 {{ $errors->hasAny(['organization_name', 'contact_name', 'email', 'phone', 'business_type', 'branches_estimate', 'message', 'plan_id']) ? 'flex' : 'hidden' }} items-center justify-center bg-[#142B45]/60 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white border border-slate-200 shadow-2xl overflow-hidden max-h-[92vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-[#F6F8FA]">
                    <div>
                        <h3 id="custom-modal-title" class="text-base font-bold text-[#142B45]">Request Custom Enterprise Setup</h3>
                        <p class="text-xs text-slate-500">Share your requirements and our team will prepare a tailored plan.</p>
                    </div>
                    <button type="button" id="close-custom-modal" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-[#142B45] text-lg leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('custom-plan.enquiry') }}" class="p-6 space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $customPlan->id }}">

                    @if($errors->hasAny(['organization_name', 'contact_name', 'email', 'phone', 'business_type', 'branches_estimate', 'message', 'plan_id']))
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-rose-800">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label" for="ce_org">Organization Name *</label>
                            <input id="ce_org" type="text" name="organization_name" value="{{ old('organization_name') }}" required class="form-input py-2 text-xs" placeholder="Hospital / Chain name">
                        </div>
                        <div>
                            <label class="form-label" for="ce_name">Contact Name *</label>
                            <input id="ce_name" type="text" name="contact_name" value="{{ old('contact_name') }}" required class="form-input py-2 text-xs" placeholder="Your full name">
                        </div>
                        <div>
                            <label class="form-label" for="ce_email">Work Email *</label>
                            <input id="ce_email" type="email" name="email" value="{{ old('email') }}" required class="form-input py-2 text-xs" placeholder="you@organization.in">
                        </div>
                        <div>
                            <label class="form-label" for="ce_phone">Phone *</label>
                            <input id="ce_phone" type="text" name="phone" value="{{ old('phone') }}" required class="form-input py-2 text-xs" placeholder="9876543210">
                        </div>
                        <div>
                            <label class="form-label" for="ce_type">Business Type *</label>
                            <select id="ce_type" name="business_type" required class="form-input py-2 text-xs">
                                @foreach(\App\Enums\BusinessType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(old('business_type') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="ce_branches">Branches (approx.)</label>
                            <input id="ce_branches" type="number" name="branches_estimate" value="{{ old('branches_estimate') }}" min="1" max="1000" class="form-input py-2 text-xs" placeholder="e.g. 10">
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="ce_msg">Requirements / Message</label>
                        <textarea id="ce_msg" name="message" rows="3" class="form-input py-2 text-xs" placeholder="Dedicated DB, SLA, custom integrations, user count...">{{ old('message') }}</textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" id="cancel-custom-modal" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#142B45] hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-[#079B91] px-5 py-2 text-xs font-semibold text-white hover:bg-[#067F77]">Submit Enquiry</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Mobile menu toggle
        const menuBtn = document.getElementById('mobile-menu-toggle');
        const menu = document.getElementById('mobile-menu');
        if (menuBtn && menu) {
            menuBtn.addEventListener('click', () => {
                const isOpen = !menu.classList.contains('hidden');
                menu.classList.toggle('hidden', isOpen);
                menuBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            });
            menu.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => {
                    menu.classList.add('hidden');
                    menuBtn.setAttribute('aria-expanded', 'false');
                });
            });
        }

        // Interactive pricing card selection
        const cards = [...document.querySelectorAll('.pricing-card')];
        if (!cards.length) return;

        const barName = document.getElementById('selected-plan-name');
        const barPrice = document.getElementById('selected-plan-price');
        const barCta = document.getElementById('selected-plan-cta');
        const modal = document.getElementById('custom-plan-modal');

        function openCustomModal() {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            const firstInput = modal.querySelector('input[name="organization_name"]');
            if (firstInput) firstInput.focus();
        }

        function closeCustomModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        const selectedCardClasses = ['border-[#079B91]', 'bg-[#E8F6F4]/55', 'ring-1', 'ring-[#079B91]', 'shadow-[0_6px_18px_rgba(7,155,145,0.10)]'];
        const idleCardClasses = ['border-slate-200', 'bg-white', 'hover:border-[#079B91]/50'];
        const selectedCtaClasses = ['bg-[#079B91]', 'text-white', 'hover:bg-[#067F77]'];
        const idleCtaClasses = ['border', 'border-slate-300', 'bg-white', 'text-[#142B45]', 'hover:bg-slate-50'];

        function selectCard(target) {
            cards.forEach((card) => {
                const isSelected = card === target;
                card.setAttribute('aria-checked', isSelected ? 'true' : 'false');
                card.setAttribute('tabindex', isSelected ? '0' : '-1');

                selectedCardClasses.forEach((c) => card.classList.toggle(c, isSelected));
                idleCardClasses.forEach((c) => card.classList.toggle(c, !isSelected));

                const badge = card.querySelector('.selected-badge');
                if (badge) {
                    badge.classList.toggle('inline-flex', isSelected);
                    badge.classList.toggle('hidden', !isSelected);
                }

                const cta = card.querySelector('.plan-cta');
                if (cta) {
                    selectedCtaClasses.forEach((c) => cta.classList.toggle(c, isSelected));
                    idleCtaClasses.forEach((c) => cta.classList.toggle(c, !isSelected));
                }
            });

            const planName = target.dataset.planName || '';
            const planPrice = target.dataset.planPrice || '';
            const isCustom = target.dataset.planCustom === '1';
            const registerUrl = target.dataset.planRegisterUrl || '';

            if (barName) barName.textContent = planName;
            if (barPrice) barPrice.textContent = ' — ' + planPrice;
            if (barCta) {
                barCta.textContent = isCustom ? 'Request Custom Setup' : 'Continue with ' + planName;
                barCta.setAttribute('href', isCustom ? '#custom-plan-modal' : registerUrl);
                barCta.dataset.custom = isCustom ? '1' : '0';
            }
        }

        cards.forEach((card, idx) => {
            card.addEventListener('click', (e) => {
                selectCard(card);
                const btn = e.target.closest('[data-action="custom-enquiry"]');
                if (btn) {
                    e.preventDefault();
                    openCustomModal();
                }
            });

            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    if (e.target.closest('a, button')) return;
                    e.preventDefault();
                    selectCard(card);
                } else if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    const next = cards[(idx + 1) % cards.length];
                    selectCard(next);
                    next.focus();
                } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prev = cards[(idx - 1 + cards.length) % cards.length];
                    selectCard(prev);
                    prev.focus();
                }
            });
        });

        if (barCta) {
            barCta.addEventListener('click', (e) => {
                if (barCta.dataset.custom === '1' || barCta.getAttribute('href') === '#custom-plan-modal') {
                    e.preventDefault();
                    openCustomModal();
                }
            });
        }

        if (modal) {
            document.getElementById('close-custom-modal')?.addEventListener('click', closeCustomModal);
            document.getElementById('cancel-custom-modal')?.addEventListener('click', closeCustomModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeCustomModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeCustomModal();
            });
        }
    });
    </script>
</body>
</html>
