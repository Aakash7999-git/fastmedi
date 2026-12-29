<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\DischargeSummary;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\HospitalProfile;
use App\Modules\Clinical\Models\PatientAdmission;
use App\Modules\Clinical\Models\PatientTransfer;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HospitalAdmissionService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    public function admit(array $data, User $actor): PatientAdmission
    {
        return DB::transaction(function () use ($data, $actor) {
            $tenantId = (int) $data['tenant_id'];
            $bed = HospitalBed::withoutGlobalScopes()->where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($data['bed_id']);

            if ($bed->status !== 'available') {
                throw ValidationException::withMessages([
                    'bed_id' => "Bed {$bed->bed_number} is currently {$bed->status} and cannot be allocated.",
                ]);
            }

            $profile = HospitalProfile::forTenant($tenantId);
            $lockedProfile = HospitalProfile::withoutGlobalScopes()->whereKey($profile->id)->lockForUpdate()->first();
            $admNo = $lockedProfile->admission_prefix.now()->format('ym').'-'.$lockedProfile->next_admission_number;
            $lockedProfile->increment('next_admission_number');

            $admission = PatientAdmission::create([
                'tenant_id' => $tenantId,
                'branch_id' => (int) $bed->branch_id,
                'patient_id' => (int) $data['patient_id'],
                'doctor_id' => (int) $data['doctor_id'],
                'department_id' => $data['department_id'] ?? $bed->ward?->department_id,
                'ward_id' => $bed->ward_id,
                'bed_id' => $bed->id,
                'admission_number' => $admNo,
                'admitted_at' => now(),
                'expected_discharge_date' => $data['expected_discharge_date'] ?? null,
                'status' => 'admitted',
                'admission_notes' => $data['admission_notes'] ?? null,
                'admitted_by' => $actor->id,
            ]);

            $bed->update(['status' => 'occupied']);

            $this->auditLog->log('hospital.patient_admitted', 'hospital_ipd', "Admitted patient #{$admission->patient_id} ({$admNo}) to bed {$bed->bed_number}.", $admission, null, null, $tenantId);

            return $admission->fresh(['patient', 'doctor', 'ward', 'bed']);
        });
    }

    public function transferBed(PatientAdmission $admission, HospitalBed $toBed, User $actor, ?string $reason = null): PatientTransfer
    {
        return DB::transaction(function () use ($admission, $toBed, $actor, $reason) {
            if ($admission->status === 'discharged') {
                throw ValidationException::withMessages(['status' => 'Discharged patients cannot be transferred.']);
            }
            if ((int) $admission->tenant_id !== (int) $toBed->tenant_id) {
                throw ValidationException::withMessages(['to_bed_id' => 'Cannot transfer across businesses.']);
            }

            $lockedTarget = HospitalBed::withoutGlobalScopes()->whereKey($toBed->id)->lockForUpdate()->firstOrFail();
            if ($lockedTarget->status !== 'available') {
                throw ValidationException::withMessages(['to_bed_id' => "Target bed {$lockedTarget->bed_number} is {$lockedTarget->status}."]);
            }

            $lockedSource = HospitalBed::withoutGlobalScopes()->whereKey($admission->bed_id)->lockForUpdate()->firstOrFail();
            $transfer = PatientTransfer::create([
                'tenant_id' => $admission->tenant_id,
                'admission_id' => $admission->id,
                'from_ward_id' => $admission->ward_id,
                'from_bed_id' => $admission->bed_id,
                'to_ward_id' => $lockedTarget->ward_id,
                'to_bed_id' => $lockedTarget->id,
                'reason' => $reason,
                'transferred_by' => $actor->id,
                'transferred_at' => now(),
            ]);

            $lockedSource->update(['status' => 'available']);
            $lockedTarget->update(['status' => 'occupied']);
            $admission->update([
                'ward_id' => $lockedTarget->ward_id,
                'bed_id' => $lockedTarget->id,
                'status' => 'transferred',
            ]);

            $this->auditLog->log('hospital.bed_transferred', 'hospital_ipd', "Transferred {$admission->admission_number} from {$lockedSource->bed_number} to {$lockedTarget->bed_number}.", $admission, null, null, (int) $admission->tenant_id);

            return $transfer;
        });
    }

    public function discharge(PatientAdmission $admission, array $summaryData, User $actor): DischargeSummary
    {
        return DB::transaction(function () use ($admission, $summaryData, $actor) {
            if ($admission->status === 'discharged') {
                throw ValidationException::withMessages(['status' => 'Patient is already discharged.']);
            }

            $summary = DischargeSummary::create([
                'tenant_id' => $admission->tenant_id,
                'admission_id' => $admission->id,
                'final_diagnosis' => $summaryData['final_diagnosis'],
                'treatment_summary' => $summaryData['treatment_summary'],
                'discharge_medications' => $summaryData['discharge_medications'] ?? null,
                'follow_up_instructions' => $summaryData['follow_up_instructions'] ?? null,
                'condition_at_discharge' => $summaryData['condition_at_discharge'] ?? 'Stable',
                'prepared_by' => $actor->id,
                'discharged_at' => now(),
            ]);

            HospitalBed::withoutGlobalScopes()->whereKey($admission->bed_id)->update(['status' => 'available']);
            $admission->update(['status' => 'discharged', 'discharged_at' => now()]);

            $this->auditLog->log('hospital.patient_discharged', 'hospital_ipd', "Discharged {$admission->admission_number}.", $admission, null, null, (int) $admission->tenant_id);

            return $summary;
        });
    }
}
