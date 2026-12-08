<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insight_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision')->default(0);
            $table->json('definition');
            $table->json('presentation');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insight_states');
    }
};
