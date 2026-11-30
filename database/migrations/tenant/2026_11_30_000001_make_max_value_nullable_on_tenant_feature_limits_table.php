<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_feature_limits') && Schema::hasColumn('tenant_feature_limits', 'max_value')) {
            Schema::table('tenant_feature_limits', function (Blueprint $table) {
                $table->string('max_value', 50)->nullable()->comment('Batas kuota/hak akses yang di-push dari Central DB')->change();
            });
        }
    }

    public function down(): void
    {
        // Sengaja dikosongkan agar rollback tidak gagal apabila sudah ada nilai NULL (unlimited).
    }
};
