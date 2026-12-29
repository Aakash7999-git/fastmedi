<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Branch;
use App\Models\Pharmacy\Customer;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\Sale;
use App\Models\Pharmacy\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pharmacy\PharmacyReportService;
use App\Services\Pharmacy\PosBillingService;
use App\Services\Pharmacy\PurchaseService;
use App\Services\Tenant\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchasePosReturnTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected Branch $branch;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tenant = Tenant::where('code', 'FM-MED-0001')->firstOrFail();
        $this->branch = Branch::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $this->owner = User::where('email', 'pharmacy@demo.fastmedi.local')->firstOrFail();
    }

    public function test_purchase_receipt_adds_stock_only_on_confirmation_and_updates_supplier_ledger(): void
    {
        $supplier = Supplier::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $med = Medicine::withoutGlobalScopes()->where('name', 'Atorvastatin 10')->firstOrFail();
        $purchaseService = app(PurchaseService::class);

        $beforeBalance = (float) $supplier->current_balance;
        $purchase = $purchaseService->createPurchase([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $supplier->id,
            'supplier_invoice_number' => 'TEST-INV-501',
            'invoice_date' => now()->toDateString(),
        ], [
            [
                'medicine_id' => $med->id,
                'batch_number' => 'ATRV-NEW99',
                'expiry_date' => now()->addYear()->toDateString(),
                'quantity' => 20,
                'purchase_price' => 50,
                'mrp' => 95,
                'selling_price' => 85,
                'gst_rate' => 5,
            ],
        ], $this->owner, confirmImmediately: false);

        // Draft purchase must NOT create batch stock yet
        $this->assertDatabaseMissing('medicine_batches', ['batch_number' => 'ATRV-NEW99']);

        // Confirming adds stock & increases supplier balance (1000 + 5% GST = 1050)
        $purchaseService->confirmPurchase($purchase, $this->owner);
        $this->assertDatabaseHas('medicine_batches', ['batch_number' => 'ATRV-NEW99', 'available_quantity' => 20]);
        $this->assertEqualsWithDelta($beforeBalance + 1050.0, (float) $supplier->fresh()->current_balance, 0.01);

        // Partial supplier payment reduces due & balance
        $purchaseService->recordSupplierPayment($supplier, 500, 'upi', $this->owner, $purchase, 'UTR-SUP-1');
        $this->assertEqualsWithDelta(550.0, (float) $purchase->fresh()->due_amount, 0.01);
        $this->assertSame('partial', $purchase->fresh()->payment_status);

        // Duplicate supplier invoice blocked
        $this->expectException(ValidationException::class);
        $purchaseService->createPurchase([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $supplier->id,
            'supplier_invoice_number' => 'TEST-INV-501',
            'invoice_date' => now()->toDateString(),
        ], [
            [
                'medicine_id' => $med->id,
                'batch_number' => 'ATRV-DUP',
                'expiry_date' => now()->addYear()->toDateString(),
                'quantity' => 5,
                'purchase_price' => 50,
                'mrp' => 95,
                'selling_price' => 85,
            ],
        ], $this->owner);
    }

    public function test_pos_sale_idempotency_gst_split_payment_and_customer_ledger(): void
    {
        $customer = Customer::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $med = Medicine::withoutGlobalScopes()->where('name', 'Paracetamol 650')->firstOrFail();
        $pos = app(PosBillingService::class);

        $beforeBalance = (float) $customer->current_balance;
        $key = 'idem-test-key-001';

        $payload = [
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'idempotency_key' => $key,
            'items' => [
                ['medicine_id' => $med->id, 'quantity' => 4], // 4 * 30 = 120 + 12% GST (14.40) = 134.40 -> rounded 134
            ],
            'payments' => [
                ['method' => 'cash', 'amount' => 100],
                ['method' => 'credit', 'amount' => 34],
            ],
        ];

        $sale1 = $pos->createSale($payload, $this->owner);
        $sale2 = $pos->createSale($payload, $this->owner); // Duplicate submit

        $this->assertSame($sale1->id, $sale2->id);
        $this->assertEqualsWithDelta(134.0, (float) $sale1->grand_total, 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $sale1->paid_amount, 0.01);
        $this->assertEqualsWithDelta(34.0, (float) $sale1->due_amount, 0.01);
        $this->assertSame('partial', $sale1->payment_status);
        $this->assertEqualsWithDelta($beforeBalance + 34.0, (float) $customer->fresh()->current_balance, 0.01);
    }

    public function test_restricted_schedule_h_medicine_requires_prescription_reference(): void
    {
        $med = Medicine::withoutGlobalScopes()->where('name', 'Amoxicillin + Clavulanate')->firstOrFail();

        $this->expectException(ValidationException::class);

        app(PosBillingService::class)->createSale([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'payment_method' => 'cash',
            'items' => [['medicine_id' => $med->id, 'quantity' => 1]],
        ], $this->owner);
    }

    public function test_sales_return_references_original_sale_and_restocks_batch(): void
    {
        $sale = Sale::withoutGlobalScopes()->with('items')->where('tenant_id', $this->tenant->id)->firstOrFail();
        $item = $sale->items->first();
        $batch = MedicineBatch::withoutGlobalScopes()->findOrFail($item->batch_id);
        $qtyBefore = $batch->available_quantity;

        $ret = app(PosBillingService::class)->processSalesReturn(
            $sale,
            [['sale_item_id' => $item->id, 'quantity' => 1]],
            'cash',
            'Patient returned unopened strip',
            true,
            $this->owner
        );

        $this->assertStringStartsWith('SRN-', $ret->return_number);
        $this->assertStringStartsWith('CN-', $ret->credit_note_number);
        $this->assertSame($qtyBefore + 1, $batch->fresh()->available_quantity);
        $this->assertSame('partially_returned', $sale->fresh()->status);
    }

    public function test_gross_profit_differs_from_net_profit_when_expenses_exist(): void
    {
        $metrics = app(TenantContext::class)->runFor(
            $this->tenant,
            fn () => app(PharmacyReportService::class)->dashboardMetrics($this->tenant->id, now()->toDateString(), now()->toDateString())
        );
        $this->assertGreaterThan(0, $metrics['kpis']['expenses']);
        $this->assertNotEquals($metrics['kpis']['gross_profit'], $metrics['kpis']['net_profit']);
        $this->assertEqualsWithDelta(
            $metrics['kpis']['gross_profit'] - $metrics['kpis']['expenses'],
            $metrics['kpis']['net_profit'],
            0.01
        );
    }
}
