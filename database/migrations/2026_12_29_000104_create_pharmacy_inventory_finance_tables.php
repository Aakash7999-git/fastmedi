<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->string('type', 40)->index(); // purchase | sale | sales_return | purchase_return | adjustment | transfer_out | transfer_in | damaged | expired
            $table->integer('quantity_change'); // positive for in, negative for out
            $table->integer('balance_after');
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['tenant_id', 'branch_id', 'medicine_id', 'created_at'], 'inv_txn_lookup_idx');
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->string('adjustment_type', 30); // increase | decrease | damaged | expired | verification
            $table->integer('quantity_before');
            $table->integer('quantity_change');
            $table->integer('quantity_after');
            $table->string('reason', 255);
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('transfer_number', 50);
            $table->foreignId('from_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('to_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('source_batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->foreignId('destination_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->integer('quantity');
            $table->string('status', 30)->default('completed')->index(); // pending | completed | cancelled
            $table->text('notes')->nullable();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transferred_at')->useCurrent();
            $table->timestamps();

            $table->unique(['tenant_id', 'transfer_number']);
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->string('title', 180);
            $table->date('expense_date')->index();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30)->default('cash');
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pharmacy_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('drug_license_number', 100)->nullable();
            $table->string('pharmacist_name', 120)->nullable();
            $table->string('pharmacist_reg_number', 100)->nullable();
            $table->string('invoice_prefix', 20)->default('RX-');
            $table->unsignedInteger('next_invoice_number')->default(1001);
            $table->string('default_print_format', 20)->default('a4'); // a4 | thermal
            $table->unsignedSmallInteger('near_expiry_days')->default(90);
            $table->unsignedSmallInteger('default_low_stock_threshold')->default(10);
            $table->boolean('prices_include_gst')->default(false);
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('require_rx_for_schedule_h')->default(true);
            $table->boolean('loyalty_enabled')->default(true);
            $table->decimal('loyalty_points_per_100', 8, 2)->default(1.00);
            $table->boolean('whatsapp_alerts_enabled')->default(false);
            $table->boolean('low_stock_alerts_enabled')->default(true);
            $table->boolean('expiry_alerts_enabled')->default(true);
            $table->text('invoice_footer')->nullable();
            $table->timestamps();
        });

        Schema::create('barcode_labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->string('barcode_value', 100)->index();
            $table->string('label_title', 160);
            $table->decimal('mrp', 12, 2)->default(0.00);
            $table->string('batch_number', 80)->nullable();
            $table->date('expiry_date')->nullable();
            $table->unsignedSmallInteger('copies')->default(1);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barcode_labels');
        Schema::dropIfExists('pharmacy_settings');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('inventory_transactions');
    }
};
