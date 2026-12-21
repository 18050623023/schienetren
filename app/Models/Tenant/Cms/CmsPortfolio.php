<?php

declare(strict_types=1);

namespace App\Models\Tenant\Cms;

use App\Enums\TenantFeature;
use App\Models\Tenant\User;
use App\Policies\Tenant\CmsPortfolioPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Model Portfolio / Galeri Karya website publik tenant.
 * Menangani feature gating `CMS_PORTFOLIO`, sanitasi HTML RichEditor (anti-XSS),
 * validasi skema URL proyek, serta pembersihan otomatis file gambar di storage tenant.
 */
#[UsePolicy(CmsPortfolioPolicy::class)]
class CmsPortfolio extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $table = 'cms_portfolios';

    protected $fillable = [
        'cms_category_id',
        'created_by',
        'title',
        'slug',
        'summary',
        'content',
        'thumbnail',
        'gallery',
        'client_name',
        'project_url',
        'tags',
        'is_featured',
        'status',
        'published_at',
        'sort_order',
    ];

    protected $casts = [
        'gallery' => 'array',
        'tags' => 'array',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    /**
     * Menyimpan daftar file lama yang harus dihapus setelah proses update DB berhasil.
     *
     * @var list<string>
     */
    protected array $pendingDeletedMedia = [];

    protected static function booted(): void
    {
        static::creating(function (self $portfolio): void {
            abort_unless(tenant()?->hasFeatureCode(TenantFeature::CMS_PORTFOLIO), 403);

            if ($portfolio->created_by === null) {
                $userId = Auth::guard('tenant')->id() ?? Auth::id();
                if (is_numeric($userId)) {
                    $portfolio->created_by = (int) $userId;
                }
            }
        });

        static::saving(function (self $portfolio): void {
            $portfolio->title = trim((string) $portfolio->title);
            $portfolio->slug = blank($portfolio->slug)
                ? static::generateUniqueSlug($portfolio->title, $portfolio->id)
                : (Str::slug((string) $portfolio->slug) ?: 'portfolio');

            // Sanitasi konten RichEditor saat simpan agar bebas payload XSS di halaman publik
            $portfolio->content = static::sanitizeContent((string) $portfolio->content);
            $portfolio->project_url = static::sanitizeProjectUrl($portfolio->project_url);

            // Pastikan kategori yang dipilih memang bertipe 'portfolio', bukan kategori modul lain
            if ($portfolio->cms_category_id !== null) {
                $isValidCategory = CmsCategory::query()
                    ->forPortfolio()
                    ->whereKey($portfolio->cms_category_id)
                    ->exists();

                if (! $isValidCategory) {
                    throw ValidationException::withMessages([
                        'cms_category_id' => __('Selected category is not a valid portfolio category.'),
                    ]);
                }
            }

            $portfolio->gallery = static::normalizeStringList($portfolio->gallery);
            $portfolio->tags = static::normalizeStringList($portfolio->tags);

            if ($portfolio->status === self::STATUS_PUBLISHED && $portfolio->published_at === null) {
                $portfolio->published_at = now();
            }
        });

        static::updating(function (self $portfolio): void {
            $oldFiles = $portfolio->collectMediaPaths(
                $portfolio->getOriginal('thumbnail'),
                $portfolio->getOriginal('gallery')
            );
            $newFiles = $portfolio->collectMediaPaths(
                $portfolio->thumbnail,
                $portfolio->gallery
            );

            $portfolio->pendingDeletedMedia = array_values(array_diff($oldFiles, $newFiles));
        });

        static::updated(function (self $portfolio): void {
            if ($portfolio->pendingDeletedMedia !== []) {
                static::deleteStorageFiles($portfolio->pendingDeletedMedia);
                $portfolio->pendingDeletedMedia = [];
            }
        });

        static::deleted(function (self $portfolio): void {
            static::deleteStorageFiles(
                $portfolio->collectMediaPaths($portfolio->thumbnail, $portfolio->gallery)
            );
        });
    }

    public static function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'portfolio';
        $slug = $base;
        $counter = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q): Builder => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Bersihkan HTML RichEditor memakai Symfony HtmlSanitizer bawaan Laravel/Filament.
     */
    public static function sanitizeContent(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        return trim(Str::sanitizeHtml($raw));
    }

    /**
     * Tolak skema berbahaya (seperti `javascript:` atau `data:`); hanya izinkan `http` dan `https`.
     */
    public static function sanitizeProjectUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true) || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            throw ValidationException::withMessages([
                'project_url' => __('Project URL must be a valid http:// or https:// address.'),
            ]);
        }

        return $trimmed;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => __('Draft'),
            self::STATUS_PUBLISHED => __('Published'),
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where(fn (Builder $q): Builder => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CmsCategory::class, 'cms_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function sanitizedContent(): string
    {
        return static::sanitizeContent($this->content);
    }

    public function thumbnailUrl(): ?string
    {
        return static::resolvePublicAssetUrl($this->thumbnail);
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(): array
    {
        $urls = [];
        foreach ((array) $this->gallery as $path) {
            $url = static::resolvePublicAssetUrl($path);
            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    protected static function resolvePublicAssetUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        return Storage::disk('public')->exists($trimmed)
            ? tenant_asset($trimmed)
            : null;
    }

    /**
     * @return list<string>|null
     */
    protected static function normalizeStringList(mixed $items): ?array
    {
        if (is_string($items) && $items !== '') {
            $decoded = json_decode($items, true);
            $items = is_array($decoded) ? $decoded : [$items];
        }

        if (! is_array($items)) {
            return null;
        }

        $normalized = array_values(array_unique(array_filter(
            array_map(static fn (mixed $item): string => is_scalar($item) ? trim((string) $item) : '', $items),
            static fn (string $item): bool => $item !== ''
        )));

        return $normalized === [] ? null : $normalized;
    }

    /**
     * @return list<string>
     */
    protected function collectMediaPaths(mixed $thumbnail, mixed $gallery): array
    {
        $paths = [];
        if (is_string($thumbnail) && trim($thumbnail) !== '') {
            $paths[] = trim($thumbnail);
        }

        foreach ((array) static::normalizeStringList($gallery) as $path) {
            $paths[] = $path;
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  list<string>  $paths
     */
    protected static function deleteStorageFiles(array $paths): void
    {
        $disk = Storage::disk('public');
        foreach ($paths as $path) {
            if ($path !== '' && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
