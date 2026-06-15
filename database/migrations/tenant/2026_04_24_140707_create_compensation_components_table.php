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
        Schema::create('compensation_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compensation_package_id')->constrained('compensation_packages')->onDelete('cascade');
            $table->string('name'); // base_salary, repair_commission
            $table->string('type', 30); // salary, bonus
            $table->string('calc_type', 30); // fixed, percentage
            $table->integer('value');
            $table->string('based_on', 50); //repair, pos, production
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compensation_components');
    }
};
