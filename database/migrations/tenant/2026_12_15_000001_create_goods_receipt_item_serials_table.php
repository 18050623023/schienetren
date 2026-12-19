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
        Schema::create('goods_receipt_item_serials', function (Blueprint $table) {
            $table->id();

            // Merujuk eksplisit ke nama tabel eksisting 'goods_receipts_items' (bentuk jamak).
            $table->foreignId('goods_receipt_item_id')
                ->constrained('goods_receipts_items')
                ->cascadeOnDelete();

            $table->string('serial_number')->index();

            // Diisi otomatis saat dokumen Goods Receipt di-posting ke product_serials.
            $table->foreignId('product_serial_id')
                ->nullable()
                ->constrained('product_serials')
                ->nullOnDelete();

            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['goods_receipt_item_id', 'serial_number'], 'gr_item_serials_item_sn_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_item_serials');
    }
};
