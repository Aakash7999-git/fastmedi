@extends('layouts.app')
@section('title', 'Patient Dashboard')
@section('header', 'My Health Portal')

@section('content')
<div class="space-y-6 animate-fade-up">
    <!-- Calm Welcome Banner -->
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 text-white shadow-sm">
        <img src="{{ asset('images/patient-banner.jpg') }}" alt="Patient digital health portal" class="absolute inset-0 h-full w-full object-cover opacity-25">
        <div class="relative px-6 py-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-teal-300">{{ now()->format('l, d F Y') }}</p>
                <h2 class="mt-1 text-2xl font-bold">Hello, {{ auth()->user()->name }}</h2>
                <p class="mt-1 text-xs text-slate-200">Your appointments, authorized prescriptions, released lab reports &amp; medicine orders in one place.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('patient.appointments.index') }}" class="btn-primary py-2 text-xs">Book Appointment</a>
                <a href="{{ route('patient.medicines.index') }}" class="btn-sky py-2 text-xs">Order Medicines</a>
                <a href="{{ route('patient.reports.index') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">View Reports</a>
            </div>
        </div>
    </div>

    <!-- Compact Summary KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Upcoming Visits" :value="$stats['upcoming_appointments']" icon="activity" tone="sky" />
        <x-stat-card label="Prescriptions" :value="$stats['prescriptions']" icon="document" tone="teal" />
        <x-stat-card label="Released Reports" :value="$stats['released_reports']" icon="beaker" tone="emerald" />
        <x-stat-card label="Medicine Orders" :value="$stats['medicine_orders']" :hint="'Due: ₹'.number_format($stats['pending_due'], 0)" icon="pill" tone="indigo" />
    </div>

    <!-- Quick Actions Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach([
            ['patient.discover', 'Find Doctors', 'user'],
            ['patient.appointments.index', 'Appointments', 'activity'],
            ['patient.prescriptions.index', 'Prescriptions', 'document'],
            ['patient.reports.index', 'Lab Reports', 'beaker'],
            ['patient.medicines.index', 'Order Meds', 'pill'],
            ['patient.support.index', 'Support', 'bell'],
        ] as [$route, $label, $icon])
            <a href="{{ route($route) }}" class="card-interactive p-4 text-center flex flex-col items-center gap-2">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <x-icon :name="$icon" class="w-5 h-5" />
                </div>
                <span class="text-xs font-semibold text-slate-800">{{ $label }}</span>
            </a>
        @endforeach
    </div>

    <!-- Main 2-column Activity -->
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="space-y-5 lg:col-span-7">
            <div class="card-surface overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Upcoming Appointments</h3>
                    <a href="{{ route('patient.appointments.index') }}" class="text-xs font-semibold text-teal-600">Manage &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($upcomingAppointments as $a)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $a->doctor?->name ? (str_starts_with($a->doctor->name, 'Dr.') ? $a->doctor->name : 'Dr. '.$a->doctor->name) : 'Doctor unassigned' }} — {{ $a->tenant?->name }}</p>
                                <p class="text-slate-500">{{ $a->appointment_date->format('d M Y') }} at {{ substr($a->slot_start, 0, 5) }} &bull; Token #{{ $a->token_number }}</p>
                            </div>
                            <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[10px] font-bold text-sky-700 uppercase">{{ str_replace('_', ' ', $a->status) }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-slate-400">No upcoming appointments booked.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-surface overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Recent Medicine Orders</h3>
                    <a href="{{ route('patient.medicines.index') }}" class="text-xs font-semibold text-teal-600">Order more &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($medicineOrders as $o)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-mono font-bold text-slate-900">{{ $o->order_number }}</p>
                                <p class="text-slate-500">{{ $o->pharmacy?->name }} &bull; ₹{{ number_format((float) $o->grand_total, 2) }}</p>
                            </div>
                            <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-[10px] font-bold text-teal-700 uppercase">{{ str_replace('_', ' ', $o->status) }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-slate-400">No medicine orders placed yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 space-y-5">
            <div class="card-surface p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Health Activity Timeline</h3>
                <div class="space-y-3 text-xs">
                    @forelse($timeline as $event)
                        <div class="flex items-start gap-2.5 pb-2.5 border-b border-slate-100 last:border-0">
                            <span class="mt-1 h-2 w-2 rounded-full bg-teal-500 shrink-0"></span>
                            <div>
                                <p class="font-medium text-slate-800">{{ $event['label'] }}</p>
                                <p class="text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($event['date'])->format('d M Y') }} &bull; {{ ucfirst($event['category']) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-400 text-center py-6">Your health activity will appear here as you book visits or receive reports.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-surface p-5">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-bold text-slate-900">Released Lab Reports</h3>
                    <a href="{{ route('patient.reports.index') }}" class="text-xs font-semibold text-teal-600">All &rarr;</a>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($releasedReports as $r)
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                            <span class="font-mono font-semibold text-slate-800">{{ $r->report_number }}</span>
                            <a href="{{ route('laboratory.reports.verify', $r->verification_token) }}" target="_blank" class="text-teal-700 font-semibold hover:underline">Verify</a>
                        </div>
                    @empty
                        <p class="text-slate-400 text-center py-4">No released reports linked yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
