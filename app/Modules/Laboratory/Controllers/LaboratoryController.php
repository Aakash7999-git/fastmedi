<?php

namespace App\Modules\Laboratory\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Laboratory\Models\LaboratoryEquipment;
use App\Modules\Laboratory\Models\LaboratoryHomeCollection;
use App\Modules\Laboratory\Models\LaboratoryInventoryItem;
use App\Modules\Laboratory\Models\LaboratoryInventoryTransaction;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryProfile;
use App\Modules\Laboratory\Models\LaboratoryQualityControl;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratorySample;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Models\LaboratoryTestPackage;
use App\Modules\Laboratory\Models\LaboratoryTestParameter;
use App\Modules\Laboratory\Services\LaboratoryWorkflowService;
use App\Services\Pharmacy\BarcodeService;
use App\Services\Pharmacy\CsvExportService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaboratoryController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected LaboratoryWorkflowService $workflow,
        protected BarcodeService $barcodes,
    ) {}

    public function dashboard(Request $request): View
    {
        $tenant = $this->tenantContext->get();
        $from = $request->query('from', now()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $ordersInPeriod = LaboratoryOrder::whereDate('order_date', '>=', $from)->whereDate('order_date', '<=', $to);
        $revenue = (float) (clone $ordersInPeriod)->sum('grand_total');
        $pendingDue = (float) ClinicInvoice::sum('due_amount');

        $kpis = [
            'patients' => Patient::count(),
            'today_bookings' => (clone $ordersInPeriod)->count(),
            'samples_pending' => LaboratorySample::where('status', 'collection_pending')->count(),
            'samples_collected' => LaboratorySample::where('status', 'collected')->count(),
            'samples_processing' => LaboratorySample::where('status', 'processing')->count(),
            'pending_approvals' => LaboratoryReport::where('status', 'pending_approval')->count(),
            'reports_released' => LaboratoryReport::where('status', 'released')->count(),
            'critical_alerts' => LaboratoryOrder::where('has_critical_result', true)->count(),
            'home_collections' => LaboratoryHomeCollection::whereNotIn('status', ['collected', 'cancelled'])->count(),
            'revenue' => round($revenue, 2),
            'pending_payments' => round($pendingDue, 2),
        ];

        $sampleBreakdown = LaboratorySample::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->pluck('total', 'status')->all();

        $monthLabels = [];
        $volumeTrend = [];
        $revenueTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $s = now()->subMonths($i)->startOfMonth()->toDateString();
            $e = now()->subMonths($i)->endOfMonth()->toDateString();
            $monthLabels[] = now()->subMonths($i)->format('M Y');
            $volumeTrend[] = LaboratoryOrder::whereDate('order_date', '>=', $s)->whereDate('order_date', '<=', $e)->count();
            $revenueTrend[] = (float) LaboratoryOrder::whereDate('order_date', '>=', $s)->whereDate('order_date', '<=', $e)->sum('grand_total');
        }

        $recentOrders = LaboratoryOrder::with(['patient', 'samples', 'report'])->latest()->take(8)->get();

        return view('modules.laboratory.dashboard', compact('tenant', 'kpis', 'sampleBreakdown', 'monthLabels', 'volumeTrend', 'revenueTrend', 'recentOrders', 'from', 'to'));
    }

    public function catalogue(): View
    {
        $tests = LaboratoryTest::with('parameters')->orderBy('category')->orderBy('name')->get();
        $packages = LaboratoryTestPackage::with('tests')->orderBy('name')->get();

        return view('modules.laboratory.catalogue', compact('tests', 'packages'));
    }

    public function storeTest(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'sample_type' => ['required', 'string', 'max:60'],
            'container_type' => ['required', 'string', 'max:60'],
            'turnaround_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'price' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'param_name' => ['nullable', 'string', 'max:150'],
            'param_unit' => ['nullable', 'string', 'max:40'],
            'ref_min' => ['nullable', 'numeric'],
            'ref_max' => ['nullable', 'numeric'],
            'critical_low' => ['nullable', 'numeric'],
            'critical_high' => ['nullable', 'numeric'],
        ]);

        $test = LaboratoryTest::create([
            'tenant_id' => $tenant->id,
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'category' => $data['category'],
            'sample_type' => $data['sample_type'],
            'container_type' => $data['container_type'],
            'turnaround_hours' => $data['turnaround_hours'],
            'price' => $data['price'],
            'tax_rate' => $data['tax_rate'] ?? 0,
        ]);

        if (! empty($data['param_name'])) {
            LaboratoryTestParameter::create([
                'tenant_id' => $tenant->id,
                'test_id' => $test->id,
                'name' => $data['param_name'],
                'unit' => $data['param_unit'] ?? null,
                'ref_min' => $data['ref_min'] ?? null,
                'ref_max' => $data['ref_max'] ?? null,
                'critical_low' => $data['critical_low'] ?? null,
                'critical_high' => $data['critical_high'] ?? null,
                'sort_order' => 1,
            ]);
        }

        return back()->with('status', "Test '{$test->name}' added to catalogue.");
    }

    public function updateTest(Request $request, LaboratoryTest $test): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'sample_type' => ['required', 'string', 'max:60'],
            'container_type' => ['required', 'string', 'max:60'],
            'turnaround_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'price' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['tax_rate'] = (float) ($data['tax_rate'] ?? $test->tax_rate ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $test->update($data);

        return back()->with('status', "Test '{$test->name}' updated.");
    }

    public function storeParameter(Request $request, LaboratoryTest $test): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'result_type' => ['required', 'in:numeric,text,boolean,qualitative'],
            'unit' => ['nullable', 'string', 'max:40'],
            'ref_min' => ['nullable', 'numeric'],
            'ref_max' => ['nullable', 'numeric'],
            'critical_low' => ['nullable', 'numeric'],
            'critical_high' => ['nullable', 'numeric'],
            'reference_text' => ['nullable', 'string', 'max:200'],
        ]);
        LaboratoryTestParameter::create(array_merge($data, ['tenant_id' => $tenant->id, 'test_id' => $test->id]));

        return back()->with('status', "Parameter '{$data['name']}' added.");
    }

    public function destroyParameter(LaboratoryTest $test, LaboratoryTestParameter $parameter): RedirectResponse
    {
        abort_unless((int) $parameter->test_id === $test->id, 404);
        $parameter->delete();

        return back()->with('status', 'Test parameter removed.');
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:180'],
            'price' => ['required', 'numeric', 'min:0'],
            'test_ids' => ['required', 'array', 'min:1'],
            'test_ids.*' => ['integer', 'exists:laboratory_tests,id'],
        ]);
        $pkg = LaboratoryTestPackage::create([
            'tenant_id' => $tenant->id,
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'price' => $data['price'],
        ]);
        $pkg->tests()->sync($data['test_ids']);

        return back()->with('status', "Package '{$pkg->name}' created.");
    }

    public function orders(Request $request): View
    {
        $query = LaboratoryOrder::with(['patient', 'samples', 'report', 'invoice']);
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('order_number', 'like', "%{$search}%")
                ->orWhereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$search}%")));
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();
        $patients = Patient::orderBy('full_name')->get();
        $tests = LaboratoryTest::where('is_active', true)->orderBy('name')->get();
        $packages = LaboratoryTestPackage::where('is_active', true)->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('modules.laboratory.orders', compact('orders', 'patients', 'tests', 'packages', 'branches'));
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'referring_doctor_name' => ['nullable', 'string', 'max:150'],
            'booking_source' => ['required', 'in:walk_in,doctor,hospital,online,home_collection,corporate,emergency'],
            'priority' => ['required', 'in:normal,urgent,stat'],
            'test_ids' => ['nullable', 'array'],
            'package_ids' => ['nullable', 'array'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,upi,card,bank_transfer'],
            'hc_address' => ['nullable', 'string', 'max:500'],
            'preferred_date' => ['nullable', 'date'],
            'slot_start' => ['nullable', 'date_format:H:i'],
            'slot_end' => ['nullable', 'date_format:H:i'],
        ]);
        $data['tenant_id'] = $tenant->id;
        $order = $this->workflow->createOrder($data, $request->user());

        return redirect()->route('laboratory.orders.show', $order)
            ->with('status', "Lab order {$order->order_number} booked with barcode sample(s).");
    }

    public function showOrder(LaboratoryOrder $order): View
    {
        $order->load(['patient', 'items.test', 'samples.events.actor', 'results.technician', 'report.approver', 'invoice', 'homeCollection']);
        $barcodes = [];
        foreach ($order->samples as $s) {
            $barcodes[$s->id] = $this->barcodes->generateSvg($s->barcode_value, 38, 1, 3);
        }

        return view('modules.laboratory.order-show', compact('order', 'barcodes'));
    }

    public function samples(Request $request): View
    {
        $query = LaboratorySample::with(['patient', 'order', 'branch']);
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('sample_code', 'like', "%{$search}%")
                ->orWhereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$search}%"))
                ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$search}%")));
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $samples = $query->latest()->paginate(25)->withQueryString();

        return view('modules.laboratory.samples', compact('samples'));
    }

    public function updateSampleStatus(Request $request, LaboratorySample $sample): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:collection_pending,collected,received,accepted,rejected,processing'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
        $this->workflow->transitionSample($sample, $data['status'], $request->user(), $data['remarks'] ?? null);

        return back()->with('status', "Sample {$sample->sample_code} updated to {$data['status']}.");
    }

    public function saveResults(Request $request, LaboratoryOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'results' => ['required', 'array'],
            'amendment_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $this->workflow->saveResults($order, $data['results'], $request->user(), $data['amendment_reason'] ?? null);

        return back()->with('status', 'Test results saved & flagged against configured reference ranges.');
    }

    public function technician(): View
    {
        $orders = LaboratoryOrder::with(['patient', 'samples', 'items'])
            ->whereIn('status', ['collection_pending', 'collected', 'received', 'accepted', 'processing', 'result_entry', 'verification'])
            ->orderByRaw("CASE WHEN priority = 'stat' THEN 1 WHEN priority = 'urgent' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(20);

        return view('modules.laboratory.technician', compact('orders'));
    }

    public function approvals(): View
    {
        $reports = LaboratoryReport::with(['patient', 'order.results', 'approver', 'versions'])
            ->latest()->paginate(20);

        return view('modules.laboratory.approvals', compact('reports'));
    }

    public function approveReport(Request $request, LaboratoryReport $report): RedirectResponse
    {
        $data = $request->validate([
            'clinical_comments' => ['nullable', 'string', 'max:1000'],
            'release' => ['nullable', 'boolean'],
        ]);
        $this->workflow->approveAndReleaseReport($report, $request->user(), $data['clinical_comments'] ?? null, $request->boolean('release', true));

        return back()->with('status', "Report {$report->report_number} approved & released.");
    }

    public function rejectReport(Request $request, LaboratoryReport $report): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $report->update(['status' => 'rejected', 'rejection_reason' => $data['reason']]);
        $report->order?->update(['status' => 'processing']);

        return back()->with('status', "Report {$report->report_number} returned for retesting.");
    }

    public function viewReport(LaboratoryReport $report): View
    {
        $tenant = $this->tenantContext->get()->load('profile');
        $profile = LaboratoryProfile::forTenant($tenant->id);
        $report->load(['patient', 'order.items', 'order.results', 'order.samples', 'approver', 'versions']);
        $qrBarcode = $this->barcodes->generateSvg($report->report_number, 34, 1, 3);

        return view('modules.laboratory.report-print', compact('tenant', 'profile', 'report', 'qrBarcode'));
    }

    public function verifyPublic(string $token): View
    {
        $report = LaboratoryReport::withoutGlobalScopes()
            ->with(['approver'])
            ->where('verification_token', $token)
            ->firstOrFail();

        // Exposes ONLY minimal non-sensitive verification status (no clinical values or patient PII!)
        return view('modules.laboratory.report-verify', compact('report'));
    }

    public function homeCollections(): View
    {
        $requests = LaboratoryHomeCollection::with(['patient', 'order', 'staff'])->latest('preferred_date')->paginate(20);
        $staff = $this->tenantContext->get()->users()->wherePivot('status', 'active')->get();

        return view('modules.laboratory.home-collection', compact('requests', 'staff'));
    }

    public function updateHomeCollection(Request $request, LaboratoryHomeCollection $collection): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:assigned,accepted,on_the_way,arrived,collected,cancelled,rescheduled'],
            'assigned_staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if ($data['status'] === 'collected') {
            $data['collected_at'] = now();
        }
        $collection->update($data);

        return back()->with('status', 'Home collection status updated.');
    }

    public function operations(): View
    {
        $equipment = LaboratoryEquipment::with('branch')->orderBy('name')->get();
        $qcs = LaboratoryQualityControl::with(['equipment', 'test'])->latest('recorded_at')->take(15)->get();
        $inventory = LaboratoryInventoryItem::with('branch')->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $tests = LaboratoryTest::orderBy('name')->get();

        return view('modules.laboratory.inventory-equipment', compact('equipment', 'qcs', 'inventory', 'branches', 'tests'));
    }

    public function storeEquipment(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'equipment_code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:80'],
            'next_maintenance_due' => ['nullable', 'date'],
        ]);
        LaboratoryEquipment::create(array_merge($data, ['tenant_id' => $tenant->id, 'equipment_code' => strtoupper($data['equipment_code'])]));

        return back()->with('status', 'Equipment added to registry.');
    }

    public function storeQc(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'equipment_id' => ['nullable', 'integer', 'exists:laboratory_equipment,id'],
            'control_lot' => ['required', 'string', 'max:80'],
            'expected_range' => ['required', 'string', 'max:100'],
            'observed_value' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:passed,warning,failed'],
            'corrective_action' => ['nullable', 'string', 'max:500'],
        ]);
        LaboratoryQualityControl::create(array_merge($data, ['tenant_id' => $tenant->id, 'recorded_by' => $request->user()->id]));

        return back()->with('status', 'Quality control record logged.');
    }

    public function storeInventoryItem(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
        ]);
        $item = LaboratoryInventoryItem::create(array_merge($data, ['tenant_id' => $tenant->id, 'code' => strtoupper($data['code'])]));
        LaboratoryInventoryTransaction::create([
            'tenant_id' => $tenant->id, 'item_id' => $item->id, 'type' => 'purchase',
            'quantity_change' => $item->quantity, 'balance_after' => $item->quantity,
            'remarks' => 'Opening stock', 'performed_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Consumable/reagent item added.');
    }

    public function exportOrders(CsvExportService $csv): StreamedResponse
    {
        $orders = LaboratoryOrder::with(['patient', 'report'])->latest()->get();

        return $csv->stream('lab-orders-report.csv', ['Order #', 'Date', 'Patient', 'Source', 'Priority', 'Total', 'Critical', 'Status', 'Report #'],
            $orders->map(fn (LaboratoryOrder $o) => [
                $o->order_number, $o->order_date->toDateString(), $o->patient?->full_name,
                $o->booking_source, $o->priority, $o->grand_total,
                $o->has_critical_result ? 'YES' : 'NO', $o->status, $o->report?->report_number,
            ]));
    }

    public function settings(): View
    {
        $tenant = $this->tenantContext->get();
        $profile = LaboratoryProfile::forTenant($tenant->id);

        return view('modules.laboratory.settings', compact('tenant', 'profile'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $profile = LaboratoryProfile::forTenant($tenant->id);
        $data = $request->validate([
            'license_number' => ['nullable', 'string', 'max:100'],
            'nabl_number' => ['nullable', 'string', 'max:100'],
            'authorized_signatory_name' => ['nullable', 'string', 'max:150'],
            'authorized_signatory_reg' => ['nullable', 'string', 'max:100'],
            'order_prefix' => ['required', 'string', 'max:20'],
            'sample_prefix' => ['required', 'string', 'max:20'],
            'report_prefix' => ['required', 'string', 'max:20'],
            'home_collection_fee' => ['required', 'numeric', 'min:0'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'report_footer' => ['nullable', 'string', 'max:500'],
        ]);
        $data['home_collection_enabled'] = $request->boolean('home_collection_enabled');
        $profile->update($data);

        return back()->with('status', 'Laboratory settings saved.');
    }
}
