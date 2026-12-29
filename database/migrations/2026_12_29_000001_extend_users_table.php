<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->string('mobile', 20)->nullable()->unique()->after('email');
            $table->timestamp('mobile_verified_at')->nullable()->after('email_verified_at');
            $table->string('user_type', 30)->default('staff')->index()->after('password');
            $table->boolean('is_super_admin')->default(false)->index()->after('user_type');
            $table->boolean('is_active')->default(true)->index()->after('is_super_admin');
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('is_active');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->timestamp('last_login_at')->nullable()->after('locked_until');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->text('mfa_secret')->nullable()->after('last_login_ip');
            $table->text('mfa_recovery_codes')->nullable()->after('mfa_secret');
            $table->boolean('mfa_enabled')->default(false)->after('mfa_recovery_codes');
            $table->timestamp('mfa_confirmed_at')->nullable()->after('mfa_enabled');
            $table->string('avatar_path')->nullable()->after('mfa_confirmed_at');
            $table->timestamp('dpdp_consent_at')->nullable()->after('avatar_path');
            $table->string('dpdp_consent_version', 20)->nullable()->after('dpdp_consent_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'uuid', 'mobile', 'mobile_verified_at', 'user_type', 'is_super_admin',
                'is_active', 'failed_login_attempts', 'locked_until', 'last_login_at',
                'last_login_ip', 'mfa_secret', 'mfa_recovery_codes', 'mfa_enabled',
                'mfa_confirmed_at', 'avatar_path', 'dpdp_consent_at', 'dpdp_consent_version',
            ]);
        });
    }
};
