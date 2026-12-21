<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel item Portfolio / Galeri Karya untuk website publik tenant (fitur add-on `cms_portfolio`).
     */
    public function up(): void
    {
        Schema::create('cms_portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cms_category_id')
                ->nullable()
                ->constrained('cms_categories')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('summary')->nullable();
            $table->longText('content');
            $table->string('thumbnail');
            $table->json('gallery')->nullable();
            $table->string('client_name', 150)->nullable();
            $table->string('project_url', 500)->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_portfolios');
    }
};
