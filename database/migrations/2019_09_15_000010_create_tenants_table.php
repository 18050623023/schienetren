<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            // $table->softDeletes();
            $table->string('id')->primary();

            // your custom columns may go here
            $table->string('business_name')->nullable();
            $table->foreignId('user_id')
                  ->constrained() // Membuat foreign key ke tabel 'users' (secara default)
                  ->unique()      // PENTING: Untuk memastikan relasi One-to-One
                  ->onDelete('cascade'); // Opsional: Hapus profile jika user dihapus
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->json('data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
}
