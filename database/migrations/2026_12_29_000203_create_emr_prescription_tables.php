<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->date('consultation_date')->index();
            $table->text('symptoms')->nullable();
            $table->text('clinical_observations')->nullable();
            $table->text('diagnosis_summary')->nullable();
            $table->text('treatment_plan')->nullable();
            $table->text('investigations_recommended')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->text('follow_up_notes')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 30)->default('in_progress'); // in_progress | completed
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'patient_id', 'consultation_date'], 'consult_patient_date_idx');
        });

        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('consultation_id')->constrained('consultations')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('icd_code', 30)->nullable();
            $table->string('label', 200);
            $table->string('severity', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('prescription_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('name', 150);
            $table->string('diagnosis_hint', 200)->nullable();
            $table->json('items');
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('consultations')->nullOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('prescription_number', 50);
            $table->date('prescription_date')->index();
            $table->text('diagnosis')->nullable();
            $table->text('investigations')->nullable();
            $table->text('advice')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('status', 30)->default('draft')->index(); // draft | finalized | dispensed
            $table->timestamp('authorized_at')->nullable();
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pharmacy_invoice_ref', 80)->nullable();
            $table->timestamp('dispensed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'prescription_number']);
        });

        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->unsignedBigInteger('medicine_id')->nullable()->index(); // Optional link to Phase 2 medicines table
            $table->string('medicine_name', 200);
            $table->string('generic_name', 200)->nullable();
            $table->string('strength', 80)->nullable();
            $table->string('dosage', 80)->nullable(); // e.g. 1-0-1
            $table->string('frequency', 80)->nullable(); // e.g. Twice Daily
            $table->string('duration', 60)->nullable(); // e.g. 5 days
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('route', 50)->default('Oral');
            $table->string('food_instruction', 60)->default('After Food');
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('follow_up_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('consultations')->nullOnDelete();
            $table->date('due_date')->index();
            $table->string('status', 30)->default('pending'); // pending | booked | completed | missed
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_records');
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('prescription_templates');
        Schema::dropIfExists('diagnoses');
        Schema::dropIfExists('consultations');
    }
};
