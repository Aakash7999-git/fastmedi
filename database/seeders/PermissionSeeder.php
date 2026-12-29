<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = config('fastmedi.permission_modules', []);
        $actions = config('fastmedi.permission_actions', []);

        foreach ($modules as $moduleKey => $moduleLabel) {
            foreach ($actions as $action) {
                Permission::updateOrCreate(
                    ['name' => "{$moduleKey}.{$action}"],
                    [
                        'module' => $moduleKey,
                        'action' => $action,
                        'label' => ucwords(str_replace('_', ' ', $action)).' '.$moduleLabel,
                        'description' => "Allows user to {$action} in {$moduleLabel}.",
                    ]
                );
            }
        }
    }
}
