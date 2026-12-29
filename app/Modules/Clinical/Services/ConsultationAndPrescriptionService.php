<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\ClinicProfile;
use App\Modules\Clinical\Models\Consultation;
use App\Modules\Clinical\Models\FollowUpRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientVital;
use App\Modules\Clinical\Models\Prescription;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationAndPrescriptionService
{
    public function __construct(
        protected AppointmentService $appointments,
        protected AuditLogService $auditLog,
    ) {}

    public function recordVitals(array $data, User $actor): PatientVital
    {
        $vital = PatientVital::create([
            'tenant_id' => $data['tenant_id'],
            'branch_id' => $data['branch_id'] ?? null,
            'patient_id' => $data['patient_id'],
            'consultation_id' => $data['consultation_id'] ?? null,
            'admission_id' => $data['admission_id'] ?? null,
            'blood_pressure' => $data['blood_pressure'] ?? null,
            'heart_rate' => $data['heart_rate'] ?? null,
            'temperature_c' => $data['temperature_c'] ?? null,
            'respiratory_rate' => $data['respiratory_rate'] ?? null,
            'spo2' => $data['spo2'] ?? null,
            'height_cm' => $data['height_cm'] ?? null,
            'weight_kg' => $data['weight_kg'] ?? null,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $actor->id,
            'recorded_at' => now(),
        ]);

        $this->auditLog->log('emr.vitals_recorded', 'clinical_emr', "Recorded vitals for patient #{$data['patient_id']}.", $vital, null, null, (int) $data['tenant_id']);

        return $vital;
    }

    public function saveConsultation(Consultation $consultation, array $data, User $actor, bool $complete = false): Consultation
    {
        return DB::transaction(function () use ($consultation, $data, $actor, $complete) {
            $consultation->update([
                'symptoms' => $data['symptoms'] ?? $consultation->symptoms,
                'clinical_observations' => $data['clinical_observations'] ?? $consultation->clinical_observations,
                'diagnosis_summary' => $data['diagnosis_summary'] ?? $consultation->diagnosis_summary,
                'treatment_plan' => $data['treatment_plan'] ?? $consultation->treatment_plan,
                'investigations_recommended' => $data['investigations_recommended'] ?? $consultation->investigations_recommended,
                'follow_up_date' => $data['follow_up_date'] ?? $consultation->follow_up_date,
                'follow_up_notes' => $data['follow_up_notes'] ?? $consultation->follow_up_notes,
                'version' => ((int) ($consultation->version ?: 1)) + 1,
                'status' => $complete ? 'completed' : $consultation->status,
                'completed_at' => $complete ? now() : $consultation->completed_at,
            ]);

            if (! empty($data['diagnosis_summary'])) {
                $consultation->diagnoses()->create([
                    'tenant_id' => $consultation->tenant_id,
                    'patient_id' => $consultation->patient_id,
                    'icd_code' => $data['icd_code'] ?? null,
                    'label' => mb_substr($data['diagnosis_summary'], 0, 200),
                ]);
            }

            if (! empty($data['follow_up_date'])) {
                FollowUpRecord::create([
                    'tenant_id' => $consultation->tenant_id,
                    'patient_id' => $consultation->patient_id,
                    'doctor_id' => $consultation->doctor_id,
                    'consultation_id' => $consultation->id,
                    'due_date' => $data['follow_up_date'],
                    'status' => 'pending',
                    'notes' => $data['follow_up_notes'] ?? null,
                ]);
            }

            if ($complete && $consultation->appointment) {
                $this->appointments->transition($consultation->appointment, 'completed', $actor, 'Consultation completed.');
            }

            $this->auditLog->log('emr.consultation_updated', 'clinical_emr', "Updated consultation #{$consultation->id} (v{$consultation->version}).", $consultation, null, ['status' => $consultation->status], (int) $consultation->tenant_id);

            return $consultation->fresh(['diagnoses', 'patient', 'doctor']);
        });
    }

    public function createPrescription(array $header, array $items, User $actor, bool $finalize = false): Prescription
    {
        if ($finalize && ! ($actor->is_super_admin || $actor->isBusinessOwner((int) $header['tenant_id']) || $actor->hasRole('doctor', (int) $header['tenant_id']))) {
            throw ValidationException::withMessages([
                'status' => 'Only an authorized doctor or clinic owner may finalize a prescription.',
            ]);
        }

        return DB::transaction(function () use ($header, $items, $actor, $finalize) {
            $tenantId = (int) $header['tenant_id'];
            $profile = ClinicProfile::forTenant($tenantId);
            $lockedProfile = ClinicProfile::withoutGlobalScopes()->whereKey($profile->id)->lockForUpdate()->first();

            $rxNumber = $lockedProfile->prescription_prefix.now()->format('ym').'-'.$lockedProfile->next_prescription_number;
            $lockedProfile->increment('next_prescription_number');

            $prescription = Prescription::create([
                'tenant_id' => $tenantId,
                'branch_id' => (int) $header['branch_id'],
                'consultation_id' => $header['consultation_id'] ?? null,
                'doctor_id' => (int) $header['doctor_id'],
                'patient_id' => (int) $header['patient_id'],
                'prescription_number' => $rxNumber,
                'prescription_date' => $header['prescription_date'] ?? now()->toDateString(),
                'diagnosis' => $header['diagnosis'] ?? null,
                'investigations' => $header['investigations'] ?? null,
                'advice' => $header['advice'] ?? null,
                'follow_up_date' => $header['follow_up_date'] ?? null,
                'status' => $finalize ? 'finalized' : 'draft',
                'authorized_at' => $finalize ? now() : null,
                'authorized_by' => $finalize ? $actor->id : null,
            ]);

            foreach ($items as $row) {
                if (empty(trim((string) ($row['medicine_name'] ?? '')))) {
                    continue;
                }
                $prescription->items()->create([
                    'medicine_id' => $row['medicine_id'] ?? null,
                    'medicine_name' => trim($row['medicine_name']),
                    'generic_name' => $row['generic_name'] ?? null,
                    'strength' => $row['strength'] ?? null,
                    'dosage' => $row['dosage'] ?? '1-0-1',
                    'frequency' => $row['frequency'] ?? 'Twice daily',
                    'duration' => $row['duration'] ?? '5 days',
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'route' => $row['route'] ?? 'Oral',
                    'food_instruction' => $row['food_instruction'] ?? 'After Food',
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            $this->auditLog->log(
                $finalize ? 'prescription.finalized' : 'prescription.created',
                'clinical_prescriptions',
                "Prescription {$rxNumber} created ({$prescription->status}).",
                $prescription,
                null,
                ['patient_id' => $prescription->patient_id, 'status' => $prescription->status],
                $tenantId
            );

            return $prescription->fresh(['items', 'doctor', 'patient']);
        });
    }

    public function generateUniquePatientCode(int $tenantId): string
    {
        $seq = Patient::withoutGlobalScopes()->where('tenant_id', $tenantId)->withTrashed()->count() + 1;

        do {
            $code = 'PAT-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $seq++;
        } while (Patient::withoutGlobalScopes()->where('tenant_id', $tenantId)->withTrashed()->where('patient_code', $code)->exists());

        return $code;
    }
}
