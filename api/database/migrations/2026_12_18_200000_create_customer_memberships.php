<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('access_level');
            $table->timestamps();
            $table->unique('user_id');
            $table->index(['customer_id', 'access_level']);
        });

        Schema::create('customer_membership_service_site', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_membership_id')->constrained('customer_memberships')->cascadeOnDelete();
            $table->foreignId('service_site_id')->constrained('service_sites')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_membership_id', 'service_site_id'], 'membership_site_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_membership_service_site');
        Schema::dropIfExists('customer_memberships');
    }
};
