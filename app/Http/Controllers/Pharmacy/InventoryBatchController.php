<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Pharmacy\BarcodeLabel;
use App\Models\Pharmacy\InventoryTransaction;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\StockAdjustment;
use App\Models\Pharmacy\StockTransfer;
use App\Services\Pharmacy\BarcodeService;
use App\Services\Pharmacy\InventoryService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryBatchController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected InventoryService $inventory,
        protected BarcodeService $barcodes,
    ) {}

    public function inventory(): View
    {
        $tenant = $this->tenantContext->get();
        $this->inventory->syncExpiredStatuses($tenant->id);

        $medicines = Medicine::with(['category'])
            ->withSum(['batches as sellable_stock' => fn ($q) => $q->where('status', 'active')->whereDate('expiry_date', '>=', now()->toDateString())], 'available_quantity')
            ->withSum(['batches as expired_stock' => fn ($q) => $q->where(fn ($sub) => $sub->where('status', 'expired')->orWhereDate('expiry_date', '<', now()->toDateString()))], 'available_quantity')
            ->orderBy('name')
            ->paginate(20);

        $transactions = InventoryTransaction::with(['medicine', 'batch', 'branch', 'actor'])
            ->latest('created_at')
            ->take(20)
            ->get();

        $adjustments = StockAdjustment::with(['medicine', 'batch', 'branch', 'actor'])
            ->latest()
            ->take(10)
            ->get();

        $valuation = (float) MedicineBatch::where('status', 'active')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->select(DB::raw('COALESCE(SUM(available_quantity * purchase_price), 0) as total'))
            ->value('total');

        $batches = MedicineBatch::with(['medicine', 'branch'])->orderBy('expiry_date')->get();

        return view('pharmacy.inventory.index', compact('medicines', 'transactions', 'adjustments', 'valuation', 'batches'));
    }

    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:medicine_batches,id'],
            'adjustment_type' => ['required', 'in:increase,decrease,damaged,expired,verification'],
            'quantity_change' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $batch = MedicineBatch::findOrFail($data['batch_id']);
        $this->inventory->adjustStock($batch, $data['adjustment_type'], (int) $data['quantity_change'], $data['reason'], $request->user());

        return back()->with('status', "Stock adjusted for batch {$batch->batch_number}.");
    }

    public function batches(Request $request): View
    {
        $tenant = $this->tenantContext->get();
        $this->inventory->syncExpiredStatuses($tenant->id);

        $query = MedicineBatch::with(['medicine', 'branch', 'supplier']);
        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$search}%"));
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('pharmacy.batches.index', [
            'batches' => $query->orderBy('expiry_date', 'asc')->paginate(25)->withQueryString(),
            'medicines' => Medicine::where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'batch_number' => ['required', 'string', 'max:80'],
            'manufacturing_date' => ['nullable', 'date'],
            'expiry_date' => ['required', 'date'],
            'quantity' => ['required', 'integer', 'min:1'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
        ]);

        $medicine = Medicine::findOrFail($data['medicine_id']);
        $branch = Branch::findOrFail($data['branch_id']);

        DB::transaction(function () use ($tenant, $medicine, $branch, $data, $request) {
            $batch = MedicineBatch::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'medicine_id' => $medicine->id,
                    'batch_number' => strtoupper(trim($data['batch_number'])),
                ],
                [
                    'manufacturing_date' => $data['manufacturing_date'] ?? null,
                    'expiry_date' => $data['expiry_date'],
                    'purchase_quantity' => 0,
                    'available_quantity' => 0,
                    'purchase_price' => $data['purchase_price'],
                    'mrp' => $data['mrp'],
                    'selling_price' => $data['selling_price'],
                    'gst_rate' => $medicine->gst_rate,
                    'batch_barcode' => strtoupper(trim($data['batch_number'])),
                    'status' => now()->startOfDay()->gt($data['expiry_date']) ? 'expired' : 'active',
                ]
            );

            $batch->increment('purchase_quantity', (int) $data['quantity']);
            $this->inventory->addBatchStock($batch, (int) $data['quantity'], 'adjustment', MedicineBatch::class, $batch->id, 'Opening / manual batch stock entry', $request->user()->id);
        });

        return back()->with('status', 'Batch added to inventory.');
    }

    public function updateBatchStatus(Request $request, MedicineBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,quarantined,expired,returned'],
        ]);

        if ($data['status'] === 'active' && $batch->isExpired()) {
            return back()->with('error', "Batch {$batch->batch_number} is past its expiry date and cannot be reactivated for sale.");
        }

        $batch->update(['status' => $data['status']]);

        return back()->with('status', "Batch {$batch->batch_number} marked as {$data['status']}.");
    }

    public function expiry(): View
    {
        $tenant = $this->tenantContext->get();
        $this->inventory->syncExpiredStatuses($tenant->id);
        $settings = PharmacySetting::forTenant($tenant->id);

        $expired = MedicineBatch::with(['medicine', 'branch', 'supplier'])
            ->where(fn ($q) => $q->where('status', 'expired')->orWhereDate('expiry_date', '<', now()->toDateString()))
            ->where('available_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->get();

        $nearExpiry = MedicineBatch::with(['medicine', 'branch', 'supplier'])
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereDate('expiry_date', '<=', now()->addDays($settings->near_expiry_days)->toDateString())
            ->orderBy('expiry_date')
            ->get();

        return view('pharmacy.expiry.index', compact('expired', 'nearExpiry', 'settings'));
    }

    public function transfers(): View
    {
        $transfers = StockTransfer::with(['fromBranch', 'toBranch', 'medicine', 'sourceBatch', 'actor'])
            ->latest()
            ->paginate(20);
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $batches = MedicineBatch::with(['medicine', 'branch'])
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('expiry_date')
            ->get();

        return view('pharmacy.transfers.index', compact('transfers', 'branches', 'batches'));
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_batch_id' => ['required', 'integer', 'exists:medicine_batches,id'],
            'to_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = MedicineBatch::findOrFail($data['source_batch_id']);
        $toBranch = Branch::findOrFail($data['to_branch_id']);

        $transfer = $this->inventory->transferBetweenBranches($batch, $toBranch, (int) $data['quantity'], $request->user(), $data['notes'] ?? null);

        return back()->with('status', "Stock transfer {$transfer->transfer_number} completed.");
    }

    public function barcodes(Request $request): View
    {
        $medicines = Medicine::with(['sellableBatches'])->where('is_active', true)->orderBy('name')->get();
        $selectedMedicine = $request->integer('medicine_id')
            ? Medicine::with('batches')->find($request->integer('medicine_id'))
            : $medicines->first();
        $selectedBatch = $request->integer('batch_id')
            ? MedicineBatch::find($request->integer('batch_id'))
            : null;
        $copies = max(1, min(60, $request->integer('copies', 6)));

        $barcodeValue = $selectedBatch?->batch_barcode ?: ($selectedMedicine?->barcode ?? 'FM-0001');
        $svg = $selectedMedicine ? $this->barcodes->generateSvg($barcodeValue) : '';
        $recentLabels = BarcodeLabel::with(['medicine', 'batch'])->latest()->take(10)->get();

        return view('pharmacy.barcodes.index', compact('medicines', 'selectedMedicine', 'selectedBatch', 'copies', 'barcodeValue', 'svg', 'recentLabels'));
    }

    public function storeBarcode(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'batch_id' => ['nullable', 'integer', 'exists:medicine_batches,id'],
            'copies' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $medicine = Medicine::findOrFail($data['medicine_id']);
        $batch = ! empty($data['batch_id']) ? MedicineBatch::findOrFail($data['batch_id']) : null;
        $value = $batch?->batch_barcode ?: ($medicine->barcode ?: $this->barcodes->generateUniqueCode('MED'));

        if (! $medicine->barcode) {
            $medicine->update(['barcode' => $value]);
        }

        BarcodeLabel::create([
            'tenant_id' => $tenant->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch?->id,
            'barcode_value' => $value,
            'label_title' => $medicine->name,
            'mrp' => $batch?->mrp ?? $medicine->mrp,
            'batch_number' => $batch?->batch_number,
            'expiry_date' => $batch?->expiry_date,
            'copies' => (int) $data['copies'],
            'generated_by' => $request->user()->id,
        ]);

        return redirect()->route('pharmacy.barcodes.index', [
            'medicine_id' => $medicine->id,
            'batch_id' => $batch?->id,
            'copies' => $data['copies'],
        ])->with('status', 'Barcode labels queued for printing.');
    }
}
