<?php

namespace Database\Seeders;

use App\Modules\Clinical\Models\ClinicProfile;
use App\Modules\Clinical\Models\ClinicalService;
use App\Modules\Clinical\Models\Department;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\DoctorSchedule;
use App\Modules\Clinical\Models\HospitalBed;
use App\Modules\Clinical\Models\HospitalProfile;
use App\Modules\Clinical\Models\HospitalWard;
use App\Modules\Clinical\Models\NursingNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Services\AppointmentService;
use App\Modules\Clinical\Services\ClinicalBillingService;
use App\Modules\Clinical\Services\ConsultationAndPrescriptionService;
use App\Modules\Clinical\Services\HospitalAdmissionService;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClinicalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $apptService = app(AppointmentService::class);
        $clinicalService = app(ConsultationAndPrescriptionService::class);
        $billingService = app(ClinicalBillingService::class);
        $ipdService = app(HospitalAdmissionService::class);
        $demoPassword = env('SEED_DEMO_PASSWORD', 'Demo@12345');

        // 1. Seed Clinic (FM-CLN-0001)
        $clinic = Tenant::where('code', 'FM-CLN-0001')->first();
        if ($clinic && ! Doctor::withoutGlobalScopes()->where('tenant_id', $clinic->id)->exists()) {
            $branch = Branch::withoutGlobalScopes()->where('tenant_id', $clinic->id)->first();
            $owner = User::find($clinic->owner_user_id);

            ClinicProfile::forTenant($clinic->id)->update([
                'registration_number' => 'CEA-KA-2026-1091',
                'medical_council' => 'Karnataka Medical Council',
            ]);

            $dept = Department::create(['tenant_id' => $clinic->id, 'branch_id' => $branch->id, 'name' => 'General Medicine', 'code' => 'GEN', 'head_name' => 'Dr. Priya Nair']);
            $doctor = Doctor::create([
                'tenant_id' => $clinic->id,
                'branch_id' => $branch->id,
                'department_id' => $dept->id,
                'name' => 'Priya Nair',
                'qualifications' => 'MBBS, MD (General Medicine)',
                'specialization' => 'General Physician',
                'registration_number' => 'KMC-55210',
                'registration_council' => 'Karnataka Medical Council',
                'experience_years' => 11,
                'consultation_fee' => 600,
                'follow_up_fee' => 300,
                'slot_duration_minutes' => 15,
            ]);

            for ($day = 1; $day <= 6; $day++) {
                DoctorSchedule::create([
                    'tenant_id' => $clinic->id,
                    'doctor_id' => $doctor->id,
                    'branch_id' => $branch->id,
                    'day_of_week' => $day,
                    'start_time' => '09:00',
                    'end_time' => '17:00',
                    'slot_duration_minutes' => 15,
                ]);
            }

            ClinicalService::create(['tenant_id' => $clinic->id, 'category' => 'consultation', 'name' => 'General Consultation', 'default_fee' => 600]);
            ClinicalService::create(['tenant_id' => $clinic->id, 'category' => 'registration', 'name' => 'New Patient Registration', 'default_fee' => 100]);

            $patient = Patient::create([
                'tenant_id' => $clinic->id,
                'branch_id' => $branch->id,
                'patient_code' => 'PAT-00001',
                'full_name' => 'Ananya Krishnan',
                'date_of_birth' => '1992-04-15',
                'gender' => 'Female',
                'mobile' => '9845001122',
                'blood_group' => 'B+',
                'dpdp_consent' => true,
                'dpdp_consent_at' => now(),
            ]);

            PatientAllergy::create([
                'tenant_id' => $clinic->id,
                'patient_id' => $patient->id,
                'allergen' => 'Penicillin',
                'severity' => 'severe',
                'reaction' => 'Skin rash / urticaria',
                'recorded_by' => $owner->id,
            ]);

            $clinicalService->recordVitals([
                'tenant_id' => $clinic->id, 'branch_id' => $branch->id, 'patient_id' => $patient->id,
                'blood_pressure' => '118/78', 'heart_rate' => 76, 'temperature_c' => 36.8,
                'spo2' => 99, 'height_cm' => 164, 'weight_kg' => 60,
            ], $owner);

            $appt = $apptService->book([
                'tenant_id' => $clinic->id,
                'branch_id' => $branch->id,
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'appointment_date' => now()->toDateString(),
                'slot_start' => '10:00',
                'type' => 'walk_in',
                'chief_complaint' => 'Seasonal fever and fatigue',
            ], $owner);

            $clinicalService->createPrescription([
                'tenant_id' => $clinic->id,
                'branch_id' => $branch->id,
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'diagnosis' => 'Acute viral fever',
                'advice' => 'Hydration and rest for 3 days.',
                'follow_up_date' => now()->addDays(4)->toDateString(),
            ], [
                ['medicine_name' => 'Paracetamol 650mg', 'dosage' => '1-0-1', 'duration' => '3 days', 'quantity' => 6, 'food_instruction' => 'After Food'],
            ], $owner, true);

            $billingService->createInvoice([
                'tenant_id' => $clinic->id,
                'branch_id' => $branch->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'appointment_id' => $appt->id,
                'paid_amount' => 700,
                'payment_method' => 'upi',
            ], [
                ['category' => 'registration', 'description' => 'Registration Fee', 'quantity' => 1, 'unit_price' => 100],
                ['category' => 'consultation', 'description' => 'General Consultation - Dr. Priya Nair', 'quantity' => 1, 'unit_price' => 600],
            ], $owner);
        }

        // 2. Seed Hospital (FM-HSP-0001)
        $hospital = Tenant::where('code', 'FM-HSP-0001')->first();
        if ($hospital && ! Department::withoutGlobalScopes()->where('tenant_id', $hospital->id)->exists()) {
            $branch = Branch::withoutGlobalScopes()->where('tenant_id', $hospital->id)->first();
            $owner = User::find($hospital->owner_user_id);

            HospitalProfile::forTenant($hospital->id)->update([
                'cea_license_number' => 'HOSP-CEA-RJ-908',
                'total_bed_capacity' => 12,
            ]);

            $nurse = User::firstOrCreate(
                ['email' => 'nurse@demo.fastmedi.local'],
                ['name' => 'Meera Rathore', 'email_verified_at' => now(), 'password' => Hash::make($demoPassword), 'user_type' => 'staff', 'is_active' => true]
            );
            $hospital->users()->syncWithoutDetaching([
                $nurse->id => ['branch_id' => $branch->id, 'is_owner' => false, 'is_primary' => true, 'status' => 'active', 'designation' => 'Staff Nurse', 'joined_at' => now()->toDateString()],
            ]);
            $nurseRole = Role::where('slug', 'nurse')->whereNull('tenant_id')->first();
            if ($nurseRole) {
                DB::table('user_roles')->updateOrInsert(
                    ['tenant_id' => $hospital->id, 'user_id' => $nurse->id, 'role_id' => $nurseRole->id],
                    ['assigned_by' => $owner->id, 'created_at' => now(), 'updated_at' => now()]
                );
            }

            $dept = Department::create(['tenant_id' => $hospital->id, 'branch_id' => $branch->id, 'name' => 'Internal Medicine', 'code' => 'IM', 'head_name' => 'Dr. Vikram Mehta']);
            $doctor = Doctor::create([
                'tenant_id' => $hospital->id, 'branch_id' => $branch->id, 'department_id' => $dept->id,
                'name' => 'Vikram Mehta', 'qualifications' => 'MBBS, MD', 'specialization' => 'Internal Medicine',
                'registration_number' => 'RMC-77102', 'consultation_fee' => 800, 'slot_duration_minutes' => 20,
            ]);

            $ward = HospitalWard::create([
                'tenant_id' => $hospital->id, 'branch_id' => $branch->id, 'department_id' => $dept->id,
                'name' => 'General Ward A', 'code' => 'GWA', 'ward_type' => 'general', 'daily_charge' => 1800,
            ]);

            $beds = [];
            for ($i = 1; $i <= 6; $i++) {
                $beds[] = HospitalBed::create([
                    'tenant_id' => $hospital->id, 'branch_id' => $branch->id, 'ward_id' => $ward->id,
                    'bed_number' => 'GWA-0'.$i, 'daily_charge' => 1800, 'status' => 'available',
                ]);
            }

            $patient = Patient::create([
                'tenant_id' => $hospital->id, 'branch_id' => $branch->id,
                'patient_code' => 'PAT-00001', 'full_name' => 'Mahesh Sharma',
                'date_of_birth' => '1978-08-12', 'gender' => 'Male', 'mobile' => '9414002233',
                'blood_group' => 'O+', 'dpdp_consent' => true, 'dpdp_consent_at' => now(),
            ]);

            $admission = $ipdService->admit([
                'tenant_id' => $hospital->id, 'patient_id' => $patient->id,
                'doctor_id' => $doctor->id, 'bed_id' => $beds[0]->id,
                'admission_notes' => 'Observation for hypertension management.',
            ], $owner);

            NursingNote::create([
                'tenant_id' => $hospital->id, 'admission_id' => $admission->id,
                'nurse_user_id' => $nurse->id, 'shift' => 'morning',
                'note' => 'Patient comfortable, vitals stable at admission.', 'is_handover' => true,
            ]);
        }
    }
}
