<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_view_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('entity', 64);
            $table->foreignId('list_view_config_id')->nullable()->constrained('list_view_configs')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'entity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_view_preferences');
    }
};
