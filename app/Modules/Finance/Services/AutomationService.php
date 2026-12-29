<?php

namespace App\Modules\Finance\Services;

use App\Models\Pharmacy\Medicine;
use App\Models\Pharmacy\MedicineBatch;
use App\Models\Pharmacy\Purchase;
use App\Models\Pharmacy\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Clinical\Models\ClinicInvoice;
use App\Modules\Finance\Models\AutomationLog;
use App\Modules\Finance\Models\AutomationRule;
use App\Modules\Finance\Models\FinanceExpense;
use App\Modules\Laboratory\Models\LaboratoryReport;
use App\Notifications\SystemAlertNotification;

class AutomationService
{
    public function runRulesForTenant(int $tenantId, ?User $actor = null): array
    {
        $rules = AutomationRule::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $tenant = Tenant::find($tenantId);
        $owner = $tenant ? User::find($tenant->owner_user_id) : null;
        $results = [];

        foreach ($rules as $rule) {
            $count = 0;
            $summary = '';

            switch ($rule->trigger_event) {
                case 'low_stock':
                    $count = Medicine::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)->where('is_active', true)->get()
                        ->filter(fn ($m) => (int) $m->batches()->withoutGlobalScopes()->where('status', 'active')->whereDate('expiry_date', '>=', now()->toDateString())->sum('available_quantity') <= (int) $rule->threshold_value)
                        ->count();
                    $summary = "{$count} active medicine(s) at or below stock threshold ({$rule->threshold_value}).";
                    break;

                case 'near_expiry':
                    $count = MedicineBatch::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)->where('status', 'active')
                        ->where('available_quantity', '>', 0)
                        ->whereDate('expiry_date', '>=', now()->toDateString())
                        ->whereDate('expiry_date', '<=', now()->addDays($rule->threshold_value)->toDateString())
                        ->count();
                    $summary = "{$count} batch(es) expiring within {$rule->threshold_value} day(s).";
                    break;

                case 'overdue_receivables':
                    $cutoff = now()->subDays($rule->threshold_value)->toDateString();
                    $c1 = Sale::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('due_amount', '>', 0)->whereDate('sale_date', '<=', $cutoff)->count();
                    $c2 = ClinicInvoice::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('due_amount', '>', 0)->whereDate('invoice_date', '<=', $cutoff)->count();
                    $count = $c1 + $c2;
                    $summary = "{$count} invoice(s) overdue beyond {$rule->threshold_value} day(s).";
                    break;

                case 'upcoming_payables':
                    $count = Purchase::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'confirmed')->where('due_amount', '>', 0)->count();
                    $summary = "{$count} supplier purchase invoice(s) with pending payable balances.";
                    break;

                case 'pending_expenses':
                    $count = FinanceExpense::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'submitted')->count();
                    $summary = "{$count} expense voucher(s) awaiting approval.";
                    break;

                case 'pending_lab_approvals':
                    $count = LaboratoryReport::withoutGlobalScopes()->where('tenant_id', $tenantId)->whereIn('status', ['draft', 'pending_approval'])->count();
                    $summary = "{$count} diagnostic report(s) pending pathologist review.";
                    break;

                default:
                    $summary = "Unsupported trigger event: {$rule->trigger_event}";
            }

            $status = $count > 0 ? 'success' : 'skipped';
            $log = AutomationLog::create([
                'tenant_id' => $tenantId,
                'automation_rule_id' => $rule->id,
                'trigger_event' => $rule->trigger_event,
                'status' => $status,
                'summary' => $summary,
                'affected_count' => $count,
                'executed_by' => $actor?->id,
                'executed_at' => now(),
            ]);

            $rule->update(['last_run_at' => now()]);

            if ($count > 0 && $owner && $rule->channel === 'in_app') {
                $owner->notify(new SystemAlertNotification(
                    "Automation: {$rule->name}",
                    $summary,
                    route('finance.automation.index'),
                    'finance_automation',
                    $tenantId
                ));
            }

            $results[] = $log;
        }

        return $results;
    }
}
