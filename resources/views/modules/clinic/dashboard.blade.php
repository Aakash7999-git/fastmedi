@extends('layouts.app')
@section('title', 'Clinic Dashboard')
@section('header', 'Clinic & Outpatient Dashboard')

@section('content')
<div class="space-y-6 animate-fade-up">
    <!-- Real Clinic Photography Banner -->
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 text-white shadow-sm">
        <img src="{{ asset('images/clinic-banner.jpg') }}" alt="Clinic consultation" class="absolute inset-0 h-full w-full object-cover opacity-25">
        <div class="relative px-6 py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-sky-300">{{ $tenant->code }} &bull; Outpatient &amp; EMR</p>
                <h2 class="mt-1 text-2xl font-bold">{{ $tenant->name }}</h2>
                <p class="mt-1 text-xs text-slate-200">Quick actions for reception, consultations, prescriptions &amp; billing.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('clinic.patients.index') }}" class="btn-primary py-2 text-xs">Register Patient</a>
                <a href="{{ route('clinic.appointments.index') }}" class="btn-sky py-2 text-xs">Book Appointment</a>
                <a href="{{ route('clinic.queue.index') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">OPD Queue</a>
                <a href="{{ route('clinic.billing.index') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/25">Generate Invoice</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Appointments" :value="$kpis['today_appointments']" :hint="$kpis['completed'].' completed • '.$kpis['cancelled'].' cancelled'" icon="activity" tone="sky" />
        <x-stat-card label="Waiting Queue" :value="$kpis['waiting_queue']" :hint="$kpis['active_doctors'].' active doctor(s)'" icon="bell" tone="amber" />
        <x-stat-card label="Total Patients" :value="$kpis['total_patients']" :hint="$kpis['new_patients'].' new • '.$kpis['returning_patients'].' follow-up'" icon="users" tone="teal" />
        <x-stat-card label="Consultation Revenue" :value="'₹'.number_format($kpis['revenue'], 0)" :hint="'Pending: ₹'.number_format($kpis['pending_payments'], 0)" icon="receipt" tone="emerald" />
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card-surface p-5 lg:col-span-2">
            <h3 class="text-sm font-bold text-slate-900 mb-3">6-Month Appointments &amp; Revenue Trend</h3>
            <div class="h-64"><canvas id="clinicChart"></canvas></div>
        </div>
        <div class="card-surface p-5">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Doctors Available</h3>
            <div class="space-y-2.5">
                @forelse($doctors as $doc)
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">Dr. {{ $doc->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $doc->specialization }}</p>
                        </div>
                        <span class="text-xs font-semibold text-teal-700 shrink-0">₹{{ number_format((float) $doc->consultation_fee, 0) }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">No doctors added yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Upcoming Appointments</h3>
            <a href="{{ route('clinic.appointments.index') }}" class="text-xs font-semibold text-teal-600">View schedule &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr><th class="table-th">Token / Slot</th><th class="table-th">Patient</th><th class="table-th">Doctor</th><th class="table-th">Status</th><th class="table-th text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($upcomingAppointments as $a)
                        <tr>
                            <td class="table-td font-mono">#{{ $a->token_number }} &bull; {{ $a->appointment_date->format('d M') }} {{ substr($a->slot_start, 0, 5) }}</td>
                            <td class="table-td font-semibold"><a href="{{ route('clinic.patients.show', $a->patient) }}" class="text-slate-900 hover:text-teal-700">{{ $a->patient?->full_name }}</a></td>
                            <td class="table-td">Dr. {{ $a->doctor?->name }}</td>
                            <td class="table-td uppercase font-semibold">{{ str_replace('_', ' ', $a->status) }}</td>
                            <td class="table-td text-right">
                                <form method="POST" action="{{ route('clinic.appointments.consult', $a) }}">
                                    @csrf
                                    <button type="submit" class="btn-primary py-1 px-2.5 text-xs">Start Consult</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-td py-6 text-center text-slate-400">No upcoming appointments.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const c = @json($charts);
    if (!window.Chart) return;
    new window.Chart(document.getElementById('clinicChart'), {
        type: 'bar',
        data: {
            labels: c.monthLabels,
            datasets: [
                { label: 'Revenue (₹)', data: c.revenueTrend, backgroundColor: 'rgba(2, 132, 199, 0.85)', borderRadius: 7, yAxisID: 'y' },
                { type: 'line', label: 'Appointments', data: c.apptTrend, borderColor: '#0d9488', tension: 0.35, yAxisID: 'y1' },
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
