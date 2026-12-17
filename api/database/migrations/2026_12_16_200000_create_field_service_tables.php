<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('reference')->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('is_active');
        });

        Schema::create('service_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('name');
            $table->string('street');
            $table->string('postal_code');
            $table->string('city');
            $table->string('country', 2)->default('NL');
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['customer_id', 'is_active']);
        });

        Schema::create('work_order_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('service_site_id')->constrained('service_sites')->restrictOnDelete();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('customer_reference')->nullable();
            $table->string('type');
            $table->string('priority');
            $table->string('status');
            $table->string('source');
            $table->date('requested_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('site_name')->nullable();
            $table->string('site_street')->nullable();
            $table->string('site_postal_code')->nullable();
            $table->string('site_city')->nullable();
            $table->string('site_country', 2)->nullable();
            $table->timestamps();
            $table->index(['status', 'priority']);
            $table->index('customer_id');
            $table->index('due_date');
        });

        Schema::create('service_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('status');
            $table->timestamp('planned_start')->nullable();
            $table->timestamp('planned_end')->nullable();
            $table->timestamp('actual_start')->nullable();
            $table->timestamp('actual_end')->nullable();
            $table->text('notes')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamps();
            $table->index(['work_order_id', 'planned_start']);
        });

        Schema::create('visit_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_visit_id')->constrained('service_visits')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('role');
            $table->timestamp('assigned_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->unique(['service_visit_id', 'employee_id']);
            $table->index('employee_id');
        });

        Schema::create('work_order_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('service_visit_id')->nullable()->constrained('service_visits')->nullOnDelete();
            $table->string('name');
            $table->string('unit')->default('stuks');
            $table->decimal('planned_quantity', 12, 2)->default(0);
            $table->decimal('used_quantity', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('catalog_reference')->nullable();
            $table->timestamps();
            $table->index('work_order_id');
        });

        Schema::create('work_order_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('service_visit_id')->nullable()->constrained('service_visits')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status');
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('completed_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['work_order_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_tasks');
        Schema::dropIfExists('work_order_materials');
        Schema::dropIfExists('visit_assignments');
        Schema::dropIfExists('service_visits');
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('work_order_sequences');
        Schema::dropIfExists('service_sites');
        Schema::dropIfExists('customers');
    }
};
