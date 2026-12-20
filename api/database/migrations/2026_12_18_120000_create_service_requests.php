<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_request_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('title');
            $table->text('description');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('service_site_id')->nullable()->constrained('service_sites')->restrictOnDelete();
            $table->string('reporter_name');
            $table->string('reporter_email')->nullable();
            $table->string('reporter_phone')->nullable();
            $table->string('channel');
            $table->timestamp('received_at');
            $table->string('status');
            $table->text('internal_notes')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
            $table->index('service_site_id');
            $table->index('channel');
            $table->index('received_at');
        });

        Schema::create('service_request_work_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained('service_requests')->cascadeOnDelete();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['service_request_id', 'work_order_id'], 'service_request_work_order_unique');
            $table->index('work_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_work_order');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('service_request_sequences');
    }
};
