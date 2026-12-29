<?php

namespace App\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\PatientProfile;
use App\Services\Tenant\TenantContext;
use Illuminate\View\View;

class ModuleDashboardController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function medicalStore(): View
    {
        return $this->renderModule(
            moduleKey: 'medical_store',
            title: 'Medical Store / Pharmacy Panel',
            phaseBadge: 'Phase 2 Roadmap Ready',
            description: 'Core foundation, drug license records, staff RBAC, and tenant-isolated storage are ready for pharmacy inventory, POS billing, batch/expiry tracking, and GST reports.',
            roadmapItems: [
                ['label' => 'Medicine Catalog & Salt Master', 'phase' => 'Phase 2'],
                ['label' => 'Batch, MRP & Expiry Alerts', 'phase' => 'Phase 2'],
                ['label' => 'GST POS Billing & Returns', 'phase' => 'Phase 2'],
                ['label' => 'Purchase Orders & Suppliers', 'phase' => 'Phase 2'],
                ['label' => 'Schedule H / H1 Register', 'phase' => 'Phase 2'],
                ['label' => 'Profit & Stock Valuation Reports', 'phase' => 'Phase 2'],
            ],
            accent: 'teal'
        );
    }

    public function clinic(): View
    {
        return $this->renderModule(
            moduleKey: 'clinic',
            title: 'Clinic / Doctor Panel',
            phaseBadge: 'Phase 3 Roadmap Ready',
            description: 'Tenant-isolated clinic workspace configured with practitioner roles, branch scheduling foundation, and DPDP-ready patient records.',
            roadmapItems: [
                ['label' => 'Appointment Queue & Tokens', 'phase' => 'Phase 3'],
                ['label' => 'Patient Consultation EMR', 'phase' => 'Phase 3'],
                ['label' => 'Digital Prescriptions (Rx)', 'phase' => 'Phase 3'],
                ['label' => 'Doctor Schedules & Leave', 'phase' => 'Phase 3'],
                ['label' => 'OPD Consultation Billing', 'phase' => 'Phase 3'],
                ['label' => 'Follow-up Reminders', 'phase' => 'Phase 3'],
            ],
            accent: 'sky'
        );
    }

    public function hospital(): View
    {
        return $this->renderModule(
            moduleKey: 'hospital',
            title: 'Hospital Management Panel',
            phaseBadge: 'Phase 4–5 Roadmap Ready',
            description: 'Multi-branch hospital foundation initialized with CEA compliance storage, role hierarchies, and subscription capacity controls.',
            roadmapItems: [
                ['label' => 'OPD & IPD Admission Desk', 'phase' => 'Phase 4'],
                ['label' => 'Wards, Rooms & Bed Matrix', 'phase' => 'Phase 4'],
                ['label' => 'OT & Nursing Station Charts', 'phase' => 'Phase 4'],
                ['label' => 'Discharge Summaries', 'phase' => 'Phase 5'],
                ['label' => 'TPA / Insurance Billing', 'phase' => 'Phase 5'],
                ['label' => 'Pharmacy & Lab Integration', 'phase' => 'Phase 5'],
            ],
            accent: 'indigo'
        );
    }

    public function pathology(): View
    {
        return $this->renderModule(
            moduleKey: 'pathology',
            title: 'Pathology / Diagnostic Lab Panel',
            phaseBadge: 'Phase 6 Roadmap Ready',
            description: 'Diagnostic laboratory foundation configured with NABL/CEA verification docs, pathologist RBAC, and isolated reporting architecture.',
            roadmapItems: [
                ['label' => 'Test Catalog & Packages', 'phase' => 'Phase 6'],
                ['label' => 'Sample Collection & Barcodes', 'phase' => 'Phase 6'],
                ['label' => 'Result Entry & Normal Ranges', 'phase' => 'Phase 6'],
                ['label' => 'Pathologist Sign-off Workflow', 'phase' => 'Phase 6'],
                ['label' => 'QR-Verified PDF Lab Reports', 'phase' => 'Phase 6'],
                ['label' => 'Home Collection Tracking', 'phase' => 'Phase 6'],
            ],
            accent: 'cyan'
        );
    }

    protected function renderModule(string $moduleKey, string $title, string $phaseBadge, string $description, array $roadmapItems, string $accent): View
    {
        $tenant = $this->tenantContext->get();

        return view('modules.foundation', [
            'tenant' => $tenant,
            'moduleKey' => $moduleKey,
            'title' => $title,
            'phaseBadge' => $phaseBadge,
            'description' => $description,
            'roadmapItems' => $roadmapItems,
            'accent' => $accent,
            'branchCount' => Branch::count(),
            'staffCount' => $tenant ? $tenant->users()->wherePivot('status', 'active')->count() : 0,
            'patientCount' => PatientProfile::count(),
        ]);
    }
}
