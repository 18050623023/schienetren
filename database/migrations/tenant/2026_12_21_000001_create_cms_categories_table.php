<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel kategori khusus modul CMS (terpisah dari tabel `categories` milik Produk/Jasa).
     * Kolom `type` memisahkan kategori Portfolio ('portfolio') dan Blog/Post ('post') di UI.
     */
    public function up(): void
    {
        Schema::create('cms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32)->index();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['type', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_categories');
    }
};
