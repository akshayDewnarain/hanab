<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_view_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('employees_can_create_listviews')->default(true);
            $table->boolean('employees_can_edit_listviews')->default(true);
            $table->boolean('employees_can_delete_listviews')->default(true);
            $table->boolean('employees_can_duplicate_listviews')->default(true);
            $table->boolean('employees_can_customize_columns')->default(true);
            $table->boolean('employees_can_resize_columns')->default(true);
            $table->boolean('employees_can_set_default_listview')->default(true);
            $table->unsignedInteger('employees_max_personal_listviews_per_entity')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_view_settings');
    }
};
