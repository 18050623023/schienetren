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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['base', 'addon'])->default('base'); // base or addon
            $table->string('name');
            $table->decimal('price', 15, 2);
            $table->integer('duration')->default(1);
            $table->enum('duration_unit', ['forever', 'one_time', 'day', 'week', 'month', 'year'])->default('month');
            $table->json('features')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
