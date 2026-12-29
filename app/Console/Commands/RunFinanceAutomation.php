<?php

namespace App\Console\Commands;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Modules\Finance\Services\AutomationService;
use Illuminate\Console\Command;

class RunFinanceAutomation extends Command
{
    protected $signature = 'fastmedi:run-finance-automation';

    protected $description = 'Evaluates active business automation rules across healthcare organizations and logs alerts.';

    public function handle(AutomationService $automation): int
    {
        $tenants = Tenant::where('status', TenantStatus::ACTIVE->value)->pluck('id');
        $totalLogs = 0;

        foreach ($tenants as $tenantId) {
            $totalLogs += count($automation->runRulesForTenant($tenantId));
        }

        $this->info("Executed automation checks for {$tenants->count()} active organization(s); {$totalLogs} log entry(ies) recorded.");

        return self::SUCCESS;
    }
}
