<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratory_home_collections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('laboratory_orders')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('address');
            $table->date('preferred_date')->index();
            $table->time('slot_start');
            $table->time('slot_end');
            $table->decimal('travel_charge', 10, 2)->default(0.00);
            $table->string('status', 30)->default('assigned')->index(); // assigned | accepted | on_the_way | arrived | collected | cancelled | rescheduled
            $table->text('notes')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'assigned_staff_id', 'preferred_date'], 'hc_staff_slot_idx');
        });

        Schema::create('laboratory_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('equipment_code', 40);
            $table->string('name', 150);
            $table->string('department', 80)->nullable();
            $table->string('manufacturer', 120)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->date('last_calibrated_at')->nullable();
            $table->date('next_maintenance_due')->nullable();
            $table->string('status', 30)->default('operational'); // operational | maintenance | out_of_service
            $table->timestamps();

            $table->unique(['tenant_id', 'equipment_code']);
        });

        Schema::create('laboratory_quality_controls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('laboratory_equipment')->nullOnDelete();
            $table->foreignId('test_id')->nullable()->constrained('laboratory_tests')->nullOnDelete();
            $table->string('control_lot', 80);
            $table->string('expected_range', 100);
            $table->string('observed_value', 100);
            $table->string('status', 20)->default('passed'); // passed | warning | failed
            $table->text('corrective_action')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('laboratory_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->string('category', 60)->default('Reagent'); // Reagent | Kit | Tube | Consumable
            $table->string('unit', 30)->default('Pack');
            $table->string('batch_number', 80)->nullable();
            $table->date('expiry_date')->nullable();
            $table->integer('quantity')->default(0);
            $table->integer('low_stock_threshold')->default(10);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['tenant_id', 'branch_id', 'code'], 'lab_inv_code_unique');
        });

        Schema::create('laboratory_inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('laboratory_inventory_items')->cascadeOnDelete();
            $table->string('type', 30); // purchase | consumption | adjustment
            $table->integer('quantity_change');
            $table->integer('balance_after');
            $table->string('remarks', 255)->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratory_inventory_transactions');
        Schema::dropIfExists('laboratory_inventory_items');
        Schema::dropIfExists('laboratory_quality_controls');
        Schema::dropIfExists('laboratory_equipment');
        Schema::dropIfExists('laboratory_home_collections');
    }
};
