<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\PurchaseOrder;
use App\Models\Pharmacy\PurchaseReturn;
use App\Models\Pharmacy\Supplier;
use App\Services\Pharmacy\PurchaseService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseSupplierController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PurchaseService $purchaseService,
    ) {}

    public function suppliers(Request $request): View
    {
        $query = Supplier::withCount('purchases');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('gstin', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%"));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        $suppliers = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('pharmacy.suppliers.index', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'drug_license_number' => ['nullable', 'string', 'max:100'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $opening = (float) ($data['opening_balance'] ?? 0);
        $data['tenant_id'] = $tenant->id;
        $data['opening_balance'] = $opening;
        $data['current_balance'] = $opening;
        $data['payment_terms_days'] = (int) ($data['payment_terms_days'] ?? 30);

        $supplier = Supplier::create($data);

        return back()->with('status', "Supplier '{$supplier->name}' added.");
    }

    public function showSupplier(Supplier $supplier): View
    {
        $supplier->load(['purchases.branch', 'payments.purchase', 'returns.medicine']);

        return view('pharmacy.suppliers.show', compact('supplier'));
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'drug_license_number' => ['nullable', 'string', 'max:100'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['payment_terms_days'] = (int) ($data['payment_terms_days'] ?? $supplier->payment_terms_days ?? 30);
        $data['is_active'] = $request->boolean('is_active');
        $supplier->update($data);

        return back()->with('status', "Supplier '{$supplier->name}' updated.");
    }

    public function destroySupplier(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists() || $supplier->payments()->exists() || $supplier->returns()->exists()) {
            return back()->with('error', 'Cannot delete supplier with existing purchases, payments, or returns. Mark them inactive instead.');
        }

        $name = $supplier->name;
        $supplier->delete();

        return redirect()->route('pharmacy.suppliers.index')->with('status', "Supplier '{$name}' deleted.");
    }

    public function paySupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,upi,bank_transfer,cheque,card'],
            'purchase_id' => ['nullable', 'integer', 'exists:purchases,id'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $purchase = ! empty($data['purchase_id']) ? Purchase::findOrFail($data['purchase_id']) : null;
        $payment = $this->purchaseService->recordSupplierPayment(
            $supplier,
            (float) $data['amount'],
            $data['payment_method'],
            $request->user(),
            $purchase,
            $data['reference_number'] ?? null,
            $data['notes'] ?? null
        );

        return back()->with('status', "Payment receipt {$payment->receipt_number} recorded.");
    }

    public function purchases(): View
    {
        $purchases = Purchase::with(['supplier', 'branch', 'items'])->latest('invoice_date')->latest()->paginate(20);
        $orders = PurchaseOrder::with(['supplier', 'branch'])->latest()->take(10)->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $medicines = Medicine::where('is_active', true)->orderBy('name')->get();

        return view('pharmacy.purchases.index', compact('purchases', 'orders', 'suppliers', 'branches', 'medicines'));
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'supplier_invoice_number' => ['required', 'string', 'max:80'],
            'invoice_date' => ['required', 'date'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'initial_paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,upi,bank_transfer,cheque,card'],
            'confirm_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.batch_number' => ['required', 'string', 'max:80'],
            'items.*.expiry_date' => ['required', 'date'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.free_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.mrp' => ['required', 'numeric', 'min:0'],
            'items.*.selling_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
        ]);

        $data['tenant_id'] = $tenant->id;
        $purchase = $this->purchaseService->createPurchase($data, $data['items'], $request->user(), $request->boolean('confirm_immediately'));

        return back()->with('status', "Purchase {$purchase->purchase_number} saved ({$purchase->status}).");
    }

    public function confirmPurchase(Request $request, Purchase $purchase): RedirectResponse
    {
        $this->purchaseService->confirmPurchase($purchase, $request->user());

        return back()->with('status', "Purchase {$purchase->purchase_number} confirmed and batch stock updated.");
    }

    public function storePurchaseReturn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:medicine_batches,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = MedicineBatch::findOrFail($data['batch_id']);
        $supplier = Supplier::findOrFail($data['supplier_id']);

        $ret = $this->purchaseService->createPurchaseReturn($batch, $supplier, (int) $data['quantity'], $data['reason'], $request->user(), null, $data['notes'] ?? null);

        return back()->with('status', "Purchase return {$ret->return_number} recorded.");
    }
}
