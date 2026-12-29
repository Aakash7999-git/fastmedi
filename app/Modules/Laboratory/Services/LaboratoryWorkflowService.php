<?php

namespace App\Modules\Laboratory\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ClinicalBillingService;
use App\Modules\Laboratory\Models\LaboratoryHomeCollection;
use App\Modules\Laboratory\Models\LaboratoryOrder;
use App\Modules\Laboratory\Models\LaboratoryOrderItem;
use App\Modules\Laboratory\Models\LaboratoryProfile;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Modules\Laboratory\Models\LaboratoryReportVersion;
use App\Modules\Laboratory\Models\LaboratoryResultParameter;
use App\Modules\Laboratory\Models\LaboratorySample;
use App\Modules\Laboratory\Models\LaboratorySampleEvent;
use App\Modules\Laboratory\Models\LaboratoryTest;
use App\Modules\Laboratory\Models\LaboratoryTestPackage;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaboratoryWorkflowService
{
    public function __construct(
        protected ClinicalBillingService $billing,
        protected AuditLogService $auditLog,
    ) {}

    public function createOrder(array $data, User $actor): LaboratoryOrder
    {
        return DB::transaction(function () use ($data, $actor) {
            $tenantId = (int) $data['tenant_id'];
            $branchId = (int) $data['branch_id'];
            $patient = Patient::withoutGlobalScopes()->where('tenant_id', $tenantId)->findOrFail($data['patient_id']);
            $profile = LaboratoryProfile::forTenant($tenantId);
            $lockedProfile = LaboratoryProfile::withoutGlobalScopes()->whereKey($profile->id)->lockForUpdate()->first();

            $orderNo = $lockedProfile->order_prefix.now()->format('ym').'-'.$lockedProfile->next_order_number;
            $lockedProfile->increment('next_order_number');

            $orderItems = [];
            $subtotal = 0;
            $taxTotal = 0;
            $sampleTypes = [];

            foreach ($data['test_ids'] ?? [] as $testId) {
                $test = LaboratoryTest::withoutGlobalScopes()->with('parameters')->where('tenant_id', $tenantId)->findOrFail($testId);
                $price = (float) $test->price;
                $tax = round($price * ((float) $test->tax_rate / 100), 2);
                $subtotal += $price;
                $taxTotal += $tax;
                $orderItems[] = ['test' => $test, 'package_id' => null, 'price' => $price];
                $sampleTypes[$test->sample_type] = $test->container_type;
            }

            foreach ($data['package_ids'] ?? [] as $pkgId) {
                $pkg = LaboratoryTestPackage::withoutGlobalScopes()->with('tests.parameters')->where('tenant_id', $tenantId)->findOrFail($pkgId);
                $price = (float) $pkg->price;
                $tax = round($price * ((float) $pkg->tax_rate / 100), 2);
                $subtotal += $price;
                $taxTotal += $tax;
                $first = true;
                foreach ($pkg->tests as $test) {
                    $orderItems[] = ['test' => $test, 'package_id' => $pkg->id, 'price' => $first ? $price : 0];
                    $sampleTypes[$test->sample_type] = $test->container_type;
                    $first = false;
                }
            }

            if (empty($orderItems)) {
                throw ValidationException::withMessages(['test_ids' => 'Please select at least one diagnostic test or package.']);
            }

            $hcFee = ($data['booking_source'] ?? 'walk_in') === 'home_collection'
                ? (float) ($data['home_collection_fee'] ?? $lockedProfile->home_collection_fee)
                : 0.0;
            $discount = max(0, (float) ($data['discount_amount'] ?? 0));
            $grandTotal = max(0, round(($subtotal - $discount) + $taxTotal + $hcFee, 2));

            // Reuse unified ClinicalBillingService (no duplicate payment engine!)
            $billingItems = [[
                'category' => 'investigation',
                'description' => "Lab Order {$orderNo} (".count($orderItems).' test(s))',
                'quantity' => 1,
                'unit_price' => max(0, $subtotal - $discount),
                'tax_rate' => $subtotal > 0 ? round(($taxTotal / max(1, $subtotal)) * 100, 2) : 0,
            ]];
            if ($hcFee > 0) {
                $billingItems[] = ['category' => 'other', 'description' => 'Home Sample Collection Fee', 'quantity' => 1, 'unit_price' => $hcFee, 'tax_rate' => 0];
            }

            $invoice = $this->billing->createInvoice([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'patient_id' => $patient->id,
                'doctor_id' => $data['referring_doctor_id'] ?? null,
                'paid_amount' => (float) ($data['paid_amount'] ?? 0),
                'payment_method' => $data['payment_method'] ?? 'cash',
                'notes' => "Generated for laboratory order {$orderNo}.",
            ], $billingItems, $actor);

            $order = LaboratoryOrder::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'patient_id' => $patient->id,
                'referring_doctor_id' => $data['referring_doctor_id'] ?? null,
                'referring_doctor_name' => $data['referring_doctor_name'] ?? null,
                'invoice_id' => $invoice->id,
                'order_number' => $orderNo,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'booking_source' => $data['booking_source'] ?? 'walk_in',
                'priority' => $data['priority'] ?? 'normal',
                'status' => 'collection_pending',
                'subtotal' => round($subtotal, 2),
                'discount_amount' => round($discount, 2),
                'tax_amount' => round($taxTotal, 2),
                'home_collection_fee' => $hcFee,
                'grand_total' => $grandTotal,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($orderItems as $entry) {
                /** @var LaboratoryTest $test */
                $test = $entry['test'];
                $item = LaboratoryOrderItem::create([
                    'order_id' => $order->id,
                    'test_id' => $test->id,
                    'package_id' => $entry['package_id'],
                    'test_name' => $test->name,
                    'price' => $entry['price'],
                    'status' => 'pending',
                ]);

                foreach ($test->parameters as $param) {
                    $range = $param->rangeForSex($patient->gender);
                    LaboratoryResultParameter::create([
                        'tenant_id' => $tenantId,
                        'order_id' => $order->id,
                        'order_item_id' => $item->id,
                        'parameter_id' => $param->id,
                        'parameter_name' => $param->name,
                        'unit' => $param->unit,
                        'reference_range_label' => $range['label'],
                        'flag' => 'na',
                    ]);
                }
            }

            // Create one traceable sample per required sample type
            foreach ($sampleTypes as $type => $container) {
                $smpCode = $lockedProfile->sample_prefix.now()->format('ym').'-'.$lockedProfile->next_sample_number;
                $lockedProfile->increment('next_sample_number');

                $sample = LaboratorySample::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'order_id' => $order->id,
                    'patient_id' => $patient->id,
                    'sample_code' => $smpCode,
                    'barcode_value' => $smpCode,
                    'sample_type' => $type,
                    'container_type' => $container,
                    'collection_location' => $hcFee > 0 ? 'Home Visit' : 'Lab Center',
                    'status' => 'collection_pending',
                ]);

                $this->logSampleEvent($sample, null, 'collection_pending', 'Sample registered upon booking', $actor->id);
            }

            if ($hcFee > 0 && ! empty($data['hc_address'])) {
                $this->scheduleHomeCollection($order, $data, $actor);
            }

            $this->auditLog->log('lab.order_created', 'lab_orders', "Created lab order {$orderNo} (₹{$grandTotal}).", $order, null, null, $tenantId);

            return $order->fresh(['items', 'samples', 'results', 'invoice', 'patient']);
        });
    }

    public function transitionSample(LaboratorySample $sample, string $newStatus, User $actor, ?string $remarks = null): LaboratorySample
    {
        return DB::transaction(function () use ($sample, $newStatus, $actor, $remarks) {
            if ($sample->status === 'rejected' && in_array($newStatus, ['processing', 'result_entry', 'verification', 'approved', 'released'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Rejected samples cannot proceed into testing without recollection or authorized resolution.',
                ]);
            }

            $old = $sample->status;
            $updates = ['status' => $newStatus];
            if ($newStatus === 'collected') {
                $updates['collected_by'] = $actor->id;
                $updates['collected_at'] = now();
            } elseif ($newStatus === 'received') {
                $updates['received_by'] = $actor->id;
                $updates['received_at'] = now();
            } elseif ($newStatus === 'rejected') {
                $updates['rejection_reason'] = $remarks ?: 'Sample quality rejected';
            }

            $sample->update($updates);
            $this->logSampleEvent($sample, $old, $newStatus, $remarks, $actor->id);

            $sample->order?->update(['status' => $newStatus]);

            return $sample->fresh(['events']);
        });
    }

    public function saveResults(LaboratoryOrder $order, array $values, User $actor, ?string $amendmentReason = null): LaboratoryOrder
    {
        return DB::transaction(function () use ($order, $values, $actor, $amendmentReason) {
            // Ensure no rejected-only samples enter result entry
            $allRejected = $order->samples()->exists() && $order->samples()->where('status', '!=', 'rejected')->doesntExist();
            if ($allRejected) {
                throw ValidationException::withMessages(['results' => 'Cannot enter results for an order whose samples are rejected.']);
            }

            $patient = $order->patient;
            $hasCritical = false;

            foreach ($values as $resultId => $entry) {
                $record = LaboratoryResultParameter::withoutGlobalScopes()
                    ->where('tenant_id', $order->tenant_id)
                    ->where('order_id', $order->id)
                    ->find($resultId);
                if (! $record) {
                    continue;
                }

                $raw = trim((string) ($entry['value'] ?? ''));
                $numeric = is_numeric($raw) ? (float) $raw : null;
                $flag = 'na';

                if ($numeric !== null && $record->parameter) {
                    $param = $record->parameter;
                    $range = $param->rangeForSex($patient?->gender);

                    if (($param->critical_low !== null && $numeric <= (float) $param->critical_low)
                        || ($param->critical_high !== null && $numeric >= (float) $param->critical_high)) {
                        $flag = 'critical';
                        $hasCritical = true;
                    } elseif ($range['min'] !== null && $numeric < $range['min']) {
                        $flag = 'low';
                    } elseif ($range['max'] !== null && $numeric > $range['max']) {
                        $flag = 'high';
                    } elseif ($range['min'] !== null || $range['max'] !== null) {
                        $flag = 'normal';
                    }
                } elseif ($raw !== '') {
                    $flag = 'normal';
                }

                $previous = $record->result_value;
                $isAmendment = $previous !== null && $previous !== '' && $previous !== $raw;

                $record->update([
                    'result_value' => $raw,
                    'numeric_value' => $numeric,
                    'flag' => $flag,
                    'comments' => $entry['comments'] ?? $record->comments,
                    'previous_value' => $isAmendment ? $previous : $record->previous_value,
                    'amendment_reason' => $isAmendment ? ($amendmentReason ?: 'Updated during review') : $record->amendment_reason,
                    'version' => $isAmendment ? ($record->version + 1) : $record->version,
                    'entered_by' => $actor->id,
                    'entered_at' => now(),
                ]);
            }

            $order->items()->update(['status' => 'resulted']);
            $order->update([
                'status' => 'verification',
                'has_critical_result' => $hasCritical,
            ]);

            $this->ensureReportDraft($order, $actor);

            if ($hasCritical) {
                $this->auditLog->log('lab.critical_result', 'lab_results', "CRITICAL result flagged on order {$order->order_number}.", $order, null, null, (int) $order->tenant_id);
            }

            return $order->fresh(['results', 'report']);
        });
    }

    public function approveAndReleaseReport(LaboratoryReport $report, User $approver, ?string $comments = null, bool $release = true): LaboratoryReport
    {
        if (! ($approver->is_super_admin || $approver->isBusinessOwner((int) $report->tenant_id) || $approver->hasRole('pathologist', (int) $report->tenant_id) || $approver->hasPermission('lab_reports.approve', (int) $report->tenant_id))) {
            throw ValidationException::withMessages([
                'status' => 'Only an authorized pathologist or report approver may approve/release reports.',
            ]);
        }

        return DB::transaction(function () use ($report, $approver, $comments, $release) {
            $newStatus = $release ? 'released' : 'approved';
            $isAmendment = $report->status === 'released';
            $newVersion = $isAmendment ? ($report->version + 1) : $report->version;

            $report->update([
                'status' => $newStatus,
                'version' => $newVersion,
                'clinical_comments' => $comments ?? $report->clinical_comments,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'released_at' => $release ? now() : $report->released_at,
                'rejection_reason' => null,
            ]);

            LaboratoryReportVersion::create([
                'tenant_id' => $report->tenant_id,
                'report_id' => $report->id,
                'version' => $newVersion,
                'action' => $isAmendment ? 'amended' : $newStatus,
                'reason' => $comments,
                'snapshot' => $report->order->results()->get(['parameter_name', 'result_value', 'unit', 'flag'])->toArray(),
                'actor_id' => $approver->id,
                'created_at' => now(),
            ]);

            $report->order->update(['status' => $release ? 'released' : 'approved']);
            $report->order->samples()->where('status', '!=', 'rejected')->update(['status' => $release ? 'released' : 'approved']);
            $report->order->items()->update(['status' => 'approved']);

            $this->auditLog->log('lab.report_'.$newStatus, 'lab_reports', "Report {$report->report_number} v{$newVersion} marked {$newStatus}.", $report, null, null, (int) $report->tenant_id);

            return $report->fresh(['versions', 'approver']);
        });
    }

    public function scheduleHomeCollection(LaboratoryOrder $order, array $data, User $actor): LaboratoryHomeCollection
    {
        $staffId = $data['assigned_staff_id'] ?? null;
        $date = $data['preferred_date'] ?? now()->toDateString();
        $start = $data['slot_start'] ?? '07:00';
        $end = $data['slot_end'] ?? '08:00';

        if ($staffId) {
            $conflict = LaboratoryHomeCollection::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->where('assigned_staff_id', $staffId)
                ->whereDate('preferred_date', $date)
                ->whereNotIn('status', ['cancelled', 'collected'])
                ->where('slot_start', '<', $end)
                ->where('slot_end', '>', $start)
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages(['slot_start' => 'Selected home collection staff member is already booked in this time slot.']);
            }
        }

        return LaboratoryHomeCollection::create([
            'tenant_id' => $order->tenant_id,
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
            'patient_id' => $order->patient_id,
            'assigned_staff_id' => $staffId,
            'address' => $data['hc_address'] ?? ($order->patient?->address ?: 'To be confirmed'),
            'preferred_date' => $date,
            'slot_start' => $start,
            'slot_end' => $end,
            'travel_charge' => (float) $order->home_collection_fee,
            'status' => 'assigned',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    protected function ensureReportDraft(LaboratoryOrder $order, User $actor): LaboratoryReport
    {
        if ($order->report) {
            if ($order->report->status !== 'released') {
                $order->report->update(['status' => 'pending_approval']);
            }

            return $order->report;
        }

        $profile = LaboratoryProfile::forTenant((int) $order->tenant_id);
        $locked = LaboratoryProfile::withoutGlobalScopes()->whereKey($profile->id)->lockForUpdate()->first();
        $rptNo = $locked->report_prefix.now()->format('ym').'-'.$locked->next_report_number;
        $locked->increment('next_report_number');

        $report = LaboratoryReport::create([
            'tenant_id' => $order->tenant_id,
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
            'patient_id' => $order->patient_id,
            'report_number' => $rptNo,
            'status' => 'pending_approval',
        ]);

        LaboratoryReportVersion::create([
            'tenant_id' => $order->tenant_id,
            'report_id' => $report->id,
            'version' => 1,
            'action' => 'generated',
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);

        return $report;
    }

    protected function logSampleEvent(LaboratorySample $sample, ?string $from, string $to, ?string $remarks, int $userId): void
    {
        LaboratorySampleEvent::create([
            'tenant_id' => $sample->tenant_id,
            'sample_id' => $sample->id,
            'from_status' => $from,
            'to_status' => $to,
            'remarks' => $remarks,
            'performed_by' => $userId,
            'performed_at' => now(),
        ]);
    }
}
