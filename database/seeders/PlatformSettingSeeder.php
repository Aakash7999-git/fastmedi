<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['platform_name', 'FastMedi', 'general', 'string', 'Platform Name'],
            ['support_email', 'support@fastmedi.in', 'general', 'string', 'Support Email'],
            ['default_currency', 'INR', 'billing', 'string', 'Default Currency'],
            ['default_trial_days', 14, 'billing', 'integer', 'Default Trial Days'],
            ['platform_gst_rate', 18, 'billing', 'float', 'Platform GST Rate (%)'],
            ['otp_provider', 'log', 'security', 'string', 'OTP Provider'],
            ['dpdp_policy_version', '2026.1', 'compliance', 'string', 'DPDP Policy Version'],
            ['allow_self_registration', true, 'onboarding', 'boolean', 'Allow Self Registration'],
            ['require_manual_approval', true, 'onboarding', 'boolean', 'Require Manual Business Approval'],
        ];

        foreach ($settings as [$key, $value, $group, $type, $label]) {
            if (! PlatformSetting::where('key', $key)->exists()) {
                PlatformSetting::setValue($key, $value, $group, $type, $label);
            }
        }
    }
}
