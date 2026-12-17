<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashboard_runs', function (Blueprint $table) {
            $table->boolean('repair_attempted')->default(false)->after('error_message');
            $table->boolean('repair_succeeded')->default(false)->after('repair_attempted');
            $table->unsignedInteger('repair_duration_ms')->nullable()->after('repair_succeeded');
            $table->json('validation_errors')->nullable()->after('repair_duration_ms');
        });

        Schema::create('dashboard_run_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('status', 32);
            $table->string('interpreter_version', 40)->default('');
            $table->string('prompt_template_version', 40)->default('');
            $table->string('model', 80)->default('');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('repair_attempted')->default(0);
            $table->unsignedInteger('repair_succeeded')->default(0);
            $table->timestamps();

            $table->unique(
                ['day', 'status', 'interpreter_version', 'prompt_template_version', 'model'],
                'dashboard_run_daily_stats_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_run_daily_stats');

        Schema::table('dashboard_runs', function (Blueprint $table) {
            $table->dropColumn([
                'repair_attempted',
                'repair_succeeded',
                'repair_duration_ms',
                'validation_errors',
            ]);
        });
    }
};
