<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\PurchaseReturn;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\SalePayment;
use App\Models\Pharmacy\SalesReturn;
use App\Models\Pharmacy\Supplier;
use App\Services\Pharmacy\InventoryService;
use App\Services\Pharmacy\PosBillingService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosSalesController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PosBillingService $pos,
        protected InventoryService $inventory,
    ) {}

    public function pos(): View
    {
        $tenant = $this->tenantContext->get();
        $this->inventory->syncExpiredStatuses($tenant->id);

        $branches = Branch::where('is_active', true)->orderByDesc('is_main')->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $settings = PharmacySetting::forTenant($tenant->id);
        $idempotencyKey = (string) Str::uuid();

        return view('pharmacy.pos.index', compact('tenant', 'branches', 'customers', 'settings', 'idempotencyKey'));
    }

    /**
     * Ultra-fast JSON search for POS keyboard & USB barcode scanner workflows.
     */
    public function searchMedicines(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        $branchId = $request->integer('branch_id');

        $medicines = Medicine::where('is_active', true)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('barcode', $term)
                        ->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('generic_name', 'like', "%{$term}%")
                        ->orWhere('brand_name', 'like', "%{$term}%")
                        ->orWhereHas('batches', fn ($b) => $b->where('batch_barcode', $term));
                });
            })
            ->with(['sellableBatches' => function ($q) use ($branchId) {
                $q->when($branchId, fn ($b) => $b->where('branch_id', $branchId))
                    ->orderBy('expiry_date', 'asc');
            }])
            ->orderBy('name')
            ->take(20)
            ->get()
            ->map(fn (Medicine $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'generic_name' => $m->generic_name,
                'strength' => $m->strength,
                'dosage_form' => $m->dosage_form,
                'barcode' => $m->barcode,
                'gst_rate' => (float) $m->gst_rate,
                'mrp' => (float) $m->mrp,
                'selling_price' => (float) $m->selling_price,
                'prescription_category' => $m->prescription_category,
                'is_restricted' => $m->is_restricted,
                'total_stock' => (int) $m->sellableBatches->sum('available_quantity'),
                'batches' => $m->sellableBatches->map(fn (MedicineBatch $b) => [
                    'id' => $b->id,
                    'batch_number' => $b->batch_number,
                    'expiry_date' => $b->expiry_date->format('Y-m-d'),
                    'expiry_label' => $b->expiry_date->format('M Y'),
                    'available_quantity' => (int) $b->available_quantity,
                    'selling_price' => (float) $b->selling_price,
                    'mrp' => (float) $b->mrp,
                    'gst_rate' => (float) $b->gst_rate,
                ])->values(),
            ]);

        return response()->json(['data' => $medicines]);
    }

    public function checkout(Request $request): RedirectResponse|JsonResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_mobile' => ['nullable', 'string', 'max:25'],
            'prescribing_doctor' => ['nullable', 'string', 'max:150'],
            'prescription_reference' => ['nullable', 'string', 'max:120'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'extra_discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,upi,card,bank_transfer,credit'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'in:cash,upi,card,bank_transfer,credit'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0'],
            'payments.*.reference_number' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.batch_id' => ['nullable', 'integer', 'exists:medicine_batches,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $sale = $this->pos->createSale($data, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Invoice generated successfully.',
                'invoice_number' => $sale->invoice_number,
                'redirect_url' => route('pharmacy.sales.invoice', $sale),
            ], 201);
        }

        return redirect()->route('pharmacy.sales.invoice', $sale)
            ->with('status', "Invoice {$sale->invoice_number} generated successfully.");
    }

    public function sales(Request $request): View
    {
        $query = Sale::with(['customer', 'branch', 'pharmacist']);

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('invoice_number', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('customer_mobile', 'like', "%{$search}%"));
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('sale_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('sale_date', '<=', $to);
        }

        return view('pharmacy.sales.index', [
            'sales' => $query->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function invoice(Request $request, Sale $sale): View
    {
        $tenant = $this->tenantContext->get();
        $tenant->load('profile');
        $sale->load(['items', 'payments', 'customer', 'branch', 'pharmacist', 'returns.items']);
        $settings = PharmacySetting::forTenant($tenant->id);
        $format = $request->query('format', $settings->default_print_format);

        return view('pharmacy.sales.invoice', compact('tenant', 'sale', 'settings', 'format'));
    }

    public function cancelSale(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->pos->cancelSale($sale, $data['reason'], $request->user());

        return back()->with('status', "Invoice {$sale->invoice_number} cancelled and stock restored.");
    }

    public function returns(): View
    {
        $salesReturns = SalesReturn::with(['sale', 'customer', 'branch', 'items.medicine'])->latest()->paginate(15);
        $purchaseReturns = PurchaseReturn::with(['supplier', 'medicine', 'batch', 'branch'])->latest()->take(15)->get();
        $batches = MedicineBatch::with(['medicine', 'branch'])->where('available_quantity', '>', 0)->orderBy('expiry_date')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('pharmacy.returns.index', compact('salesReturns', 'purchaseReturns', 'batches', 'suppliers'));
    }

    public function storeSalesReturn(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'refund_method' => ['required', 'in:cash,upi,credit_note,adjust_due'],
            'reason' => ['required', 'string', 'max:255'],
            'restock_items' => ['nullable', 'boolean'],
            'items' => ['required', 'array'],
            'items.*.sale_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
        ]);

        $ret = $this->pos->processSalesReturn(
            $sale,
            $data['items'],
            $data['refund_method'],
            $data['reason'],
            $request->boolean('restock_items', true),
            $request->user()
        );

        return back()->with('status', "Sales return {$ret->return_number} & credit note {$ret->credit_note_number} issued.");
    }

    public function customers(Request $request): View
    {
        $query = Customer::withCount('sales');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        $customers = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('pharmacy.customers.index', compact('customers'));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'dpdp_consent' => ['nullable', 'boolean'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $data['dpdp_consent'] = $request->boolean('dpdp_consent');
        $data['dpdp_consent_at'] = $data['dpdp_consent'] ? now() : null;

        $customer = Customer::create($data);

        return back()->with('status', "Customer '{$customer->name}' registered.");
    }

    public function showCustomer(Customer $customer): View
    {
        $customer->load(['sales.branch', 'payments.sale', 'returns']);

        return view('pharmacy.customers.show', compact('customer'));
    }

    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['credit_limit'] = (float) ($data['credit_limit'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $customer->update($data);

        return back()->with('status', "Customer '{$customer->name}' updated.");
    }

    public function destroyCustomer(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists() || $customer->payments()->exists()) {
            return back()->with('error', 'Cannot delete customer with existing invoices or payments. Mark them inactive instead.');
        }

        $name = $customer->name;
        $customer->delete();

        return redirect()->route('pharmacy.customers.index')->with('status', "Customer '{$name}' deleted.");
    }

    public function collectCustomerPayment(Request $request, Customer $customer): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,upi,card,bank_transfer'],
            'sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        $amt = round((float) $data['amount'], 2);

        DB::transaction(function () use ($tenant, $customer, $data, $amt, $request) {
            $sale = ! empty($data['sale_id']) ? Sale::findOrFail($data['sale_id']) : null;

            if ($sale) {
                SalePayment::create([
                    'tenant_id' => $tenant->id,
                    'sale_id' => $sale->id,
                    'customer_id' => $customer->id,
                    'payment_method' => $data['payment_method'],
                    'amount' => $amt,
                    'reference_number' => $data['reference_number'] ?? null,
                    'paid_at' => now(),
                    'received_by' => $request->user()->id,
                ]);
                $newPaid = round((float) $sale->paid_amount + $amt, 2);
                $newDue = max(0, round((float) $sale->grand_total - $newPaid, 2));
                $sale->update(['paid_amount' => $newPaid, 'due_amount' => $newDue, 'payment_status' => $newDue <= 0.01 ? 'paid' : 'partial']);
            }

            $customer->update(['current_balance' => max(0, round((float) $customer->current_balance - $amt, 2))]);
        });

        return back()->with('status', "Collected ₹{$amt} from {$customer->name}.");
    }
}
