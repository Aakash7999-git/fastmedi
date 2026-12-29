<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\PatientProfile;
use App\Models\Pharmacy\Medicine;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\PatientPortal\Models\PatientAddress;
use App\Modules\PatientPortal\Models\PatientDependent;
use App\Modules\PatientPortal\Models\PatientOnlineOrder;
use App\Modules\PatientPortal\Models\PatientOnlineOrderItem;
use App\Modules\PatientPortal\Models\PatientPortalPreference;
use App\Modules\PatientPortal\Models\PatientSupportMessage;
use App\Modules\PatientPortal\Models\PatientSupportTicket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PatientPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $demoPassword = env('SEED_DEMO_PASSWORD', 'Demo@12345');

        $patientUser = User::firstOrCreate(
            ['email' => 'patient@demo.fastmedi.local'],
            [
                'name' => 'Ananya Krishnan',
                'mobile' => '9845001122',
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
                'password' => Hash::make($demoPassword),
                'user_type' => 'patient',
                'is_active' => true,
                'dpdp_consent_at' => now(),
                'dpdp_consent_version' => config('fastmedi.dpdp_policy_version', '2026.1'),
            ]
        );

        $patientRole = Role::where('slug', 'patient')->whereNull('tenant_id')->first();
        if ($patientRole) {
            DB::table('user_roles')->updateOrInsert(
                ['tenant_id' => null, 'user_id' => $patientUser->id, 'role_id' => $patientRole->id],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        PatientPortalPreference::forUser($patientUser->id)->update([
            'preferred_language' => 'en',
            'email_notifications' => true,
            'sms_notifications' => true,
            'whatsapp_notifications' => false,
            'appointment_reminders' => true,
            'report_alerts' => true,
            'order_updates' => true,
        ]);

        if (! PatientAddress::where('user_id', $patientUser->id)->exists()) {
            PatientAddress::create([
                'user_id' => $patientUser->id,
                'label' => 'Home',
                'address_line' => '42 Indiranagar 100 Feet Road, Near Metro Station',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pin_code' => '560038',
                'is_default' => true,
            ]);
        }

        if (! PatientDependent::where('guardian_user_id', $patientUser->id)->exists()) {
            PatientDependent::create([
                'guardian_user_id' => $patientUser->id,
                'full_name' => 'Aarav Krishnan',
                'relationship' => 'Child',
                'date_of_birth' => now()->subYears(6)->toDateString(),
                'gender' => 'Male',
                'blood_group' => 'B+',
                'authorization_confirmed' => true,
                'authorized_at' => now(),
                'is_active' => true,
            ]);
        }

        // Link demo patient account to Clinic patient (FM-CLN-0001 / Ananya Krishnan)
        $clinic = Tenant::where('code', 'FM-CLN-0001')->first();
        if ($clinic) {
            $clinicBranch = Branch::withoutGlobalScopes()->where('tenant_id', $clinic->id)->first();
            $clinicPatient = Patient::withoutGlobalScopes()
                ->where('tenant_id', $clinic->id)
                ->where('patient_code', 'PAT-00001')
                ->first();

            if ($clinicPatient) {
                $clinicProfile = PatientProfile::withoutGlobalScopes()->firstOrCreate(
                    ['tenant_id' => $clinic->id, 'user_id' => $patientUser->id],
                    [
                        'branch_id' => $clinicBranch?->id,
                        'uhid' => 'UHID-CLN-0001',
                        'full_name' => $clinicPatient->full_name,
                        'mobile' => $clinicPatient->mobile,
                        'email' => $patientUser->email,
                        'gender' => $clinicPatient->gender,
                        'date_of_birth' => $clinicPatient->date_of_birth,
                        'blood_group' => $clinicPatient->blood_group,
                        'dpdp_consent_given' => true,
                        'dpdp_consent_at' => now(),
                        'is_active' => true,
                    ]
                );
                $clinicPatient->update(['patient_profile_id' => $clinicProfile->id]);
            }
        }

        // Link demo patient account to Active Pathology Lab patient (FM-LAB-0002 / Sneha Deshpande)
        $lab = Tenant::where('code', 'FM-LAB-0002')->first();
        if ($lab) {
            $labBranch = Branch::withoutGlobalScopes()->where('tenant_id', $lab->id)->first();
            $labPatient = Patient::withoutGlobalScopes()
                ->where('tenant_id', $lab->id)
                ->where('patient_code', 'PAT-00001')
                ->first();

            if ($labPatient) {
                $labProfile = PatientProfile::withoutGlobalScopes()->firstOrCreate(
                    ['tenant_id' => $lab->id, 'user_id' => $patientUser->id],
                    [
                        'branch_id' => $labBranch?->id,
                        'uhid' => 'UHID-LAB-0002',
                        'full_name' => $labPatient->full_name,
                        'mobile' => $labPatient->mobile,
                        'email' => $patientUser->email,
                        'gender' => $labPatient->gender,
                        'date_of_birth' => $labPatient->date_of_birth,
                        'dpdp_consent_given' => true,
                        'dpdp_consent_at' => now(),
                        'is_active' => true,
                    ]
                );
                $labPatient->update(['patient_profile_id' => $labProfile->id]);
            }
        }

        // Seed one sample OTC medicine order at active pharmacy (FM-MED-0001)
        $pharmacy = Tenant::where('code', 'FM-MED-0001')->first();
        if ($pharmacy && ! PatientOnlineOrder::where('user_id', $patientUser->id)->exists()) {
            $phBranch = Branch::withoutGlobalScopes()->where('tenant_id', $pharmacy->id)->first();
            $otcMed = Medicine::withoutGlobalScopes()
                ->where('tenant_id', $pharmacy->id)
                ->where('prescription_category', 'OTC')
                ->where('is_active', true)
                ->first();

            if ($otcMed) {
                $qty = 2;
                $unitPrice = (float) $otcMed->selling_price;
                $subtotal = round($qty * $unitPrice, 2);
                $tax = round($subtotal * ((float) $otcMed->gst_rate / 100), 2);
                $delivery = 40.00;
                $grandTotal = round($subtotal + $tax + $delivery, 2);

                $order = PatientOnlineOrder::create([
                    'order_number' => 'ORD-DEMO-0001',
                    'user_id' => $patientUser->id,
                    'tenant_id' => $pharmacy->id,
                    'branch_id' => $phBranch?->id,
                    'fulfillment_type' => 'delivery',
                    'delivery_address' => '42 Indiranagar 100 Feet Road, Bengaluru, Karnataka - 560038',
                    'requires_prescription' => false,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'delivery_charge' => $delivery,
                    'grand_total' => $grandTotal,
                    'payment_method' => 'upi',
                    'payment_status' => 'pending',
                    'status' => 'accepted',
                    'notes' => 'Demo OTC order awaiting packing.',
                ]);

                PatientOnlineOrderItem::create([
                    'order_id' => $order->id,
                    'medicine_id' => $otcMed->id,
                    'medicine_name' => $otcMed->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'gst_rate' => (float) $otcMed->gst_rate,
                    'tax_amount' => $tax,
                    'line_total' => round($subtotal + $tax, 2),
                    'is_restricted' => false,
                ]);
            }
        }

        // Seed one sample support ticket with message
        if (! PatientSupportTicket::where('user_id', $patientUser->id)->exists()) {
            $ticket = PatientSupportTicket::create([
                'ticket_number' => 'SUP-DEMO-0001',
                'user_id' => $patientUser->id,
                'category' => 'laboratory_report',
                'subject' => 'Question regarding fasting guidelines before repeat HbA1c',
                'priority' => 'normal',
                'status' => 'open',
            ]);

            PatientSupportMessage::create([
                'ticket_id' => $ticket->id,
                'sender_user_id' => $patientUser->id,
                'message' => 'Hello team, could you confirm whether fasting is required before booking a follow-up HbA1c test?',
            ]);
        }
    }
}
