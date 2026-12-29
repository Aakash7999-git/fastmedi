<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Consultation;
use App\Modules\Clinical\Models\Department;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\FollowUpRecord;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\HospitalWard;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAdmission;
use App\Modules\Clinical\Models\PatientQueue;

class ClinicalReportService
{
    public function clinicDashboard(string $from, string $to): array
    {
        $apptBase = Appointment::whereDate('appointment_date', '>=', $from)->whereDate('appointment_date', '<=', $to);
        $revenue = (float) ClinicInvoice::whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)->sum('paid_amount');
        $pending = (float) ClinicInvoice::sum('due_amount');

        $monthLabels = [];
        $revenueTrend = [];
        $apptTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $s = now()->subMonths($i)->startOfMonth()->toDateString();
            $e = now()->subMonths($i)->endOfMonth()->toDateString();
            $monthLabels[] = now()->subMonths($i)->format('M Y');
            $revenueTrend[] = (float) ClinicInvoice::whereDate('invoice_date', '>=', $s)->whereDate('invoice_date', '<=', $e)->sum('paid_amount');
            $apptTrend[] = Appointment::whereDate('appointment_date', '>=', $s)->whereDate('appointment_date', '<=', $e)->count();
        }

        return [
            'kpis' => [
                'today_appointments' => (clone $apptBase)->count(),
                'total_patients' => Patient::count(),
                'new_patients' => Patient::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->count(),
                'returning_patients' => (clone $apptBase)->where('type', 'follow_up')->count(),
                'consultations' => Consultation::whereDate('consultation_date', '>=', $from)->whereDate('consultation_date', '<=', $to)->count(),
                'waiting_queue' => PatientQueue::whereDate('queue_date', now()->toDateString())->where('status', 'waiting')->count(),
                'completed' => (clone $apptBase)->where('status', 'completed')->count(),
                'cancelled' => (clone $apptBase)->where('status', 'cancelled')->count(),
                'revenue' => round($revenue, 2),
                'pending_payments' => round($pending, 2),
                'active_doctors' => Doctor::where('is_active', true)->count(),
                'upcoming_followups' => FollowUpRecord::where('status', 'pending')->whereDate('due_date', '>=', now()->toDateString())->count(),
            ],
            'charts' => compact('monthLabels', 'revenueTrend', 'apptTrend'),
            'upcomingAppointments' => Appointment::with(['patient', 'doctor'])
                ->whereDate('appointment_date', '>=', now()->toDateString())
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->orderBy('appointment_date')
                ->orderBy('slot_start')
                ->take(8)
                ->get(),
            'doctors' => Doctor::with('department')->where('is_active', true)->take(6)->get(),
        ];
    }

    public function hospitalDashboard(): array
    {
        $totalBeds = HospitalBed::count();
        $occupiedBeds = HospitalBed::where('status', 'occupied')->count();
        $availableBeds = HospitalBed::where('status', 'available')->count();
        $occupancyRate = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) : 0;

        return [
            'kpis' => [
                'departments' => Department::where('is_active', true)->count(),
                'wards' => HospitalWard::where('is_active', true)->count(),
                'total_beds' => $totalBeds,
                'occupied_beds' => $occupiedBeds,
                'available_beds' => $availableBeds,
                'occupancy_rate' => $occupancyRate,
                'active_admissions' => PatientAdmission::whereIn('status', ['admitted', 'transferred'])->count(),
                'today_discharges' => PatientAdmission::where('status', 'discharged')->whereDate('discharged_at', now()->toDateString())->count(),
            ],
            'wards' => HospitalWard::with(['beds', 'department'])->get(),
            'admissions' => PatientAdmission::with(['patient', 'doctor', 'ward', 'bed'])
                ->whereIn('status', ['admitted', 'transferred'])
                ->latest('admitted_at')
                ->take(10)
                ->get(),
        ];
    }
}
