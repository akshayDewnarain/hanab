<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('session_id');
            $table->foreignUuid('parent_run_id')->nullable()->constrained('dashboard_runs')->nullOnDelete();
            $table->string('origin', 20);
            $table->text('prompt');
            $table->string('interpreter', 40);
            $table->string('interpreter_version', 40);
            $table->string('intent', 120)->nullable();
            $table->string('model', 80)->nullable();
            $table->string('prompt_template_version', 40)->nullable();
            $table->unsignedTinyInteger('schema_version')->default(1);
            $table->string('definition_kind', 16)->nullable();
            $table->json('structured_query')->nullable();
            $table->json('visualization_config')->nullable();
            $table->string('status', 32);
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 200)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('status');
            $table->index('session_id');
            $table->index('origin');
            $table->index('created_at');
        });

        Schema::create('dashboard_ai_traces', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('dashboard_run_id')->unique()->constrained('dashboard_runs')->cascadeOnDelete();
            $table->string('model', 80)->nullable();
            $table->json('request_payload');
            $table->json('response_payload');
            $table->json('token_usage')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('expires_at')->index();
        });

        Schema::create('dashboard_run_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('dashboard_run_id')->constrained('dashboard_runs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('positive');
            $table->string('reason', 40)->nullable();
            $table->string('comment', 500)->nullable();
            $table->timestamps();

            $table->unique(['dashboard_run_id', 'user_id']);
        });

        Schema::create('saved_dashboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('dashboard_run_id')->nullable()->constrained('dashboard_runs')->nullOnDelete();
            $table->string('title', 80);
            $table->string('description', 500)->nullable();
            $table->string('definition_kind', 16);
            $table->json('definition');
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_dashboards');
        Schema::dropIfExists('dashboard_run_feedback');
        Schema::dropIfExists('dashboard_ai_traces');
        Schema::dropIfExists('dashboard_runs');
    }
};
