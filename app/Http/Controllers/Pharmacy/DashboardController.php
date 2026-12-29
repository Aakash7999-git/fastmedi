<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Services\Pharmacy\CsvExportService;
use App\Services\Pharmacy\InventoryService;
use App\Services\Pharmacy\PharmacyReportService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PharmacyReportService $reports,
        protected InventoryService $inventory,
    ) {}

    public function index(Request $request): View
    {
        $tenant = $this->tenantContext->get();
        $this->inventory->syncExpiredStatuses($tenant->id);

        $fromDate = $request->query('from', now()->toDateString());
        $toDate = $request->query('to', now()->toDateString());

        $data = $this->reports->dashboardMetrics($tenant->id, $fromDate, $toDate);

        return view('pharmacy.dashboard', array_merge($data, [
            'tenant' => $tenant,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]));
    }

    public function exportSummary(Request $request, CsvExportService $csv): StreamedResponse
    {
        $tenant = $this->tenantContext->get();
        $fromDate = $request->query('from', now()->toDateString());
        $toDate = $request->query('to', now()->toDateString());
        $data = $this->reports->dashboardMetrics($tenant->id, $fromDate, $toDate);

        $rows = collect($data['kpis'])->map(fn ($value, $metric) => [
            ucwords(str_replace('_', ' ', $metric)),
            $value,
        ]);

        return $csv->stream("pharmacy-summary-{$fromDate}-to-{$toDate}.csv", ['Metric', 'Value'], $rows);
    }
}
