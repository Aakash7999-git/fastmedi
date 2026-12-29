<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('short_code', 30)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('website')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('medicine_categories')->nullOnDelete();
            $table->foreignId('manufacturer_id')->nullable()->constrained('manufacturers')->nullOnDelete();
            $table->string('name', 200);
            $table->string('generic_name', 200)->nullable()->index();
            $table->string('brand_name', 160)->nullable();
            $table->text('composition')->nullable();
            $table->string('dosage_form', 80)->nullable(); // Tablet, Capsule, Syrup, Injection, Cream...
            $table->string('strength', 80)->nullable(); // e.g. 500mg, 650mg
            $table->string('unit_type', 40)->default('Strip'); // Strip, Bottle, Vial, Box, Piece
            $table->string('pack_size', 60)->nullable(); // e.g. 10x10, 100ml
            $table->string('hsn_code', 20)->nullable()->index();
            $table->decimal('gst_rate', 5, 2)->default(12.00);
            $table->decimal('mrp', 12, 2)->default(0.00);
            $table->decimal('purchase_price', 12, 2)->default(0.00);
            $table->decimal('selling_price', 12, 2)->default(0.00);
            $table->string('barcode', 80)->nullable()->index();
            $table->string('image_path')->nullable();
            $table->string('prescription_category', 30)->default('OTC')->index(); // OTC, Rx, H, H1, X
            $table->boolean('is_restricted')->default(false);
            $table->string('storage_instructions', 255)->nullable();
            $table->text('description')->nullable();
            $table->integer('low_stock_threshold')->default(10);
            $table->integer('reorder_level')->default(20);
            $table->integer('max_stock_level')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'barcode']);
            $table->index(['tenant_id', 'name']);
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('company_name', 180)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('mobile', 25)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('gstin', 20)->nullable()->index();
            $table->string('drug_license_number', 100)->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->decimal('opening_balance', 14, 2)->default(0.00);
            $table->decimal('current_balance', 14, 2)->default(0.00); // positive = payable to supplier
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('manufacturers');
        Schema::dropIfExists('medicine_categories');
    }
};
