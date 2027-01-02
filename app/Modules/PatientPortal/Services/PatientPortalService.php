<?php

namespace App\Modules\PatientPortal\Services;

use App\Enums\TenantStatus;
use App\Models\PatientProfile;
use App\Models\Pharmacy\Medicine;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Consultation;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\Prescription;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\PatientPortal\Models\PatientOnlineOrder;
use App\Modules\PatientPortal\Models\PatientOnlineOrderItem;
use App\Modules\PatientPortal\Models\PatientSupportTicket;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Unified Patient Portal service.
 * Strictly scopes clinical/lab visibility to Patient records explicitly linked
 * via PatientProfile.user_id = authenticated patient's user ID.
 */
class PatientPortalService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    /**
     * Returns IDs of clinical Patient rows authorized for this user account.
     *
     * @return array<int, int>
     */
    public function authorizedPatientIds(User $user): array
    {
        $profileIds = PatientProfile::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->pluck('id')
            ->all();

        if (empty($profileIds)) {
            return [];
        }

        return Patient::withoutGlobalScopes()
            ->whereIn('patient_profile_id', $profileIds)
            ->pluck('id')
            ->all();
    }

    public function dashboardData(User $user): array
    {
        $patientIds = $this->authorizedPatientIds($user);

        $upcomingAppointments = empty($patientIds) ? collect() : Appointment::withoutGlobalScopes()
            ->with([
                'doctor' => fn ($q) => $q->withoutGlobalScopes(),
                'tenant',
                'branch' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->whereIn('patient_id', $patientIds)
            ->whereDate('appointment_date', '>=', now()->toDateString())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->orderBy('appointment_date')->orderBy('slot_start')
            ->take(5)->get();

        $recentPrescriptions = empty($patientIds) ? collect() : Prescription::withoutGlobalScopes()
            ->with(['doctor' => fn ($q) => $q->withoutGlobalScopes(), 'items'])
            ->whereIn('patient_id', $patientIds)
            ->where('status', 'finalized')
            ->latest('prescription_date')
            ->take(5)->get();

        // NEVER expose unreleased/unapproved laboratory reports as final!
        $releasedReports = empty($patientIds) ? collect() : LaboratoryReport::withoutGlobalScopes()
            ->with(['order.items', 'tenant'])
            ->whereIn('patient_id', $patientIds)
            ->where('status', 'released')
            ->latest('released_at')
            ->take(5)->get();

        $medicineOrders = PatientOnlineOrder::with(['pharmacy', 'items'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)->get();

        $pendingInvoices = empty($patientIds) ? collect() : ClinicInvoice::withoutGlobalScopes()
            ->with('tenant')
            ->whereIn('patient_id', $patientIds)
            ->where('due_amount', '>', 0)
            ->latest()
            ->take(5)->get();

        $openTickets = PatientSupportTicket::where('user_id', $user->id)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->count();

        return [
            'stats' => [
                'upcoming_appointments' => $upcomingAppointments->count(),
                'prescriptions' => empty($patientIds) ? 0 : Prescription::withoutGlobalScopes()->whereIn('patient_id', $patientIds)->where('status', 'finalized')->count(),
                'released_reports' => empty($patientIds) ? 0 : LaboratoryReport::withoutGlobalScopes()->whereIn('patient_id', $patientIds)->where('status', 'released')->count(),
                'medicine_orders' => PatientOnlineOrder::where('user_id', $user->id)->count(),
                'pending_due' => (float) (empty($patientIds) ? 0 : ClinicInvoice::withoutGlobalScopes()->whereIn('patient_id', $patientIds)->sum('due_amount')),
                'open_tickets' => $openTickets,
            ],
            'upcomingAppointments' => $upcomingAppointments,
            'recentPrescriptions' => $recentPrescriptions,
            'releasedReports' => $releasedReports,
            'medicineOrders' => $medicineOrders,
            'pendingInvoices' => $pendingInvoices,
            'timeline' => $this->buildTimeline($upcomingAppointments, $recentPrescriptions, $releasedReports, $medicineOrders),
        ];
    }

    public function placeMedicineOrder(User $user, array $data, ?UploadedFile $prescriptionFile = null): PatientOnlineOrder
    {
        return DB::transaction(function () use ($user, $data, $prescriptionFile) {
            $pharmacy = Tenant::where('id', $data['tenant_id'])
                ->where('business_type', 'medical_store')
                ->where('status', TenantStatus::ACTIVE->value)
                ->firstOrFail();

            $subtotal = 0;
            $taxTotal = 0;
            $requiresRx = false;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $qty = max(1, (int) ($row['quantity'] ?? 0));
                if ($qty <= 0) {
                    continue;
                }

                $medicine = Medicine::withoutGlobalScopes()
                    ->where('tenant_id', $pharmacy->id)
                    ->where('is_active', true)
                    ->findOrFail($row['medicine_id']);

                // Verify live non-expired inventory availability!
                $available = (int) $medicine->batches()
                    ->withoutGlobalScopes()
                    ->where('status', 'active')
                    ->whereDate('expiry_date', '>=', now()->toDateString())
                    ->sum('available_quantity');

                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "{$medicine->name} only has {$available} non-expired unit(s) currently available.",
                    ]);
                }

                if ($medicine->requiresPrescription()) {
                    $requiresRx = true;
                }

                $price = (float) $medicine->selling_price;
                $lineSub = $qty * $price;
                $lineTax = round($lineSub * ((float) $medicine->gst_rate / 100), 2);
                $lineTotal = round($lineSub + $lineTax, 2);

                $subtotal += $lineSub;
                $taxTotal += $lineTax;
                $preparedItems[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'gst_rate' => (float) $medicine->gst_rate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                    'is_restricted' => $medicine->is_restricted,
                ];
            }

            if (empty($preparedItems)) {
                throw ValidationException::withMessages(['items' => 'Select at least one medicine to order.']);
            }

            if ($requiresRx && ! $prescriptionFile) {
                throw ValidationException::withMessages([
                    'prescription_file' => 'A valid doctor prescription (PDF/JPG/PNG) is required for prescription or Schedule H/H1/X medicines.',
                ]);
            }

            $rxPath = null;
            $rxName = null;
            if ($prescriptionFile) {
                $rxPath = $prescriptionFile->store('tenants/'.$pharmacy->uuid.'/patient-prescriptions', 'local');
                $rxName = $prescriptionFile->getClientOriginalName();
            }

            $deliveryCharge = ($data['fulfillment_type'] ?? 'delivery') === 'delivery' ? 40.00 : 0.00;
            $grandTotal = round($subtotal + $taxTotal + $deliveryCharge, 2);
            $orderNo = 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(5));

            $order = PatientOnlineOrder::create([
                'order_number' => $orderNo,
                'user_id' => $user->id,
                'tenant_id' => $pharmacy->id,
                'branch_id' => $data['branch_id'] ?? null,
                'dependent_id' => $data['dependent_id'] ?? null,
                'fulfillment_type' => $data['fulfillment_type'] ?? 'delivery',
                'delivery_address' => $data['delivery_address'] ?? null,
                'prescription_file_path' => $rxPath,
                'prescription_original_name' => $rxName,
                'requires_prescription' => $requiresRx,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($taxTotal, 2),
                'delivery_charge' => $deliveryCharge,
                'grand_total' => $grandTotal,
                'payment_method' => $data['payment_method'] ?? 'cod',
                'payment_status' => 'pending',
                'status' => $requiresRx ? 'awaiting_verification' : 'order_placed',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                PatientOnlineOrderItem::create(array_merge($item, ['order_id' => $order->id]));
            }

            $this->auditLog->log('patient.medicine_order_placed', 'patient_portal', "Patient placed online order {$orderNo} at {$pharmacy->name}.", $order, null, null, $pharmacy->id);

            return $order->fresh(['items', 'pharmacy']);
        });
    }

    public function buildHealthRecords(User $user): array
    {
        $patientIds = $this->authorizedPatientIds($user);
        if (empty($patientIds)) {
            return ['patients' => collect(), 'consultations' => collect(), 'prescriptions' => collect(), 'reports' => collect()];
        }

        return [
            'patients' => Patient::withoutGlobalScopes()->with(['allergies', 'medicalHistories', 'vitals'])->whereIn('id', $patientIds)->get(),
            'consultations' => Consultation::withoutGlobalScopes()->with(['doctor' => fn ($q) => $q->withoutGlobalScopes(), 'diagnoses'])->whereIn('patient_id', $patientIds)->latest('consultation_date')->get(),
            'prescriptions' => Prescription::withoutGlobalScopes()->with(['doctor' => fn ($q) => $q->withoutGlobalScopes(), 'items'])->whereIn('patient_id', $patientIds)->where('status', 'finalized')->latest('prescription_date')->get(),
            'reports' => LaboratoryReport::withoutGlobalScopes()->with(['order.items', 'tenant'])->whereIn('patient_id', $patientIds)->where('status', 'released')->latest('released_at')->get(),
        ];
    }

    public function discoverProviders(?string $type = null, ?string $search = null): Collection
    {
        return Tenant::with('profile')
            ->where('status', TenantStatus::ACTIVE->value)
            ->when($type, fn ($q) => $q->where('business_type', $type))
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")
                ->orWhereHas('profile', fn ($p) => $p->where('city', 'like', "%{$search}%"))))
            ->orderBy('name')
            ->take(40)->get();
    }

    public function discoverDoctors(?string $search = null): Collection
    {
        return Doctor::withoutGlobalScopes()
            ->with(['tenant', 'department', 'schedules'])
            ->where('is_active', true)
            ->whereHas('tenant', fn ($t) => $t->where('status', TenantStatus::ACTIVE->value))
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")
                ->orWhere('specialization', 'like', "%{$search}%")))
            ->orderBy('name')
            ->take(40)->get();
    }

    protected function buildTimeline($appts, $rxs, $reports, $orders): Collection
    {
        $events = collect();
        foreach ($appts as $a) {
            $doctorName = trim((string) ($a->doctor?->name ?? ''));
            $label = $doctorName !== ''
                ? 'Appointment with '.(str_starts_with($doctorName, 'Dr.') ? $doctorName : 'Dr. '.$doctorName)
                : 'Appointment scheduled';
            $events->push(['date' => $a->appointment_date, 'label' => $label, 'category' => 'appointment']);
        }
        foreach ($rxs as $rx) {
            $events->push(['date' => $rx->prescription_date, 'label' => "Prescription {$rx->prescription_number} issued", 'category' => 'prescription']);
        }
        foreach ($reports as $r) {
            $events->push(['date' => $r->released_at ?? $r->created_at, 'label' => "Lab Report {$r->report_number} released", 'category' => 'report']);
        }
        foreach ($orders as $o) {
            $events->push(['date' => $o->created_at, 'label' => "Medicine order {$o->order_number} ({$o->status})", 'category' => 'order']);
        }

        return $events->sortByDesc('date')->take(8)->values();
    }
}
