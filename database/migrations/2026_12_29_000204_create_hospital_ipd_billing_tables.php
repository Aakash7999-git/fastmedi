<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hospital Wards, Beds, Admissions, Nursing
        Schema::create('hospital_wards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 30);
            $table->string('ward_type', 40)->default('general'); // general | semi_private | private | maternity | pediatric
            $table->decimal('daily_charge', 12, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'branch_id', 'code']);
        });

        Schema::create('hospital_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('hospital_wards')->cascadeOnDelete();
            $table->string('bed_number', 30);
            $table->decimal('daily_charge', 12, 2)->default(0.00);
            $table->string('status', 30)->default('available')->index(); // available | occupied | cleaning | maintenance
            $table->timestamps();

            $table->unique(['ward_id', 'bed_number']);
        });

        Schema::create('patient_admissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('ward_id')->constrained('hospital_wards')->restrictOnDelete();
            $table->foreignId('bed_id')->constrained('hospital_beds')->restrictOnDelete();
            $table->string('admission_number', 50);
            $table->timestamp('admitted_at')->useCurrent()->index();
            $table->date('expected_discharge_date')->nullable();
            $table->timestamp('discharged_at')->nullable();
            $table->string('status', 30)->default('admitted')->index(); // admitted | transferred | discharged
            $table->text('admission_notes')->nullable();
            $table->foreignId('admitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'admission_number']);
        });

        Schema::create('patient_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('patient_admissions')->cascadeOnDelete();
            $table->foreignId('from_ward_id')->constrained('hospital_wards')->restrictOnDelete();
            $table->foreignId('from_bed_id')->constrained('hospital_beds')->restrictOnDelete();
            $table->foreignId('to_ward_id')->constrained('hospital_wards')->restrictOnDelete();
            $table->foreignId('to_bed_id')->constrained('hospital_beds')->restrictOnDelete();
            $table->string('reason', 255)->nullable();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transferred_at')->useCurrent();
        });

        Schema::create('discharge_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('admission_id')->unique()->constrained('patient_admissions')->cascadeOnDelete();
            $table->text('final_diagnosis');
            $table->text('treatment_summary');
            $table->text('discharge_medications')->nullable();
            $table->text('follow_up_instructions')->nullable();
            $table->string('condition_at_discharge', 60)->default('Stable');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('discharged_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('nursing_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('patient_admissions')->cascadeOnDelete();
            $table->foreignId('nurse_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('shift', 20)->default('morning'); // morning | evening | night
            $table->text('note');
            $table->boolean('is_handover')->default(false);
            $table->timestamps();
        });

        Schema::create('medication_administrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('patient_admissions')->cascadeOnDelete();
            $table->foreignId('prescription_item_id')->nullable()->constrained('prescription_items')->nullOnDelete();
            $table->string('medicine_name', 200);
            $table->string('dosage', 80);
            $table->string('route', 50)->default('Oral');
            $table->timestamp('administered_at')->useCurrent();
            $table->foreignId('administered_by')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        // Clinical Services & Unified Clinic/Hospital Billing
        Schema::create('clinical_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('category', 50)->default('consultation'); // registration | consultation | procedure | investigation | room | nursing | other
            $table->string('name', 150);
            $table->string('code', 40)->nullable();
            $table->decimal('default_fee', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('clinic_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('patient_admissions')->nullOnDelete();
            $table->string('invoice_number', 50);
            $table->date('invoice_date')->index();
            $table->decimal('subtotal', 14, 2)->default(0.00);
            $table->decimal('discount_amount', 14, 2)->default(0.00);
            $table->decimal('tax_amount', 14, 2)->default(0.00);
            $table->decimal('grand_total', 14, 2)->default(0.00);
            $table->decimal('paid_amount', 14, 2)->default(0.00);
            $table->decimal('due_amount', 14, 2)->default(0.00);
            $table->string('payment_status', 30)->default('unpaid')->index(); // unpaid | partial | paid | refunded
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'invoice_number']);
        });

        Schema::create('clinic_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_invoice_id')->constrained('clinic_invoices')->cascadeOnDelete();
            $table->string('category', 50)->default('service');
            $table->string('description', 200);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('clinic_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('clinic_invoice_id')->constrained('clinic_invoices')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('receipt_number', 50);
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30); // cash | upi | card | bank_transfer | refund
            $table->string('reference_number', 100)->nullable();
            $table->timestamp('paid_at')->useCurrent();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'receipt_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_payments');
        Schema::dropIfExists('clinic_invoice_items');
        Schema::dropIfExists('clinic_invoices');
        Schema::dropIfExists('clinical_services');
        Schema::dropIfExists('medication_administrations');
        Schema::dropIfExists('nursing_notes');
        Schema::dropIfExists('discharge_summaries');
        Schema::dropIfExists('patient_transfers');
        Schema::dropIfExists('patient_admissions');
        Schema::dropIfExists('hospital_beds');
        Schema::dropIfExists('hospital_wards');
    }
};
