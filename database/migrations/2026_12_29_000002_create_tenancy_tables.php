<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 32)->unique();
            $table->string('slug', 120)->unique();
            $table->string('name');
            $table->string('business_type', 40)->index();
            $table->string('status', 40)->default('pending_verification')->index();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('primary_color', 20)->default('#0d9488');
            $table->string('secondary_color', 20)->default('#0284c7');
            $table->string('logo_path')->nullable();
            $table->string('database_connection', 60)->nullable();
            $table->string('database_name', 120)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->string('suspension_reason', 500)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_type', 'status']);
        });

        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('legal_name')->nullable();
            $table->string('display_name');
            $table->string('owner_name');
            $table->string('email');
            $table->string('mobile', 20);
            $table->string('alternate_phone', 20)->nullable();
            $table->string('website')->nullable();
            $table->text('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('state', 100)->index();
            $table->string('district', 100)->index();
            $table->string('city', 100)->index();
            $table->string('pin_code', 12);
            $table->string('country', 80)->default('India');
            $table->string('gstin', 20)->nullable()->index();
            $table->string('pan_number', 20)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->date('license_expiry_date')->nullable();
            $table->json('license_details')->nullable();
            $table->json('working_hours')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('pin_code', 12)->nullable();
            $table->string('manager_name')->nullable();
            $table->json('working_hours')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('tenant_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->boolean('is_owner')->default(false);
            $table->boolean('is_primary')->default(false);
            $table->string('status', 30)->default('active')->index();
            $table->string('employee_code', 40)->nullable();
            $table->string('designation', 100)->nullable();
            $table->date('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('business_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type', 80)->index();
            $table->string('document_label');
            $table->string('document_number', 120)->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->date('issued_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'document_type']);
        });

        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('group', 60)->default('general')->index();
            $table->string('key', 120);
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->timestamps();

            $table->unique(['tenant_id', 'group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('business_documents');
        Schema::dropIfExists('tenant_users');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('business_profiles');
        Schema::dropIfExists('tenants');
    }
};
