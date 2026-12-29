<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_portal_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('preferred_language', 20)->default('en');
            $table->boolean('email_notifications')->default(true);
            $table->boolean('sms_notifications')->default(false);
            $table->boolean('whatsapp_notifications')->default(false);
            $table->boolean('appointment_reminders')->default(true);
            $table->boolean('report_alerts')->default(true);
            $table->boolean('order_updates')->default(true);
            $table->timestamps();
        });

        Schema::create('patient_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 60)->default('Home');
            $table->text('address_line');
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('pin_code', 12);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('patient_dependents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('guardian_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->string('relationship', 50); // Child, Parent, Spouse, Guardian Ward
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->boolean('authorization_confirmed')->default(false);
            $table->timestamp('authorized_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('patient_online_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('order_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete(); // Pharmacy tenant
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('dependent_id')->nullable()->constrained('patient_dependents')->nullOnDelete();
            $table->string('fulfillment_type', 20)->default('delivery'); // delivery | pickup
            $table->text('delivery_address')->nullable();
            $table->string('prescription_file_path')->nullable(); // Private storage path
            $table->string('prescription_original_name')->nullable();
            $table->boolean('requires_prescription')->default(false);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('delivery_charge', 10, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);
            $table->string('payment_method', 30)->default('cod'); // cod | upi | card | netbanking
            $table->string('payment_status', 30)->default('pending'); // pending | paid | refunded
            $table->string('status', 40)->default('order_placed')->index();
            // order_placed | awaiting_verification | accepted | preparing | ready_for_pickup | out_for_delivery | delivered | cancelled
            $table->string('cancellation_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('patient_online_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('patient_online_orders')->cascadeOnDelete();
            $table->unsignedBigInteger('medicine_id')->index();
            $table->string('medicine_name', 200);
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('gst_rate', 5, 2)->default(12.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
            $table->boolean('is_restricted')->default(false);
            $table->timestamps();
        });

        Schema::create('patient_support_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('ticket_number', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 60);
            $table->string('subject', 180);
            $table->string('priority', 20)->default('normal'); // normal | high
            $table->string('status', 30)->default('open')->index(); // open | in_progress | resolved | closed
            $table->timestamps();
        });

        Schema::create('patient_support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('patient_support_tickets')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->string('attachment_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_support_messages');
        Schema::dropIfExists('patient_support_tickets');
        Schema::dropIfExists('patient_online_order_items');
        Schema::dropIfExists('patient_online_orders');
        Schema::dropIfExists('patient_dependents');
        Schema::dropIfExists('patient_addresses');
        Schema::dropIfExists('patient_portal_preferences');
    }
};
