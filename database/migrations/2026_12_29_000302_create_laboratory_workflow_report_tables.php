<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratory_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('referring_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('referring_doctor_name', 150)->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('clinic_invoices')->nullOnDelete(); // Reuses unified billing
            $table->string('order_number', 50);
            $table->date('order_date')->index();
            $table->string('booking_source', 30)->default('walk_in'); // walk_in | doctor | hospital | online | home_collection | corporate | emergency
            $table->string('priority', 20)->default('normal'); // normal | urgent | stat
            $table->string('status', 40)->default('booked')->index();
            $table->decimal('subtotal', 14, 2)->default(0.00);
            $table->decimal('discount_amount', 14, 2)->default(0.00);
            $table->decimal('tax_amount', 14, 2)->default(0.00);
            $table->decimal('home_collection_fee', 10, 2)->default(0.00);
            $table->decimal('grand_total', 14, 2)->default(0.00);
            $table->boolean('has_critical_result')->default(false)->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'order_number']);
        });

        Schema::create('laboratory_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('laboratory_orders')->cascadeOnDelete();
            $table->foreignId('test_id')->constrained('laboratory_tests')->restrictOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('laboratory_test_packages')->nullOnDelete();
            $table->string('test_name', 180);
            $table->decimal('price', 12, 2)->default(0.00);
            $table->string('status', 30)->default('pending'); // pending | processing | resulted | verified | approved
            $table->foreignId('assigned_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('laboratory_samples', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('laboratory_orders')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('sample_code', 50);
            $table->string('barcode_value', 80)->index();
            $table->string('sample_type', 60);
            $table->string('container_type', 60)->nullable();
            $table->string('collection_location', 100)->default('Lab Center');
            $table->string('condition', 60)->default('Good');
            $table->string('status', 40)->default('collection_pending')->index();
            // collection_pending | collected | received | accepted | rejected | processing | result_entry | verification | approved | released
            $table->string('rejection_reason', 255)->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('collected_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'sample_code']);
        });

        Schema::create('laboratory_sample_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('sample_id')->constrained('laboratory_samples')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('performed_at')->useCurrent();
        });

        Schema::create('laboratory_result_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('laboratory_orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('laboratory_order_items')->cascadeOnDelete();
            $table->foreignId('parameter_id')->nullable()->constrained('laboratory_test_parameters')->nullOnDelete();
            $table->string('parameter_name', 150);
            $table->string('result_value', 255)->nullable();
            $table->decimal('numeric_value', 14, 4)->nullable();
            $table->string('unit', 40)->nullable();
            $table->string('reference_range_label', 120)->nullable();
            $table->string('flag', 20)->default('normal')->index(); // normal | low | high | critical | na
            $table->text('comments')->nullable();
            $table->string('previous_value', 255)->nullable();
            $table->string('amendment_reason', 255)->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('entered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('laboratory_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('laboratory_orders')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('report_number', 50);
            $table->string('verification_token', 64)->unique();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 30)->default('draft')->index(); // draft | pending_approval | approved | released | rejected
            $table->text('clinical_comments')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'report_number']);
        });

        Schema::create('laboratory_report_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('report_id')->constrained('laboratory_reports')->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('action', 40); // generated | approved | released | amended | rejected
            $table->string('reason', 255)->nullable();
            $table->json('snapshot')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratory_report_versions');
        Schema::dropIfExists('laboratory_reports');
        Schema::dropIfExists('laboratory_result_parameters');
        Schema::dropIfExists('laboratory_sample_events');
        Schema::dropIfExists('laboratory_samples');
        Schema::dropIfExists('laboratory_order_items');
        Schema::dropIfExists('laboratory_orders');
    }
};
