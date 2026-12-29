<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('registration_number', 100)->nullable();
            $table->string('medical_council', 120)->nullable();
            $table->unsignedSmallInteger('default_slot_minutes')->default(15);
            $table->decimal('default_registration_fee', 12, 2)->default(0.00);
            $table->string('invoice_prefix', 20)->default('CLN-');
            $table->unsignedInteger('next_invoice_number')->default(1001);
            $table->string('prescription_prefix', 20)->default('RX-');
            $table->unsignedInteger('next_prescription_number')->default(1001);
            $table->json('holidays')->nullable();
            $table->boolean('allow_walk_ins')->default(true);
            $table->boolean('allow_online_booking')->default(false);
            $table->boolean('pharmacy_integration_enabled')->default(true);
            $table->text('prescription_footer')->nullable();
            $table->timestamps();
        });

        Schema::create('hospital_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('cea_license_number', 100)->nullable();
            $table->string('nabh_number', 100)->nullable();
            $table->string('bmw_authorization_number', 100)->nullable();
            $table->unsignedInteger('total_bed_capacity')->default(0);
            $table->string('admission_prefix', 20)->default('IPD-');
            $table->unsignedInteger('next_admission_number')->default(1001);
            $table->string('emergency_contact', 30)->nullable();
            $table->json('visiting_hours')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 30);
            $table->string('head_name', 120)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('consultation_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('room_number', 30);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'branch_id', 'room_number'], 'room_unique_per_branch');
        });

        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consultation_room_id')->nullable()->constrained('consultation_rooms')->nullOnDelete();
            $table->string('name', 150);
            $table->string('photo_path')->nullable();
            $table->string('qualifications', 200);
            $table->string('specialization', 150)->index();
            $table->string('registration_number', 100);
            $table->string('registration_council', 150)->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->string('phone', 25)->nullable();
            $table->string('email')->nullable();
            $table->decimal('consultation_fee', 12, 2)->default(0.00);
            $table->decimal('follow_up_fee', 12, 2)->default(0.00);
            $table->unsignedSmallInteger('slot_duration_minutes')->default(15);
            $table->string('signature_text', 150)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'registration_number'], 'doctor_reg_unique_per_tenant');
        });

        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0=Sunday .. 6=Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_duration_minutes')->default(15);
            $table->unsignedSmallInteger('max_patients')->default(40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['doctor_id', 'day_of_week']);
        });

        Schema::create('doctor_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_leaves');
        Schema::dropIfExists('doctor_schedules');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('consultation_rooms');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('hospital_profiles');
        Schema::dropIfExists('clinic_profiles');
    }
};
