<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            SubscriptionPlanSeeder::class,
            PlatformSettingSeeder::class,
            DemoDataSeeder::class,
            PharmacyDemoSeeder::class,
            ClinicalDemoSeeder::class,
            LaboratoryDemoSeeder::class,
            PatientPortalDemoSeeder::class,
            FinanceDemoSeeder::class,
        ]);
    }
}
