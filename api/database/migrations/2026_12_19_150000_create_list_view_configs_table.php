<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_view_configs', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 64);
            $table->string('name', 80);
            $table->string('description', 500)->nullable();
            $table->string('scope', 16);
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->json('configuration');
            $table->boolean('is_default')->default(false);
            $table->string('default_for_entity', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['entity', 'scope']);
            $table->index(['entity', 'user_id']);
            $table->index(['user_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_view_configs');
    }
};
