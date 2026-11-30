<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenants', 'store_mode')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->string('store_mode', 20)->default('service')->after('business_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'store_mode')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropColumn('store_mode');
            });
        }
    }
};
