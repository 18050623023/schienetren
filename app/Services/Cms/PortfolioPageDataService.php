<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Enums\TenantFeature;
use App\Models\Tenant;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Cms\CmsCategory;
use App\Models\Tenant\Cms\CmsPortfolio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Menyediakan data Portfolio publik tenant untuk cuplikan Landing Page (`/`),
 * halaman daftar (`/portfolio`), dan halaman detail (`/portfolio/{slug}`).
 */
class PortfolioPageDataService
{
    public function isFeatureEnabled(?Tenant $tenant = null): bool
    {
        $tenant ??= tenant();

        return (bool) $tenant?->hasFeatureCode(TenantFeature::CMS_PORTFOLIO);
    }

    /**
     * Data seksi cuplikan Portfolio di halaman utama Landing Page (`/`).
     * Mengembalikan daftar kosong tanpa query berat bila fitur nonaktif atau tabel belum tersedia.
     *
     * @return array<string, mixed>
     */
    public function getLandingShowcase(string $brandName, ?string $primaryWhatsapp = null, int $limit = 6): array
    {
        $empty = [
            'enabled' => false,
            'total_count' => 0,
            'has_more' => false,
            'index_url' => null,
            'categories' => [],
            'items' => [],
        ];

        if (! $this->isFeatureEnabled() || ! $this->hasPortfolioTables()) {
            return $empty;
        }

        $baseQuery = CmsPortfolio::query()
            ->published()
            ->with(['category' => fn ($q) => $q->forPortfolio()->active()])
            ->ordered();

        $totalCount = (clone $baseQuery)->count();
        if ($totalCount === 0) {
            return $empty;
        }

        $portfolios = $baseQuery->take($limit)->get();
        $items = $portfolios
            ->map(fn (CmsPortfolio $item): array => $this->formatPortfolioCard($item, $brandName, $primaryWhatsapp))
            ->all();

        $categories = $portfolios
            ->map(fn (CmsPortfolio $item): ?CmsCategory => ($item->category && $item->category->is_active) ? $item->category : null)
            ->filter()
            ->unique('id')
            ->sortBy(fn (CmsCategory $c): array => [$c->sort_order, $c->name])
            ->values()
            ->map(fn (CmsCategory $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
            ])
            ->all();

        return [
            'enabled' => true,
            'total_count' => $totalCount,
            'has_more' => $totalCount > count($items),
            'index_url' => Route::has('tenant.portfolio.index') ? route('tenant.portfolio.index') : url('/portfolio'),
            'categories' => $categories,
            'items' => $items,
        ];
    }

    /**
     * Data lengkap untuk halaman daftar `/portfolio` beserta filter kategori & pencarian.
     *
     * @return array<string, mixed>
     */
    public function getIndexPageData(?string $categorySlug = null, ?string $search = null, int $perPage = 9): array
    {
        $context = $this->buildSharedPublicContext();
        $store = $context['store'];
        $primaryWhatsapp = $store['whatsapp'] ?? null;

        $categorySlug = is_string($categorySlug) ? trim($categorySlug) : '';
        $search = is_string($search) ? trim($search) : '';

        $categories = CmsCategory::query()
            ->forPortfolio()
            ->active()
            ->ordered()
            ->withCount(['portfolios' => fn (Builder $q): Builder => $q->published()])
            ->get()
            ->filter(fn (CmsCategory $category): bool => $category->portfolios_count > 0)
            ->values();

        $activeCategory = $categorySlug !== ''
            ? $categories->firstWhere('slug', $categorySlug)
            : null;

        $query = CmsPortfolio::query()
            ->published()
            ->with(['category' => fn ($q) => $q->forPortfolio()->active()])
            ->when($activeCategory !== null, fn (Builder $q): Builder => $q->where('cms_category_id', $activeCategory->id))
            ->when($search !== '', function (Builder $q) use ($search): Builder {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $like = "%{$escaped}%";

                return $q->where(function (Builder $sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('summary', 'like', $like)
                        ->orWhere('client_name', 'like', $like);
                });
            })
            ->ordered();

        $paginator = $query->paginate($perPage)->withQueryString();
        $items = $paginator->getCollection()
            ->map(fn (CmsPortfolio $item): array => $this->formatPortfolioCard($item, $store['brand_name'], $primaryWhatsapp))
            ->all();

        $totalPublishedCount = CmsPortfolio::query()->published()->count();

        return [
            ...$context,
            'portfolioIndex' => [
                'total_published_count' => $totalPublishedCount,
                'active_category' => $activeCategory ? [
                    'id' => $activeCategory->id,
                    'name' => $activeCategory->name,
                    'slug' => $activeCategory->slug,
                ] : null,
                'search' => $search,
                'categories' => $categories->map(fn (CmsCategory $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'count' => (int) $c->portfolios_count,
                ])->all(),
                'items' => $items,
                'paginator' => $paginator,
            ],
        ];
    }

    /**
     * Data lengkap untuk halaman detail `/portfolio/{slug}` (otomatis 404 bila draft atau tidak ditemukan).
     *
     * @return array<string, mixed>
     */
    public function getShowPageData(string $slug): array
    {
        $portfolio = CmsPortfolio::query()
            ->published()
            ->with(['category' => fn ($q) => $q->forPortfolio()->active()])
            ->where('slug', $slug)
            ->firstOrFail();

        $context = $this->buildSharedPublicContext();
        $store = $context['store'];
        $primaryWhatsapp = $store['whatsapp'] ?? null;

        $card = $this->formatPortfolioCard($portfolio, $store['brand_name'], $primaryWhatsapp);
        $galleryUrls = $portfolio->galleryUrls();
        $allMediaUrls = array_values(array_unique(array_filter([
            $card['thumbnail_url'],
            ...$galleryUrls,
        ])));

        $relatedCollection = $this->queryRelatedPortfolios($portfolio, 3);
        $relatedItems = $relatedCollection
            ->map(fn (CmsPortfolio $item): array => $this->formatPortfolioCard($item, $store['brand_name'], $primaryWhatsapp))
            ->all();

        return [
            ...$context,
            'portfolio' => [
                ...$card,
                'content_html' => $portfolio->sanitizedContent(),
                'gallery_urls' => $galleryUrls,
                'all_media_urls' => $allMediaUrls,
            ],
            'relatedPortfolios' => $relatedItems,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatPortfolioCard(CmsPortfolio $portfolio, string $brandName, ?string $primaryWhatsapp): array
    {
        $category = ($portfolio->relationLoaded('category') && $portfolio->category && $portfolio->category->is_active)
            ? $portfolio->category
            : null;

        $summary = trim((string) ($portfolio->summary ?? ''));
        if ($summary === '') {
            $summary = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $portfolio->content)) ?? ''), 140);
        }

        $waMessage = __('Hello :brand, I am interested in your portfolio ":title" and would like to consult further.', [
            'brand' => $brandName,
            'title' => $portfolio->title,
        ]);

        return [
            'id' => $portfolio->id,
            'title' => $portfolio->title,
            'slug' => $portfolio->slug,
            'url' => Route::has('tenant.portfolio.show')
                ? route('tenant.portfolio.show', ['slug' => $portfolio->slug])
                : url('/portfolio/'.$portfolio->slug),
            'summary' => $summary,
            'thumbnail_url' => $portfolio->thumbnailUrl(),
            'category_name' => $category?->name,
            'category_slug' => $category?->slug,
            'client_name' => filled($portfolio->client_name) ? $portfolio->client_name : null,
            'project_url' => filled($portfolio->project_url) ? $portfolio->project_url : null,
            'tags' => array_values((array) ($portfolio->tags ?? [])),
            'is_featured' => (bool) $portfolio->is_featured,
            'published_date' => $portfolio->published_at?->translatedFormat('d M Y'),
            'published_iso' => $portfolio->published_at?->toAtomString(),
            'whatsapp_url' => $primaryWhatsapp
                ? 'https://wa.me/'.$primaryWhatsapp.'?text='.rawurlencode($waMessage)
                : null,
        ];
    }

    /**
     * Ambil konteks header, branding, cabang, dan custom theme dari `LandingPageDataService`
     * agar halaman `/portfolio` dan `/portfolio/{slug}` 100% seragam dengan halaman depan.
     *
     * @return array<string, mixed>
     */
    protected function buildSharedPublicContext(): array
    {
        $landingService = app(LandingPageDataService::class);
        $isRetail = $landingService->isRetailMode();
        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        $primaryWhatsapp = $landingService->resolvePrimaryWhatsapp($branches);
        $store = $landingService->getStoreInfo($isRetail, $primaryWhatsapp);
        $branchData = $landingService->getBranchesData($branches, $store['brand_name'], $store['operating_hours'], $isRetail);
        $custom = LandingTemplateResolver::canCustomizeLandingPage()
            ? $landingService->getCustomLandingData($store, $branchData)
            : null;

        $homeUrl = Route::has('tenant.home') ? route('tenant.home') : url('/');
        $portfolioIndexUrl = Route::has('tenant.portfolio.index') ? route('tenant.portfolio.index') : url('/portfolio');

        $navLinks = [
            ['label' => __('Home'), 'href' => $homeUrl],
            ['label' => __('Portfolio'), 'href' => $portfolioIndexUrl, 'active' => true],
        ];
        if (! empty($branchData['items'])) {
            $navLinks[] = ['label' => __('Branch Locations'), 'href' => $homeUrl.'#cabang'];
        }

        $footerLinks = [
            ['label' => __('Home'), 'href' => $homeUrl],
            ['label' => __('Portfolio'), 'href' => $portfolioIndexUrl],
        ];
        if (! empty($branchData['items'])) {
            $footerLinks[] = ['label' => __('Branches'), 'href' => $homeUrl.'#cabang'];
        }
        if (! $isRetail && Route::has('client.repair.status')) {
            $footerLinks[] = ['label' => __('Check Status'), 'href' => route('client.repair.status')];
        }
        $footerLinks[] = ['label' => __('Staff Login'), 'href' => url('/admin')];

        $primaryCta = null;
        if (! $isRetail && Route::has('client.repair.status')) {
            $primaryCta = [
                'label' => __('Check Repair Status'),
                'href' => route('client.repair.status'),
                'external' => false,
                'icon' => 'search',
            ];
        } elseif ($store['whatsapp_url']) {
            $primaryCta = [
                'label' => __('Contact WhatsApp'),
                'href' => $store['whatsapp_url'],
                'external' => true,
                'icon' => null,
            ];
        }

        return [
            'store' => $store,
            'branches' => $branchData,
            'custom' => $custom,
            'nav' => [
                'links' => $navLinks,
                'footer_links' => $footerLinks,
                'primary_cta' => $primaryCta,
            ],
        ];
    }

    /**
     * @return Collection<int, CmsPortfolio>
     */
    protected function queryRelatedPortfolios(CmsPortfolio $current, int $limit = 3): Collection
    {
        $base = CmsPortfolio::query()
            ->published()
            ->with(['category' => fn ($q) => $q->forPortfolio()->active()])
            ->whereKeyNot($current->id);

        $sameCategory = collect();
        if ($current->cms_category_id !== null) {
            $sameCategory = (clone $base)
                ->where('cms_category_id', $current->cms_category_id)
                ->ordered()
                ->take($limit)
                ->get();
        }

        if ($sameCategory->count() >= $limit) {
            return $sameCategory;
        }

        $remaining = $limit - $sameCategory->count();
        $excludeIds = [$current->id, ...$sameCategory->pluck('id')->all()];

        $others = CmsPortfolio::query()
            ->published()
            ->with(['category' => fn ($q) => $q->forPortfolio()->active()])
            ->whereNotIn('id', $excludeIds)
            ->ordered()
            ->take($remaining)
            ->get();

        return $sameCategory->concat($others)->values();
    }

    protected function hasPortfolioTables(): bool
    {
        try {
            return Schema::hasTable('cms_portfolios') && Schema::hasTable('cms_categories');
        } catch (\Throwable) {
            return false;
        }
    }
}
