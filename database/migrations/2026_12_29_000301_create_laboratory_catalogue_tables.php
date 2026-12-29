<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratory_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('license_number', 100)->nullable();
            $table->string('nabl_number', 100)->nullable();
            $table->string('authorized_signatory_name', 150)->nullable();
            $table->string('authorized_signatory_reg', 100)->nullable();
            $table->string('order_prefix', 20)->default('LAB-');
            $table->unsignedInteger('next_order_number')->default(1001);
            $table->string('sample_prefix', 20)->default('SMP-');
            $table->unsignedInteger('next_sample_number')->default(1001);
            $table->string('report_prefix', 20)->default('RPT-');
            $table->unsignedInteger('next_report_number')->default(1001);
            $table->decimal('home_collection_fee', 10, 2)->default(100.00);
            $table->decimal('default_tax_rate', 5, 2)->default(0.00);
            $table->boolean('home_collection_enabled')->default(true);
            $table->text('report_footer')->nullable();
            $table->timestamps();
        });

        Schema::create('laboratory_tests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->string('category', 80)->index(); // Hematology, Biochemistry, Thyroid, etc.
            $table->text('description')->nullable();
            $table->string('sample_type', 60)->default('Blood (EDTA)');
            $table->string('container_type', 60)->default('Purple Top Tube');
            $table->string('required_volume', 40)->nullable();
            $table->text('collection_instructions')->nullable();
            $table->unsignedSmallInteger('turnaround_hours')->default(24);
            $table->decimal('price', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('laboratory_test_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('test_id')->constrained('laboratory_tests')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('result_type', 30)->default('numeric'); // numeric | text | boolean | qualitative
            $table->string('unit', 40)->nullable();
            $table->decimal('ref_min', 12, 4)->nullable();
            $table->decimal('ref_max', 12, 4)->nullable();
            $table->decimal('ref_male_min', 12, 4)->nullable();
            $table->decimal('ref_male_max', 12, 4)->nullable();
            $table->decimal('ref_female_min', 12, 4)->nullable();
            $table->decimal('ref_female_max', 12, 4)->nullable();
            $table->decimal('critical_low', 12, 4)->nullable();
            $table->decimal('critical_high', 12, 4)->nullable();
            $table->string('reference_text', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('laboratory_test_packages', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('laboratory_package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('laboratory_test_packages')->cascadeOnDelete();
            $table->foreignId('test_id')->constrained('laboratory_tests')->cascadeOnDelete();
            $table->unique(['package_id', 'test_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratory_package_items');
        Schema::dropIfExists('laboratory_test_packages');
        Schema::dropIfExists('laboratory_test_parameters');
        Schema::dropIfExists('laboratory_tests');
        Schema::dropIfExists('laboratory_profiles');
    }
};
