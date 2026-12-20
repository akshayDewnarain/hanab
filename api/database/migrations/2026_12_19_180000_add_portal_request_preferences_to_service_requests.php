<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('request_type')->nullable()->after('channel');
            $table->date('preferred_service_date')->nullable()->after('request_type');
            $table->string('preferred_time_window')->nullable()->after('preferred_service_date');
            $table->index('request_type');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex(['request_type']);
            $table->dropColumn(['request_type', 'preferred_service_date', 'preferred_time_window']);
        });
    }
};
