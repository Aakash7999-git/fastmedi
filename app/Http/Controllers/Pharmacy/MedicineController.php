<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy\InventoryTransaction;
use App\Models\Pharmacy\Manufacturer;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineCategory;
use App\Services\Audit\AuditLogService;
use App\Services\Pharmacy\BarcodeService;
use App\Services\Pharmacy\CsvExportService;
use App\Services\Storage\TenantFileService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicineController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AuditLogService $auditLog,
        protected BarcodeService $barcodes,
        protected TenantFileService $fileService,
    ) {}

    public function index(Request $request): View
    {
        $query = Medicine::with(['category', 'manufacturer'])
            ->withSum(['batches as sellable_stock' => function ($q) {
                $q->where('status', 'active')->whereDate('expiry_date', '>=', now()->toDateString());
            }], 'available_quantity');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%")
                    ->orWhere('brand_name', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('composition', 'like', "%{$search}%");
            });
        }

        if ($catId = $request->query('category_id')) {
            $query->where('category_id', $catId);
        }

        if ($mfgId = $request->query('manufacturer_id')) {
            $query->where('manufacturer_id', $mfgId);
        }

        if ($rx = $request->query('rx')) {
            $query->where('prescription_category', $rx);
        }

        return view('pharmacy.medicines.index', [
            'medicines' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'categories' => MedicineCategory::orderBy('name')->get(),
            'manufacturers' => Manufacturer::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $this->validateMedicine($request, $tenant->id);

        // Duplicate detection by normalized name + strength + dosage_form
        $duplicate = Medicine::whereRaw('LOWER(name) = ?', [strtolower(trim($data['name']))])
            ->where('strength', $data['strength'] ?? null)
            ->where('dosage_form', $data['dosage_form'] ?? null)
            ->exists();

        if ($duplicate && ! $request->boolean('allow_duplicate')) {
            return back()->withInput()->withErrors([
                'name' => 'A medicine with the same name, strength, and dosage form already exists in your catalog.',
            ]);
        }

        $data['tenant_id'] = $tenant->id;
        $data['barcode'] = ! empty($data['barcode']) ? trim($data['barcode']) : $this->barcodes->generateUniqueCode('MED');
        $data['is_restricted'] = in_array(strtoupper($data['prescription_category']), ['H', 'H1', 'X'], true);
        $data['is_active'] = true;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('tenants/'.$tenant->uuid.'/medicines', 'public');
        }

        $medicine = Medicine::create($data);
        $this->auditLog->log('pharmacy.medicine_created', 'pharmacy_medicines', "Added medicine '{$medicine->name}'.", $medicine);

        return back()->with('status', "Medicine '{$medicine->name}' added with barcode {$medicine->barcode}.");
    }

    public function show(Medicine $medicine): View
    {
        $medicine->load(['category', 'manufacturer', 'batches.branch', 'batches.supplier']);
        $history = InventoryTransaction::where('medicine_id', $medicine->id)
            ->with(['batch', 'branch', 'actor'])
            ->latest('created_at')
            ->take(25)
            ->get();

        $barcodeSvg = $medicine->barcode ? $this->barcodes->generateSvg($medicine->barcode) : null;

        return view('pharmacy.medicines.show', compact('medicine', 'history', 'barcodeSvg'));
    }

    public function update(Request $request, Medicine $medicine): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $this->validateMedicine($request, $tenant->id, $medicine->id);
        $data['is_restricted'] = in_array(strtoupper($data['prescription_category']), ['H', 'H1', 'X'], true);
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('tenants/'.$tenant->uuid.'/medicines', 'public');
        }

        $medicine->update($data);
        $this->auditLog->log('pharmacy.medicine_updated', 'pharmacy_medicines', "Updated medicine '{$medicine->name}'.", $medicine);

        return back()->with('status', "Medicine '{$medicine->name}' updated.");
    }

    public function destroy(Medicine $medicine): RedirectResponse
    {
        $medicine->update(['is_active' => false]);
        $medicine->delete();
        $this->auditLog->log('pharmacy.medicine_deleted', 'pharmacy_medicines', "Deactivated/deleted medicine '{$medicine->name}'.", $medicine);

        return redirect()->route('pharmacy.medicines.index')->with('status', "Medicine '{$medicine->name}' removed from active catalog.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        MedicineCategory::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => Str::slug($data['name'])],
            ['name' => trim($data['name']), 'is_active' => true]
        );

        return back()->with('status', 'Medicine category saved.');
    }

    public function storeManufacturer(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'short_code' => ['nullable', 'string', 'max:30'],
        ]);
        Manufacturer::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => trim($data['name'])],
            ['short_code' => $data['short_code'] ?? null, 'is_active' => true]
        );

        return back()->with('status', 'Manufacturer saved.');
    }

    public function import(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            return back()->withErrors(['csv_file' => 'Uploaded CSV file is empty.']);
        }

        $imported = 0;
        $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $name = trim($row[0] ?? '');
            if ($name === '') {
                continue;
            }

            if (Medicine::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                $skipped++;
                continue;
            }

            Medicine::create([
                'tenant_id' => $tenant->id,
                'name' => $name,
                'generic_name' => trim($row[1] ?? '') ?: null,
                'brand_name' => trim($row[2] ?? '') ?: null,
                'dosage_form' => trim($row[3] ?? '') ?: 'Tablet',
                'strength' => trim($row[4] ?? '') ?: null,
                'unit_type' => trim($row[5] ?? '') ?: 'Strip',
                'hsn_code' => trim($row[6] ?? '') ?: null,
                'gst_rate' => is_numeric($row[7] ?? null) ? (float) $row[7] : 12.00,
                'mrp' => is_numeric($row[8] ?? null) ? (float) $row[8] : 0.00,
                'purchase_price' => is_numeric($row[9] ?? null) ? (float) $row[9] : 0.00,
                'selling_price' => is_numeric($row[10] ?? null) ? (float) $row[10] : 0.00,
                'prescription_category' => in_array(strtoupper(trim($row[11] ?? 'OTC')), ['OTC', 'RX', 'H', 'H1', 'X'], true) ? strtoupper(trim($row[11] ?? 'OTC')) : 'OTC',
                'barcode' => $this->barcodes->generateUniqueCode('MED'),
                'is_active' => true,
            ]);
            $imported++;
        }
        fclose($handle);

        return back()->with('status', "Bulk import complete: {$imported} medicine(s) added, {$skipped} duplicate(s) skipped.");
    }

    public function export(CsvExportService $csv): StreamedResponse
    {
        $medicines = Medicine::with(['category', 'manufacturer'])->orderBy('name')->get();
        $rows = $medicines->map(fn (Medicine $m) => [
            $m->name, $m->generic_name, $m->brand_name, $m->category?->name,
            $m->manufacturer?->name, $m->dosage_form, $m->strength, $m->unit_type,
            $m->hsn_code, $m->gst_rate, $m->mrp, $m->purchase_price, $m->selling_price,
            $m->barcode, $m->prescription_category, $m->low_stock_threshold,
        ]);

        return $csv->stream('medicines-catalog.csv', [
            'Name', 'Generic Name', 'Brand', 'Category', 'Manufacturer', 'Form',
            'Strength', 'Unit', 'HSN', 'GST %', 'MRP', 'Purchase Price', 'Selling Price',
            'Barcode', 'Rx Category', 'Low Stock Threshold',
        ], $rows);
    }

    protected function validateMedicine(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'generic_name' => ['nullable', 'string', 'max:200'],
            'brand_name' => ['nullable', 'string', 'max:160'],
            'composition' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'integer', Rule::exists('medicine_categories', 'id')->where('tenant_id', $tenantId)],
            'manufacturer_id' => ['nullable', 'integer', Rule::exists('manufacturers', 'id')->where('tenant_id', $tenantId)],
            'dosage_form' => ['nullable', 'string', 'max:80'],
            'strength' => ['nullable', 'string', 'max:80'],
            'unit_type' => ['required', 'string', 'max:40'],
            'pack_size' => ['nullable', 'string', 'max:60'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'barcode' => ['nullable', 'string', 'max:80', Rule::unique('medicines', 'barcode')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'prescription_category' => ['required', Rule::in(['OTC', 'Rx', 'H', 'H1', 'X'])],
            'storage_instructions' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
