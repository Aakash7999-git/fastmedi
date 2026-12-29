<?php

namespace App\Services\Pharmacy;

use App\Models\Branch;
use App\Models\Pharmacy\InventoryTransaction;
use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\PharmacySetting;
use App\Models\Pharmacy\StockAdjustment;
use App\Models\Pharmacy\StockTransfer;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    /**
     * Suggests batch allocations using FEFO (First Expiry, First Out).
     * Strictly excludes expired, quarantined, and depleted batches.
     *
     * @return array<int, array{batch: MedicineBatch, quantity: int}>
     */
    public function allocateFefo(int $tenantId, int $branchId, int $medicineId, int $requestedQuantity): array
    {
        $batches = MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('medicine_id', $medicineId)
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $remaining = $requestedQuantity;
        $allocations = [];

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (int) $batch->available_quantity);
            $allocations[] = [
                'batch' => $batch,
                'quantity' => $take,
            ];
            $remaining -= $take;
        }

        if ($remaining > 0) {
            $medicine = Medicine::withoutGlobalScopes()->find($medicineId);
            throw ValidationException::withMessages([
                'items' => "Insufficient non-expired stock for {$medicine?->name} (short by {$remaining} unit(s)).",
            ]);
        }

        return $allocations;
    }

    public function deductBatch(
        MedicineBatch $batch,
        int $quantity,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $remarks = null,
        ?int $actorId = null,
        bool $allowExpired = false,
    ): MedicineBatch {
        $locked = MedicineBatch::withoutGlobalScopes()->whereKey($batch->id)->lockForUpdate()->firstOrFail();

        if (! $allowExpired && $locked->isExpired()) {
            throw ValidationException::withMessages([
                'items' => "Batch {$locked->batch_number} is EXPIRED ({$locked->expiry_date->format('d M Y')}) and cannot be dispensed.",
            ]);
        }

        $settings = PharmacySetting::forTenant((int) $locked->tenant_id);
        $newBalance = (int) $locked->available_quantity - $quantity;

        if ($newBalance < 0 && ! $settings->allow_negative_stock) {
            throw ValidationException::withMessages([
                'items' => "Insufficient stock in batch {$locked->batch_number}. Available: {$locked->available_quantity}, Requested: {$quantity}.",
            ]);
        }

        $newStatus = $locked->status;
        if ($newBalance === 0 && $locked->status === 'active') {
            $newStatus = 'depleted';
        }

        $locked->update([
            'available_quantity' => $newBalance,
            'status' => $newStatus,
        ]);

        InventoryTransaction::create([
            'tenant_id' => $locked->tenant_id,
            'branch_id' => $locked->branch_id,
            'medicine_id' => $locked->medicine_id,
            'batch_id' => $locked->id,
            'type' => $type,
            'quantity_change' => -$quantity,
            'balance_after' => $newBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'remarks' => $remarks,
            'performed_by' => $actorId,
            'created_at' => now(),
        ]);

        return $locked;
    }

    public function addBatchStock(
        MedicineBatch $batch,
        int $quantity,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $remarks = null,
        ?int $actorId = null,
    ): MedicineBatch {
        $locked = MedicineBatch::withoutGlobalScopes()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
        $newBalance = (int) $locked->available_quantity + $quantity;

        $status = $locked->status;
        if ($status === 'depleted' && $newBalance > 0 && ! $locked->isExpired()) {
            $status = 'active';
        }

        $locked->update([
            'available_quantity' => $newBalance,
            'status' => $status,
        ]);

        InventoryTransaction::create([
            'tenant_id' => $locked->tenant_id,
            'branch_id' => $locked->branch_id,
            'medicine_id' => $locked->medicine_id,
            'batch_id' => $locked->id,
            'type' => $type,
            'quantity_change' => $quantity,
            'balance_after' => $newBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'remarks' => $remarks,
            'performed_by' => $actorId,
            'created_at' => now(),
        ]);

        return $locked;
    }

    public function adjustStock(
        MedicineBatch $batch,
        string $adjustmentType,
        int $quantityChange,
        string $reason,
        User $actor
    ): StockAdjustment {
        return DB::transaction(function () use ($batch, $adjustmentType, $quantityChange, $reason, $actor) {
            $locked = MedicineBatch::withoutGlobalScopes()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $before = (int) $locked->available_quantity;

            if (in_array($adjustmentType, ['decrease', 'damaged', 'expired'], true)) {
                $delta = -abs($quantityChange);
                $txnType = $adjustmentType === 'decrease' ? 'adjustment' : $adjustmentType;
                $this->deductBatch(
                    $locked,
                    abs($quantityChange),
                    $txnType,
                    StockAdjustment::class,
                    null,
                    $reason,
                    $actor->id,
                    allowExpired: true
                );
                if ($adjustmentType === 'expired') {
                    $locked->fresh()->update(['status' => 'expired']);
                }
            } else {
                $delta = $adjustmentType === 'verification' ? ($quantityChange - $before) : abs($quantityChange);
                if ($delta >= 0) {
                    $this->addBatchStock($locked, $delta, 'adjustment', StockAdjustment::class, null, $reason, $actor->id);
                } else {
                    $this->deductBatch($locked, abs($delta), 'adjustment', StockAdjustment::class, null, $reason, $actor->id, allowExpired: true);
                }
            }

            $after = (int) $locked->fresh()->available_quantity;

            $adjustment = StockAdjustment::create([
                'tenant_id' => $locked->tenant_id,
                'branch_id' => $locked->branch_id,
                'medicine_id' => $locked->medicine_id,
                'batch_id' => $locked->id,
                'adjustment_type' => $adjustmentType,
                'quantity_before' => $before,
                'quantity_change' => $delta,
                'quantity_after' => $after,
                'reason' => $reason,
                'adjusted_by' => $actor->id,
            ]);

            $this->auditLog->log(
                'pharmacy.stock_adjusted',
                'pharmacy_inventory',
                "Adjusted batch {$locked->batch_number} ({$adjustmentType}): {$before} → {$after}. Reason: {$reason}",
                $adjustment,
                ['quantity' => $before],
                ['quantity' => $after],
                (int) $locked->tenant_id
            );

            return $adjustment;
        });
    }

    public function transferBetweenBranches(
        MedicineBatch $sourceBatch,
        Branch $toBranch,
        int $quantity,
        User $actor,
        ?string $notes = null
    ): StockTransfer {
        if ((int) $sourceBatch->tenant_id !== (int) $toBranch->tenant_id) {
            throw ValidationException::withMessages(['to_branch_id' => 'Cannot transfer stock across different businesses.']);
        }
        if ((int) $sourceBatch->branch_id === (int) $toBranch->id) {
            throw ValidationException::withMessages(['to_branch_id' => 'Destination branch must differ from source branch.']);
        }
        if ($sourceBatch->isExpired()) {
            throw ValidationException::withMessages(['source_batch_id' => 'Expired batches cannot be transferred to active branches.']);
        }

        return DB::transaction(function () use ($sourceBatch, $toBranch, $quantity, $actor, $notes) {
            $lockedSource = $this->deductBatch(
                $sourceBatch,
                $quantity,
                'transfer_out',
                StockTransfer::class,
                null,
                "Transfer to {$toBranch->name}",
                $actor->id
            );

            $destBatch = MedicineBatch::withoutGlobalScopes()->firstOrCreate(
                [
                    'tenant_id' => $lockedSource->tenant_id,
                    'branch_id' => $toBranch->id,
                    'medicine_id' => $lockedSource->medicine_id,
                    'batch_number' => $lockedSource->batch_number,
                ],
                [
                    'supplier_id' => $lockedSource->supplier_id,
                    'manufacturing_date' => $lockedSource->manufacturing_date,
                    'expiry_date' => $lockedSource->expiry_date,
                    'purchase_quantity' => 0,
                    'available_quantity' => 0,
                    'purchase_price' => $lockedSource->purchase_price,
                    'mrp' => $lockedSource->mrp,
                    'selling_price' => $lockedSource->selling_price,
                    'gst_rate' => $lockedSource->gst_rate,
                    'batch_barcode' => $lockedSource->batch_barcode,
                    'status' => 'active',
                ]
            );

            $this->addBatchStock(
                $destBatch,
                $quantity,
                'transfer_in',
                StockTransfer::class,
                null,
                "Transfer from branch #{$lockedSource->branch_id}",
                $actor->id
            );

            $transferNumber = 'TRF-'.now()->format('Ymd').'-'.str_pad((string) (StockTransfer::withoutGlobalScopes()->where('tenant_id', $lockedSource->tenant_id)->count() + 1), 4, '0', STR_PAD_LEFT);

            $transfer = StockTransfer::create([
                'tenant_id' => $lockedSource->tenant_id,
                'transfer_number' => $transferNumber,
                'from_branch_id' => $lockedSource->branch_id,
                'to_branch_id' => $toBranch->id,
                'medicine_id' => $lockedSource->medicine_id,
                'source_batch_id' => $lockedSource->id,
                'destination_batch_id' => $destBatch->id,
                'quantity' => $quantity,
                'status' => 'completed',
                'notes' => $notes,
                'transferred_by' => $actor->id,
                'transferred_at' => now(),
            ]);

            $this->auditLog->log(
                'pharmacy.stock_transferred',
                'pharmacy_transfers',
                "Transferred {$quantity} unit(s) of batch {$lockedSource->batch_number} ({$transferNumber}).",
                $transfer,
                null,
                ['from_branch_id' => $lockedSource->branch_id, 'to_branch_id' => $toBranch->id, 'quantity' => $quantity],
                (int) $lockedSource->tenant_id
            );

            return $transfer;
        });
    }

    public function syncExpiredStatuses(int $tenantId): int
    {
        return MedicineBatch::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->update(['status' => 'expired']);
    }
}
