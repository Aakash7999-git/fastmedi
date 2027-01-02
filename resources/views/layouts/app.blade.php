@php
    $user = auth()->user();
    $tenantContext = app(\App\Services\Tenant\TenantContext::class);
    $activeTenant = $tenantContext->get();
    $isImpersonating = $tenantContext->isImpersonating();
    $inSuperAdmin = request()->routeIs('super-admin.*') && $user->is_super_admin && ! $isImpersonating;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $activeTenant ? $activeTenant->name : config('fastmedi.name', 'FastMedi') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-800" x-data="{ sidebarOpen: false }">
    <div class="h-dvh flex overflow-hidden print:h-auto print:overflow-visible">
        <!-- Mobile backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="no-print fixed inset-y-0 left-0 z-50 w-72 h-dvh bg-white border-r border-slate-200/90 flex flex-col shrink-0 transition-transform duration-200 lg:translate-x-0 lg:static">
            <!-- Brand Header -->
            <div class="h-16 px-5 border-b border-slate-100 flex items-center gap-3 shrink-0">
                @if($activeTenant && $activeTenant->logo_url && ! $inSuperAdmin)
                    <img src="{{ $activeTenant->logo_url }}" alt="{{ $activeTenant->name }}" class="h-9 w-9 rounded-xl object-cover border border-slate-200">
                @else
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-teal-600 to-sky-600 text-white shadow-xs">
                        <x-icon name="pill" class="w-5 h-5" />
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900 truncate">
                        {{ $inSuperAdmin ? config('fastmedi.name', 'FastMedi').' Admin' : ($activeTenant?->name ?? config('fastmedi.name', 'FastMedi')) }}
                    </p>
                    <p class="text-[11px] font-medium text-teal-600 truncate">
                        @if($inSuperAdmin)
                            Central SaaS Console
                        @elseif($activeTenant)
                            {{ $activeTenant->code }} &bull; {{ $activeTenant->business_type->shortLabel() }}
                        @else
                            Portal
                        @endif
                    </p>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 min-h-0 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                @if($inSuperAdmin)
                    <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Platform Overview</p>
                    <x-nav-link href="{{ route('super-admin.dashboard') }}" :active="request()->routeIs('super-admin.dashboard')" icon="dashboard">Dashboard</x-nav-link>
                    <x-nav-link href="{{ route('super-admin.businesses.index') }}" :active="request()->routeIs('super-admin.businesses.*')" icon="building">Businesses</x-nav-link>
                    <x-nav-link href="{{ route('super-admin.users.index') }}" :active="request()->routeIs('super-admin.users.*')" icon="users">Users Directory</x-nav-link>

                    <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">SaaS Billing</p>
                    <x-nav-link href="{{ route('super-admin.subscriptions.index') }}" :active="request()->routeIs('super-admin.subscriptions.*')" icon="layers">Subscriptions</x-nav-link>
                    <x-nav-link href="{{ route('super-admin.plans.index') }}" :active="request()->routeIs('super-admin.plans.*')" icon="card">Plans &amp; Pricing</x-nav-link>
                    <x-nav-link href="{{ route('super-admin.payments.index') }}" :active="request()->routeIs('super-admin.payments.*')" icon="receipt">Payments</x-nav-link>

                    <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Governance</p>
                    <x-nav-link href="{{ route('super-admin.roles.index') }}" :active="request()->routeIs('super-admin.roles.*')" icon="key">Global Roles</x-nav-link>
                    <x-nav-link href="{{ route('super-admin.audit-logs.index') }}" :active="request()->routeIs('super-admin.audit-logs.*')" icon="activity">Audit &amp; Login Logs</x-nav-link>
                    <x-nav-link href="{{ route('super-admin.settings.index') }}" :active="request()->routeIs('super-admin.settings.*')" icon="settings">Platform Settings</x-nav-link>
                @elseif($activeTenant)
                    <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Workspace</p>
                    @if($user->hasPermission('dashboard.view') || $isImpersonating)
                        <x-nav-link href="{{ route('owner.dashboard') }}" :active="request()->routeIs('owner.dashboard')" icon="dashboard">Business Dashboard</x-nav-link>
                    @endif
                    <x-nav-link href="{{ route('staff.dashboard') }}" :active="request()->routeIs('staff.dashboard')" icon="user">Staff Workspace</x-nav-link>

                    @if($activeTenant->business_type === \App\Enums\BusinessType::MEDICAL_STORE)
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Pharmacy System</p>
                        @if($user->hasPermission('medical_store.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.dashboard') }}" :active="request()->routeIs('pharmacy.dashboard')" icon="dashboard">Pharmacy Dashboard</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_pos.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.pos.index') }}" :active="request()->routeIs('pharmacy.pos.*')" icon="receipt">POS Billing</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_medicines.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.medicines.index') }}" :active="request()->routeIs('pharmacy.medicines.*')" icon="pill">Medicines</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_inventory.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.inventory.index') }}" :active="request()->routeIs('pharmacy.inventory.*')" icon="layers">Inventory</x-nav-link>
                            <x-nav-link href="{{ route('pharmacy.batches.index') }}" :active="request()->routeIs('pharmacy.batches.*')" icon="activity">Batches (FEFO)</x-nav-link>
                            <x-nav-link href="{{ route('pharmacy.expiry.index') }}" :active="request()->routeIs('pharmacy.expiry.*')" icon="bell">Expiry Alerts</x-nav-link>
                            <x-nav-link href="{{ route('pharmacy.barcodes.index') }}" :active="request()->routeIs('pharmacy.barcodes.*')" icon="card">Barcodes</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_purchases.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.purchases.index') }}" :active="request()->routeIs('pharmacy.purchases.*')" icon="document">Purchases</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_suppliers.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.suppliers.index') }}" :active="request()->routeIs('pharmacy.suppliers.*')" icon="building">Suppliers</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_sales.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.sales.index') }}" :active="request()->routeIs('pharmacy.sales.*')" icon="card">Sales &amp; Invoices</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_customers.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.customers.index') }}" :active="request()->routeIs('pharmacy.customers.*')" icon="users">Customers</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_returns.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.returns.index') }}" :active="request()->routeIs('pharmacy.returns.*')" icon="logout">Returns</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_transfers.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.transfers.index') }}" :active="request()->routeIs('pharmacy.transfers.*')" icon="branch">Stock Transfers</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_finance.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.finance.index') }}" :active="request()->routeIs('pharmacy.finance.*')" icon="activity">Finance &amp; Cash</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_reports.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.reports.index') }}" :active="request()->routeIs('pharmacy.reports.*')" icon="document">Reports &amp; GST</x-nav-link>
                        @endif
                        @if($user->hasPermission('pharmacy_settings.view') || $isImpersonating)
                            <x-nav-link href="{{ route('pharmacy.settings.index') }}" :active="request()->routeIs('pharmacy.settings.*')" icon="settings">Pharmacy Settings</x-nav-link>
                        @endif
                    @elseif(in_array($activeTenant->business_type, [\App\Enums\BusinessType::CLINIC, \App\Enums\BusinessType::HOSPITAL], true))
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Clinic &amp; OPD</p>
                        @if($user->hasPermission('clinic.view') || $isImpersonating)
                            <x-nav-link href="{{ route('clinic.dashboard') }}" :active="request()->routeIs('clinic.dashboard')" icon="dashboard">Clinic Dashboard</x-nav-link>
                        @endif
                        @if($user->hasPermission('clinic_appointments.view') || $isImpersonating)
                            <x-nav-link href="{{ route('clinic.appointments.index') }}" :active="request()->routeIs('clinic.appointments.*')" icon="activity">Appointments</x-nav-link>
                            <x-nav-link href="{{ route('clinic.queue.index') }}" :active="request()->routeIs('clinic.queue.*')" icon="bell">OPD Queue</x-nav-link>
                        @endif
                        @if($user->hasPermission('clinic_patients.view') || $isImpersonating)
                            <x-nav-link href="{{ route('clinic.patients.index') }}" :active="request()->routeIs('clinic.patients.*')" icon="users">Patients &amp; EMR</x-nav-link>
                        @endif
                        @if($user->hasPermission('clinic_doctors.view') || $isImpersonating)
                            <x-nav-link href="{{ route('clinic.doctors.index') }}" :active="request()->routeIs('clinic.doctors.*')" icon="user">Doctors &amp; Schedules</x-nav-link>
                        @endif
                        @if($user->hasPermission('clinic_prescriptions.view') || $isImpersonating)
                            <x-nav-link href="{{ route('clinic.prescriptions.index') }}" :active="request()->routeIs('clinic.prescriptions.*')" icon="document">Prescriptions (Rx)</x-nav-link>
                        @endif
                        @if($user->hasPermission('clinic_billing.view') || $isImpersonating)
                            <x-nav-link href="{{ route('clinic.billing.index') }}" :active="request()->routeIs('clinic.billing.*')" icon="receipt">Clinical Billing</x-nav-link>
                        @endif
                        <x-nav-link href="{{ route('clinic.settings.index') }}" :active="request()->routeIs('clinic.settings.*')" icon="settings">Clinic Settings</x-nav-link>

                        @if($activeTenant->business_type === \App\Enums\BusinessType::HOSPITAL)
                            <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Hospital &amp; IPD</p>
                            <x-nav-link href="{{ route('hospital.dashboard') }}" :active="request()->routeIs('hospital.dashboard')" icon="building">Hospital Dashboard</x-nav-link>
                            <x-nav-link href="{{ route('hospital.departments.index') }}" :active="request()->routeIs('hospital.departments.*')" icon="layers">Departments</x-nav-link>
                            <x-nav-link href="{{ route('hospital.wards.index') }}" :active="request()->routeIs('hospital.wards.*')" icon="heart">Wards &amp; Beds</x-nav-link>
                            <x-nav-link href="{{ route('hospital.admissions.index') }}" :active="request()->routeIs('hospital.admissions.*')" icon="document">IPD Admissions</x-nav-link>
                        @endif
                    @elseif($activeTenant->business_type === \App\Enums\BusinessType::PATHOLOGY_LAB)
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Pathology Lab</p>
                        @if($user->hasPermission('pathology.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.dashboard') }}" :active="request()->routeIs('laboratory.dashboard')" icon="dashboard">Lab Dashboard</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_catalogue.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.catalogue.index') }}" :active="request()->routeIs('laboratory.catalogue.*')" icon="beaker">Test Catalogue</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_orders.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.orders.index') }}" :active="request()->routeIs('laboratory.orders.*')" icon="document">Test Bookings</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_samples.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.samples.index') }}" :active="request()->routeIs('laboratory.samples.*')" icon="activity">Sample Tracking</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_results.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.technician.index') }}" :active="request()->routeIs('laboratory.technician.*')" icon="layers">Technician Panel</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_reports.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.approvals.index') }}" :active="request()->routeIs('laboratory.approvals.*')" icon="shield">Pathologist Approvals</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_home_collection.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.home-collections.index') }}" :active="request()->routeIs('laboratory.home-collections.*')" icon="branch">Home Collection</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_inventory.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.operations.index') }}" :active="request()->routeIs('laboratory.operations.*')" icon="card">Inventory &amp; QC</x-nav-link>
                        @endif
                        @if($user->hasPermission('lab_settings.view') || $isImpersonating)
                            <x-nav-link href="{{ route('laboratory.settings.index') }}" :active="request()->routeIs('laboratory.settings.*')" icon="settings">Lab Settings</x-nav-link>
                        @endif
                    @else
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Healthcare Module</p>
                        <x-nav-link href="{{ route($activeTenant->business_type->moduleRoute()) }}" :active="request()->routeIs('modules.*')" icon="heart">
                            {{ $activeTenant->business_type->shortLabel() }} Panel
                        </x-nav-link>
                    @endif

                    @if($user->hasPermission('finance_dashboard.view') || $user->hasPermission('finance_accounting.view') || $user->hasPermission('finance_analytics.view') || $isImpersonating)
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Finance &amp; Accounting</p>
                        @if($user->hasPermission('finance_dashboard.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.dashboard') }}" :active="request()->routeIs('finance.dashboard')" icon="dashboard">Finance Overview</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_expenses.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.expenses.index') }}" :active="request()->routeIs('finance.expenses.*')" icon="receipt">Expenses &amp; Approvals</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_banking.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.banking.index') }}" :active="request()->routeIs('finance.banking.*')" icon="card">Cash &amp; Banking</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_dashboard.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.rp.index') }}" :active="request()->routeIs('finance.rp.*')" icon="activity">Receivables &amp; Payables</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_accounting.view') || $isImpersonating)
                            <x-nav-link href="{{ route('accounting.accounts.index') }}" :active="request()->routeIs('accounting.accounts.*')" icon="layers">Chart of Accounts</x-nav-link>
                            <x-nav-link href="{{ route('accounting.journals.index') }}" :active="request()->routeIs('accounting.journals.*')" icon="document">Journal Entries</x-nav-link>
                            <x-nav-link href="{{ route('accounting.ledger.index') }}" :active="request()->routeIs('accounting.ledger.*')" icon="document">General Ledger</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_reports.view') || $isImpersonating)
                            <x-nav-link href="{{ route('accounting.statements.index') }}" :active="request()->routeIs('accounting.statements.*')" icon="card">Statements (P&amp;L / BS)</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_tax.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.tax.index') }}" :active="request()->routeIs('finance.tax.*')" icon="receipt">GST &amp; Tax</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_analytics.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.analytics.index') }}" :active="request()->routeIs('finance.analytics.*')" icon="activity">Business Analytics</x-nav-link>
                        @endif
                        @if($user->hasPermission('finance_automation.view') || $isImpersonating)
                            <x-nav-link href="{{ route('finance.automation.index') }}" :active="request()->routeIs('finance.automation.*')" icon="bell">Automation</x-nav-link>
                        @endif
                    @endif

                    @if($user->hasPermission('branches.view') || $user->hasPermission('users.view') || $user->hasPermission('roles.view') || $isImpersonating)
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Organization</p>
                        @if($user->hasPermission('branches.view') || $isImpersonating)
                            <x-nav-link href="{{ route('owner.branches.index') }}" :active="request()->routeIs('owner.branches.*')" icon="branch">Branches</x-nav-link>
                        @endif
                        @if($user->hasPermission('users.view') || $isImpersonating)
                            <x-nav-link href="{{ route('owner.staff.index') }}" :active="request()->routeIs('owner.staff.*')" icon="users">Staff &amp; Users</x-nav-link>
                        @endif
                        @if($user->hasPermission('roles.view') || $isImpersonating)
                            <x-nav-link href="{{ route('owner.roles.index') }}" :active="request()->routeIs('owner.roles.*')" icon="key">Roles &amp; Permissions</x-nav-link>
                        @endif
                    @endif

                    @if($user->hasPermission('settings.view') || $user->hasPermission('subscriptions.view') || $isImpersonating)
                        <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Administration</p>
                        @if($user->hasPermission('settings.view') || $isImpersonating)
                            <x-nav-link href="{{ route('owner.settings.index') }}" :active="request()->routeIs('owner.settings.*')" icon="settings">Business Settings</x-nav-link>
                        @endif
                        @if($user->hasPermission('subscriptions.view') || $isImpersonating)
                            <x-nav-link href="{{ route('owner.subscription.index') }}" :active="request()->routeIs('owner.subscription.*')" icon="card">Account Plan</x-nav-link>
                        @endif
                    @endif
                @elseif($user->isPatient())
                    <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Patient Portal</p>
                    <x-nav-link href="{{ route('patient.dashboard') }}" :active="request()->routeIs('patient.dashboard')" icon="dashboard">Dashboard</x-nav-link>
                    <x-nav-link href="{{ route('patient.discover') }}" :active="request()->routeIs('patient.discover')" icon="building">Find Healthcare</x-nav-link>
                    <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Care &amp; Records</p>
                    <x-nav-link href="{{ route('patient.appointments.index') }}" :active="request()->routeIs('patient.appointments.*')" icon="activity">Appointments</x-nav-link>
                    <x-nav-link href="{{ route('patient.prescriptions.index') }}" :active="request()->routeIs('patient.prescriptions.*')" icon="document">Prescriptions</x-nav-link>
                    <x-nav-link href="{{ route('patient.reports.index') }}" :active="request()->routeIs('patient.reports.*')" icon="beaker">Lab Tests &amp; Reports</x-nav-link>
                    <x-nav-link href="{{ route('patient.health-records.index') }}" :active="request()->routeIs('patient.health-records.*')" icon="heart">Health Records</x-nav-link>
                    <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Orders &amp; Billing</p>
                    <x-nav-link href="{{ route('patient.medicines.index') }}" :active="request()->routeIs('patient.medicines.*')" icon="pill">Order Medicines</x-nav-link>
                    <x-nav-link href="{{ route('patient.payments.index') }}" :active="request()->routeIs('patient.payments.*')" icon="receipt">Payments &amp; Receipts</x-nav-link>
                    <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Family &amp; Support</p>
                    <x-nav-link href="{{ route('patient.dependents.index') }}" :active="request()->routeIs('patient.dependents.*')" icon="users">Family Profiles</x-nav-link>
                    <x-nav-link href="{{ route('patient.support.index') }}" :active="request()->routeIs('patient.support.*')" icon="bell">Support Tickets</x-nav-link>
                    <x-nav-link href="{{ route('patient.profile.index') }}" :active="request()->routeIs('patient.profile.*')" icon="settings">Profile &amp; Prefs</x-nav-link>
                @endif

                <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Account</p>
                <x-nav-link href="{{ route('notifications.index') }}" :active="request()->routeIs('notifications.*')" icon="bell">Notifications</x-nav-link>
                <x-nav-link href="{{ route('account.security') }}" :active="request()->routeIs('account.security')" icon="shield">Security &amp; MFA</x-nav-link>
            </nav>

            <!-- User footer -->
            <div class="p-3 border-t border-slate-100 shrink-0">
                <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">
                        {{ $user->initials() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:bg-white hover:text-rose-600 transition" title="Sign out">
                            <x-icon name="logout" class="w-4 h-4" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0 h-dvh overflow-y-auto overflow-x-hidden print:h-auto print:overflow-visible">
            @if($isImpersonating && $activeTenant)
                <div class="no-print bg-amber-500 text-white px-4 py-2 text-xs sm:text-sm font-medium flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <x-icon name="shield" class="w-4 h-4 shrink-0" />
                        <span>Super Admin Mode: Viewing <strong>{{ $activeTenant->name }}</strong> ({{ $activeTenant->code }})</span>
                    </div>
                    <form method="POST" action="{{ route('super-admin.exit-switch') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-white/20 hover:bg-white/30 px-3 py-1 text-xs font-semibold transition">
                            Exit Switch Mode
                        </button>
                    </form>
                </div>
            @endif

            <!-- Topbar -->
            <header class="no-print h-16 bg-white/90 backdrop-blur-sm border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600">
                        <x-icon name="menu" class="w-5 h-5" />
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('header', 'Dashboard')</h1>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    @if($activeTenant && ! $inSuperAdmin)
                        <span class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                            {{ $activeTenant->business_type->shortLabel() }} &bull; {{ $activeTenant->code }}
                        </span>
                    @endif
                    <livewire:notifications.notification-bell />
                </div>
            </header>

            <!-- Flash Alerts -->
            <main class="flex-1 px-4 sm:px-6 py-6 max-w-[1440px] w-full mx-auto">
                @if(session('status'))
                    <div class="no-print mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2.5">
                        <x-icon name="check" class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif
                @if(session('info'))
                    <div class="no-print mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
                        {{ session('info') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="no-print mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="no-print mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold mb-1">Please fix the following:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
