<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insight_states', function (Blueprint $table) {
            $table->json('datasets')->nullable()->after('presentation');
        });
    }

    public function down(): void
    {
        Schema::table('insight_states', function (Blueprint $table) {
            $table->dropColumn('datasets');
        });
    }
};
