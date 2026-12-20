<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planned_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('service_site_id')->constrained('service_sites')->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('planned_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'planned_date']);
            $table->index('service_site_id');
            $table->index('planned_date');
        });

        Schema::create('planned_maintenance_work_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planned_maintenance_id')->constrained('planned_maintenances')->cascadeOnDelete();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['planned_maintenance_id', 'work_order_id'], 'planned_maintenance_work_order_unique');
            $table->index('work_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planned_maintenance_work_order');
        Schema::dropIfExists('planned_maintenances');
    }
};
