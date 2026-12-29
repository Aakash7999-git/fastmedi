<?php

namespace App\Services\Onboarding;

use App\Enums\BusinessType;

/**
 * Business-type specific licensing & verification requirements.
 * Ensures Medical Stores, Clinics, Hospitals, and Pathology Labs do not share identical requirements.
 */
class BusinessRequirementService
{
    /**
     * @return array<int, array{key: string, label: string, required: bool, placeholder: string, help: string}>
     */
    public function licenseFieldsFor(BusinessType $type): array
    {
        return match ($type) {
            BusinessType::MEDICAL_STORE => [
                [
                    'key' => 'drug_license_number',
                    'label' => 'Drug License Number (Form 20 / 21)',
                    'required' => true,
                    'placeholder' => 'e.g. DL-MH-2026-12345',
                    'help' => 'Mandatory retail/wholesale drug license issued by State Drug Control.',
                ],
                [
                    'key' => 'pharmacist_reg_number',
                    'label' => 'Registered Pharmacist Reg. No.',
                    'required' => true,
                    'placeholder' => 'e.g. PCI-88721',
                    'help' => 'State Pharmacy Council registration number of supervising pharmacist.',
                ],
                [
                    'key' => 'gstin_applicable',
                    'label' => 'FSSAI / Additional License (Optional)',
                    'required' => false,
                    'placeholder' => 'Optional nutraceutical/food license',
                    'help' => 'Required only if retailing baby food, supplements, or nutraceuticals.',
                ],
            ],
            BusinessType::CLINIC => [
                [
                    'key' => 'clinical_establishment_reg',
                    'label' => 'Clinical Establishment / Clinic Reg. No.',
                    'required' => true,
                    'placeholder' => 'e.g. CEA-KA-2026-4410',
                    'help' => 'State Clinical Establishment registration or municipal health license.',
                ],
                [
                    'key' => 'doctor_reg_number',
                    'label' => 'Primary Doctor Registration No.',
                    'required' => true,
                    'placeholder' => 'e.g. NMC/SMC-45678',
                    'help' => 'NMC or State Medical Council registration number.',
                ],
                [
                    'key' => 'specialization',
                    'label' => 'Primary Specialty',
                    'required' => false,
                    'placeholder' => 'e.g. General Medicine, Pediatrics',
                    'help' => 'Used for future Phase 3 consultation templates.',
                ],
            ],
            BusinessType::HOSPITAL => [
                [
                    'key' => 'hospital_license_number',
                    'label' => 'Clinical Establishment Act License',
                    'required' => true,
                    'placeholder' => 'e.g. HOSP-CEA-2026-990',
                    'help' => 'Mandatory hospital registration under State/Central CEA.',
                ],
                [
                    'key' => 'bmw_authorization',
                    'label' => 'Bio-Medical Waste Authorization No.',
                    'required' => true,
                    'placeholder' => 'e.g. SPCB-BMW-2026-221',
                    'help' => 'Issued by State Pollution Control Board.',
                ],
                [
                    'key' => 'bed_capacity',
                    'label' => 'Total Bed Capacity',
                    'required' => true,
                    'placeholder' => 'e.g. 50',
                    'help' => 'Helps tailor OPD/IPD plans and capacity limits.',
                ],
                [
                    'key' => 'nabh_number',
                    'label' => 'NABH Accreditation (Optional)',
                    'required' => false,
                    'placeholder' => 'e.g. H-2026-0091',
                    'help' => 'Optional quality accreditation reference.',
                ],
            ],
            BusinessType::PATHOLOGY_LAB => [
                [
                    'key' => 'lab_license_number',
                    'label' => 'Diagnostic Lab / CEA License No.',
                    'required' => true,
                    'placeholder' => 'e.g. LAB-CEA-2026-312',
                    'help' => 'State health or Clinical Establishment license for diagnostic lab.',
                ],
                [
                    'key' => 'pathologist_reg_number',
                    'label' => 'Chief Pathologist Reg. No.',
                    'required' => true,
                    'placeholder' => 'e.g. SMC-PATH-9012',
                    'help' => 'Medical Council registration number of signing pathologist.',
                ],
                [
                    'key' => 'nabl_number',
                    'label' => 'NABL Accreditation No. (Optional)',
                    'required' => false,
                    'placeholder' => 'e.g. MC-1234',
                    'help' => 'Optional ISO 15189 / NABL certificate reference.',
                ],
            ],
        };
    }

    /**
     * @return array<int, array{type: string, label: string, required: bool}>
     */
    public function documentChecklistFor(BusinessType $type): array
    {
        return match ($type) {
            BusinessType::MEDICAL_STORE => [
                ['type' => 'drug_license', 'label' => 'Drug License (Form 20/21)', 'required' => true],
                ['type' => 'pharmacist_certificate', 'label' => 'Pharmacist Registration Certificate', 'required' => true],
                ['type' => 'gst_certificate', 'label' => 'GST Certificate (if applicable)', 'required' => false],
                ['type' => 'id_proof', 'label' => 'Owner Identity Proof (PAN/Aadhaar)', 'required' => true],
            ],
            BusinessType::CLINIC => [
                ['type' => 'clinical_establishment', 'label' => 'Clinic Registration Certificate', 'required' => true],
                ['type' => 'doctor_registration', 'label' => 'Doctor Council Registration Proof', 'required' => true],
                ['type' => 'id_proof', 'label' => 'Owner Identity Proof', 'required' => true],
            ],
            BusinessType::HOSPITAL => [
                ['type' => 'hospital_cea', 'label' => 'Hospital Clinical Establishment License', 'required' => true],
                ['type' => 'bmw_certificate', 'label' => 'Bio-Medical Waste Authorization', 'required' => true],
                ['type' => 'fire_noc', 'label' => 'Fire Safety NOC', 'required' => true],
                ['type' => 'nabh_certificate', 'label' => 'NABH Accreditation (Optional)', 'required' => false],
                ['type' => 'gst_certificate', 'label' => 'GST / Trust Registration Certificate', 'required' => false],
            ],
            BusinessType::PATHOLOGY_LAB => [
                ['type' => 'lab_license', 'label' => 'Diagnostic Lab Registration License', 'required' => true],
                ['type' => 'pathologist_registration', 'label' => 'Pathologist Registration Certificate', 'required' => true],
                ['type' => 'nabl_certificate', 'label' => 'NABL Certificate (Optional)', 'required' => false],
                ['type' => 'bmw_certificate', 'label' => 'Bio-Medical Waste Tie-up Certificate', 'required' => false],
            ],
        };
    }

    public function allSchemas(): array
    {
        $schemas = [];
        foreach (BusinessType::cases() as $type) {
            $schemas[$type->value] = [
                'label' => $type->label(),
                'fields' => $this->licenseFieldsFor($type),
                'documents' => $this->documentChecklistFor($type),
            ];
        }

        return $schemas;
    }
}
