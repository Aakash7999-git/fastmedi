<?php

namespace App\Enums;

enum BusinessType: string
{
    case MEDICAL_STORE = 'medical_store';
    case CLINIC = 'clinic';
    case HOSPITAL = 'hospital';
    case PATHOLOGY_LAB = 'pathology_lab';

    public function label(): string
    {
        return match ($this) {
            self::MEDICAL_STORE => 'Medical Store / Pharmacy',
            self::CLINIC => 'Clinic / Individual Doctor',
            self::HOSPITAL => 'Hospital',
            self::PATHOLOGY_LAB => 'Pathology / Diagnostic Lab',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::MEDICAL_STORE => 'Medical Store',
            self::CLINIC => 'Clinic',
            self::HOSPITAL => 'Hospital',
            self::PATHOLOGY_LAB => 'Pathology Lab',
        };
    }

    public function codePrefix(): string
    {
        return match ($this) {
            self::MEDICAL_STORE => 'MED',
            self::CLINIC => 'CLN',
            self::HOSPITAL => 'HSP',
            self::PATHOLOGY_LAB => 'LAB',
        };
    }

    public function moduleRoute(): string
    {
        return match ($this) {
            self::MEDICAL_STORE => 'pharmacy.dashboard',
            self::CLINIC => 'clinic.dashboard',
            self::HOSPITAL => 'hospital.dashboard',
            self::PATHOLOGY_LAB => 'modules.pathology.dashboard',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::MEDICAL_STORE => 'bg-teal-50 text-teal-700 ring-teal-600/20',
            self::CLINIC => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::HOSPITAL => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::PATHOLOGY_LAB => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MEDICAL_STORE => 'Retail & wholesale pharmacies, medicine inventory, billing, and expiry tracking.',
            self::CLINIC => 'Solo practitioners, polyclinics, appointments, consultations, and prescriptions.',
            self::HOSPITAL => 'Multi-department hospitals, OPD/IPD coordination, wards, staff, and billing.',
            self::PATHOLOGY_LAB => 'Diagnostic centres, sample tracking, test catalogs, and lab reporting.',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
