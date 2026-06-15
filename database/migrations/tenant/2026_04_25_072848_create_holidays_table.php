<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('holiday_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
            $table->string('name');
            $table->enum('type', ['national', 'company', 'branch'])->default('national');
            $table->enum('repeat', ['yearly', 'monthly', 'one_time'])->default('yearly');
            $table->integer('month')->nullable();
            $table->integer('day')->nullable();
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
            $table->foreignId('holiday_template_id')->nullable()->constrained('holiday_templates')->onDelete('cascade');
            $table->string('name');
            $table->date('date')->nullable();
            $table->enum('type', ['national', 'company', 'branch'])->default('national');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_generated')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('holiday_templates');
        Schema::dropIfExists('holidays');
    }
};
