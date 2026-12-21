<?php

declare(strict_types=1);

namespace App\Models\Tenant\Cms;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Model kategori konten CMS tenant (`portfolio` dan `post`), terpisah sepenuhnya
 * dari tabel `categories` milik inventori/produk agar tidak saling bercampur.
 */
class CmsCategory extends Model
{
    public const TYPE_PORTFOLIO = 'portfolio';

    public const TYPE_POST = 'post';

    protected $table = 'cms_categories';

    protected $fillable = [
        'type',
        'name',
        'slug',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            $category->type = trim((string) ($category->type ?: self::TYPE_PORTFOLIO));
            $category->name = trim((string) $category->name);

            if (blank($category->slug)) {
                $category->slug = static::generateUniqueSlug($category->name, $category->type, $category->id);
            } else {
                $category->slug = Str::slug((string) $category->slug) ?: 'category';
            }
        });
    }

    /**
     * Buat slug unik otomatis di dalam scope `type` yang sama saat field slug tidak diisi manual.
     */
    public static function generateUniqueSlug(string $source, string $type, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            static::query()
                ->where('type', $type)
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q): Builder => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function scopeForPortfolio(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PORTFOLIO);
    }

    public function scopeForPost(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_POST);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function portfolios(): HasMany
    {
        return $this->hasMany(CmsPortfolio::class, 'cms_category_id');
    }
}
