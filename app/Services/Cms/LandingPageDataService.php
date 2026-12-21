<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\Tenant;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Brand;
use App\Models\Tenant\Category;
use App\Models\Tenant\DeviceType;
use App\Models\Tenant\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Merakit data halaman depan publik tenant (toko, navigasi, katalog, cabang, garansi, dan data tema kustom).
 * Siap diperluas untuk menyuplai section Portfolio & Blog pada modul CMS berikutnya.
 */
class LandingPageDataService
{
    private const WARRANTY_UNIT_LABELS = [
        'day' => 'Day',
        'days' => 'Day',
        'week' => 'Week',
        'weeks' => 'Week',
        'month' => 'Month',
        'months' => 'Month',
        'year' => 'Year',
        'years' => 'Year',
    ];

    public function __construct(
        private readonly LandingTemplateResolver $templateResolver = new LandingTemplateResolver,
        private readonly LandingSettingsService $settingsService = new LandingSettingsService,
        private readonly PortfolioPageDataService $portfolioService = new PortfolioPageDataService,
    ) {}

    public function resolveView(?Tenant $tenant = null): string
    {
        return $this->templateResolver->resolveView($tenant);
    }

    /**
     * Ambil seluruh data landing page tenant dalam bentuk array terstruktur siap render di Blade.
     *
     * @return array<string, mixed>
     */
    public function getPageData(): array
    {
        $isRetail = $this->isRetailMode();
        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        $brands = Brand::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $deviceTypes = $isRetail ? collect() : DeviceType::orderBy('name')->get();

        $primaryWhatsapp = $this->resolvePrimaryWhatsapp($branches);
        $store = $this->getStoreInfo($isRetail, $primaryWhatsapp);
        $catalog = $this->getCatalogData($store['brand_name'], $primaryWhatsapp, $isRetail);
        $portfolios = $this->portfolioService->getLandingShowcase($store['brand_name'], $primaryWhatsapp);
        $branchData = $this->getBranchesData($branches, $store['brand_name'], $store['operating_hours'], $isRetail);
        $warrantyTerms = $this->getWarrantyTerms($isRetail);

        $hasCatalog = ! empty($catalog['items']);
        $hasPortfolios = ! empty($portfolios['items']);
        $hasBranches = ! empty($branchData['items']);
        $hasWarranty = ! empty($warrantyTerms);

        return [
            'store' => $store,
            'nav' => $this->getNavigationData($isRetail, $store['whatsapp_url'], $hasCatalog, $hasBranches, $hasWarranty, $hasPortfolios),
            'hero' => $this->getHeroData(
                $isRetail,
                $store['whatsapp_url'],
                $branches->count(),
                $brands->count(),
                $categories->count(),
                $catalog['total_count'],
                $hasCatalog,
                $hasBranches,
            ),
            'highlights' => $this->getHighlightsData($isRetail, $deviceTypes, $categories, $brands),
            'catalog' => $catalog,
            'portfolios' => $portfolios,
            'branches' => $branchData,
            'warranty_terms' => $warrantyTerms,
            'cta' => $this->getClosingCtaData($isRetail, $store['brand_name'], $store['whatsapp_url'], $hasCatalog),
            'custom' => LandingTemplateResolver::canCustomizeLandingPage()
                ? $this->settingsService->getCustomLandingData($store, $branchData)
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $store
     * @param  array<string, mixed>  $branchData
     * @return array<string, mixed>
     */
    public function getCustomLandingData(array $store, array $branchData): array
    {
        return $this->settingsService->getCustomLandingData($store, $branchData);
    }

    public function isRetailMode(): bool
    {
        return tenant_is_retail();
    }

    /**
     * Informasi utama toko, branding, palet warna, dan tautan WhatsApp utama.
     *
     * @return array<string, mixed>
     */
    public function getStoreInfo(?bool $isRetail = null, ?string $primaryWhatsapp = null): array
    {
        $isRetail ??= $this->isRetailMode();
        $primaryWhatsapp ??= $this->resolvePrimaryWhatsapp();

        $brandName = trim((string) settingTenant('brand_name', ucfirst((string) tenant('id'))))
            ?: ($isRetail ? __('Store') : __('Service Center'));

        $tagline = trim((string) settingTenant('store_tagline', ''))
            ?: ($isRetail
                ? __('Curated Products, Best Prices & Fast Service')
                : __('Professional Repair Solutions & Trusted Spare Parts'));

        $description = trim((string) settingTenant('store_description', ''))
            ?: ($isRetail
                ? __('Shop more conveniently with up-to-date stock, transparent pricing, and fast ordering directly via WhatsApp or your nearest branch.')
                : __('Fast, transparent, and officially warranted device repair services. Track your repair progress in real time anytime.'));

        $waMessage = $isRetail
            ? __('Hello :brand, I would like to order / inquire about product information.', ['brand' => $brandName])
            : __('Hello :brand, I would like to inquire about repair services / products.', ['brand' => $brandName]);

        return [
            'mode' => $isRetail ? 'retail' : 'service',
            'is_retail' => $isRetail,
            'brand_name' => $brandName,
            'brand_logo_url' => tenant_brand_logo_url(),
            'tagline' => $tagline,
            'description' => $description,
            'operating_hours' => trim((string) settingTenant('store_operating_hours', '')),
            'primary_palette' => tenant_primary_palette(),
            'whatsapp' => $primaryWhatsapp,
            'whatsapp_url' => $this->buildWhatsappUrl($primaryWhatsapp, $waMessage),
        ];
    }

    /**
     * Data katalog produk/jasa serta daftar tombol filter (Jasa/Produk atau Kategori).
     *
     * @return array<string, mixed>
     */
    public function getCatalogData(string $brandName, ?string $primaryWhatsapp, bool $isRetail): array
    {
        $query = Product::with(['brand', 'categories', 'variants', 'stocks'])
            ->when($isRetail, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('type')->orWhere('type', '!=', 'service')));

        $totalCount = (clone $query)->count();
        $products = $query->latest('id')->take(12)->get();

        $items = $products->map(function (Product $product) use ($brandName, $primaryWhatsapp, $isRetail): array {
            $prices = $product->variants->pluck('sale_price')->filter(fn ($p) => $p !== null && $p > 0);
            $minPrice = $prices->min();
            $maxPrice = $prices->max();
            $isService = ! $isRetail && ($product->type === 'service');
            $categoryName = $product->categories->first()?->name;
            $totalStock = (int) $product->stocks->sum('stock');

            $unitKey = $product->warranty_unit
                ? (self::WARRANTY_UNIT_LABELS[strtolower($product->warranty_unit)] ?? null)
                : null;
            $unitText = $unitKey !== null ? __($unitKey) : (string) ($product->warranty_unit ?? '');

            $waMessage = $isRetail
                ? __('Hello :brand, I would like to order :product. Is it in stock?', ['brand' => $brandName, 'product' => $product->name])
                : __('Hello :brand, I am interested in :product. Is it available?', ['brand' => $brandName, 'product' => $product->name]);

            $filterTags = $isRetail
                ? $product->categories->pluck('id')->map(fn ($id) => 'cat-'.$id)->implode(' ')
                : ($isService ? 'service' : 'product');

            return [
                'id' => $product->id,
                'name' => $product->name,
                'is_service' => $isService,
                'image_url' => $this->resolveProductImageUrl($product->image),
                'badge_label' => $isRetail
                    ? ($categoryName ?: __('Product'))
                    : ($isService ? __('Repair Service') : __('Product / Part')),
                'show_stock' => ! $isService,
                'in_stock' => $totalStock > 0,
                'stock_label' => $totalStock > 0 ? __('Stock: :count', ['count' => $totalStock]) : __('Check Stock'),
                'meta_label' => collect([$product->brand?->name, $categoryName])->filter()->implode(' • '),
                'warranty_label' => ($product->warranty_value && $product->warranty_value > 0)
                    ? ($unitText !== ''
                        ? __(':value :unit Warranty', ['value' => $product->warranty_value, 'unit' => $unitText])
                        : __('Warranty :value', ['value' => $product->warranty_value]))
                    : null,
                'price_label' => $minPrice
                    ? ($product->variants->count() > 1 && $maxPrice > $minPrice ? __('Starting from') : __('Price'))
                    : null,
                'price_formatted' => $minPrice ? 'Rp'.number_format((float) $minPrice, 0, ',', '.') : null,
                'filter_tags' => $filterTags,
                'whatsapp_url' => $this->buildWhatsappUrl($primaryWhatsapp, $waMessage),
                'cta_label' => $isRetail ? __('Order') : __('Inquire'),
            ];
        })->all();

        $filters = [];
        if ($isRetail) {
            $catalogCategories = $products
                ->flatMap(fn (Product $p) => $p->categories)
                ->unique('id')
                ->sortBy('name')
                ->values();

            if ($catalogCategories->count() > 1) {
                $filters[] = ['key' => 'all', 'label' => __('All (:count)', ['count' => count($items)])];
                foreach ($catalogCategories as $category) {
                    $filters[] = ['key' => 'cat-'.$category->id, 'label' => $category->name];
                }
            }
        } else {
            $serviceCount = collect($items)->where('is_service', true)->count();
            $productCount = collect($items)->where('is_service', false)->count();

            if ($serviceCount > 0 && $productCount > 0) {
                $filters = [
                    ['key' => 'all', 'label' => __('All (:count)', ['count' => count($items)])],
                    ['key' => 'service', 'label' => __('Repair Services (:count)', ['count' => $serviceCount])],
                    ['key' => 'product', 'label' => __('Products (:count)', ['count' => $productCount])],
                ];
            }
        }

        return [
            'badge' => $isRetail ? __('Product Catalog') : __('Services & Catalog'),
            'title' => $isRetail ? __('Our Featured Products') : __('Featured Repair Services, Products & Spare Parts'),
            'subtitle' => $isRetail
                ? __('Browse the latest products, prices, and stock availability directly from our store catalog.')
                : __('Service price estimates and spare part availability directly from our store catalog.'),
            'filter_aria_label' => $isRetail ? __('Filter Product Categories') : __('Filter Catalog'),
            'total_count' => $totalCount,
            'filters' => $filters,
            'items' => $items,
        ];
    }

    /**
     * Daftar cabang aktif beserta tautan WhatsApp & Google Maps siap tampil.
     *
     * @param  Collection<int, Branch>  $branches
     * @return array<string, mixed>
     */
    public function getBranchesData(Collection $branches, string $brandName, string $operatingHours, bool $isRetail): array
    {
        $items = $branches->map(function (Branch $branch) use ($brandName, $operatingHours, $isRetail): array {
            $waNumber = $this->normalizeWhatsapp($branch->phone);
            $waMessage = $isRetail
                ? __('Hello :brand (:branch), I would like to inquire / order a product.', ['brand' => $brandName, 'branch' => $branch->name])
                : __('Hello :brand (:branch), I would like to consult about repair services / products.', ['brand' => $brandName, 'branch' => $branch->name]);

            $mapsUrl = (! empty($branch->latitude) && ! empty($branch->longitude))
                ? "https://www.google.com/maps/search/?api=1&query={$branch->latitude},{$branch->longitude}"
                : null;

            return [
                'id' => $branch->id,
                'code' => $branch->code,
                'name' => $branch->name,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'latitude' => $branch->latitude !== null && $branch->latitude !== '' ? (float) $branch->latitude : null,
                'longitude' => $branch->longitude !== null && $branch->longitude !== '' ? (float) $branch->longitude : null,
                'operating_hours' => $operatingHours,
                'whatsapp_url' => $this->buildWhatsappUrl($waNumber, $waMessage),
                'maps_url' => $mapsUrl,
            ];
        })->all();

        $count = count($items);
        $hasCoordinates = collect($items)->contains(fn (array $item): bool => $item['latitude'] !== null && $item['longitude'] !== null);
        $gridClass = match (true) {
            $count === 1 => 'max-w-xl mx-auto',
            $count === 2 => 'md:grid-cols-2 max-w-4xl mx-auto',
            default => 'md:grid-cols-2 lg:grid-cols-3',
        };

        return [
            'subtitle' => $isRetail
                ? __('Visit our nearest branch or contact our branch admin via WhatsApp for fast ordering.')
                : __('Visit our nearest branch or contact our branch admin via WhatsApp for quick consultation.'),
            'count' => $count,
            'has_coordinates' => $hasCoordinates,
            'grid_class' => $gridClass,
            'items' => $items,
        ];
    }

    /**
     * Ketentuan garansi & pengambilan unit (kosong pada mode ritel).
     *
     * @return array<int, string>
     */
    public function getWarrantyTerms(bool $isRetail): array
    {
        if ($isRetail) {
            return [];
        }

        $defaultTerms = implode("\n", [
            __('This receipt is valid proof for device pickup. Please bring it when collecting your device.'),
            __('Warranty applies according to the agreed repair type and does not cover damage caused by user negligence (drops, liquid damage, etc.).'),
            __('Devices left uncollected for more than 30 days after completion notice are outside our responsibility.'),
            __('Broken or torn warranty seals will void the warranty.'),
        ]);

        $rawTerms = (string) settingTenant('repair_terms_and_conditions', $defaultTerms);

        return collect(preg_split('/\r\n|\r|\n/', $rawTerms))
            ->map(fn ($line) => trim((string) preg_replace('/^\d+[\.\)]\s*/', '', trim((string) $line))))
            ->filter()
            ->values()
            ->all();
    }

    public function normalizeWhatsapp(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * @return array<string, mixed>
     */
    private function getNavigationData(bool $isRetail, ?string $waUrl, bool $hasCatalog, bool $hasBranches, bool $hasWarranty, bool $hasPortfolios = false): array
    {
        $links = [
            ['label' => $isRetail ? __('Highlights') : __('Services'), 'href' => '#layanan'],
        ];
        if ($hasCatalog) {
            $links[] = ['label' => __('Catalog'), 'href' => '#katalog'];
        }
        if ($hasPortfolios) {
            $links[] = ['label' => __('Portfolio'), 'href' => '#portofolio'];
        }
        if ($hasBranches) {
            $links[] = ['label' => __('Branch Locations'), 'href' => '#cabang'];
        }
        if ($hasWarranty) {
            $links[] = ['label' => __('Warranty'), 'href' => '#garansi'];
        }

        $footerLinks = [
            ['label' => $isRetail ? __('Highlights') : __('Services'), 'href' => '#layanan'],
        ];
        if ($hasCatalog) {
            $footerLinks[] = ['label' => __('Catalog'), 'href' => '#katalog'];
        }
        if ($hasPortfolios) {
            $footerLinks[] = [
                'label' => __('Portfolio'),
                'href' => \Illuminate\Support\Facades\Route::has('tenant.portfolio.index')
                    ? route('tenant.portfolio.index')
                    : url('/portfolio'),
            ];
        }
        if ($hasBranches) {
            $footerLinks[] = ['label' => __('Branches'), 'href' => '#cabang'];
        }
        if (! $isRetail) {
            $footerLinks[] = ['label' => __('Check Status'), 'href' => route('client.repair.status')];
        }
        $footerLinks[] = ['label' => __('Staff Login'), 'href' => url('/admin')];

        $primaryCta = null;
        if (! $isRetail) {
            $primaryCta = [
                'label' => __('Check Repair Status'),
                'href' => route('client.repair.status'),
                'external' => false,
                'icon' => 'search',
            ];
        } elseif ($waUrl) {
            $primaryCta = [
                'label' => __('Order via WhatsApp'),
                'href' => $waUrl,
                'external' => true,
                'icon' => null,
            ];
        } elseif ($hasCatalog) {
            $primaryCta = [
                'label' => __('View Catalog'),
                'href' => '#katalog',
                'external' => false,
                'icon' => null,
            ];
        }

        return [
            'links' => $links,
            'footer_links' => $footerLinks,
            'primary_cta' => $primaryCta,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getHeroData(
        bool $isRetail,
        ?string $waUrl,
        int $branchCount,
        int $brandCount,
        int $categoryCount,
        int $totalProductsCount,
        bool $hasCatalog,
        bool $hasBranches,
    ): array {
        if ($isRetail) {
            $primaryCta = [
                'label' => $hasCatalog ? __('View Product Catalog') : __('View Branch Locations'),
                'href' => $hasCatalog ? '#katalog' : '#cabang',
                'external' => false,
                'icon' => 'bag',
            ];
            $secondaryCta = $waUrl
                ? ['label' => __('Order via WhatsApp'), 'href' => $waUrl, 'external' => true, 'icon' => 'whatsapp']
                : ($hasBranches && $hasCatalog ? ['label' => __('View Branch Locations'), 'href' => '#cabang', 'external' => false, 'icon' => null] : null);

            $stats = [
                ['label' => __('Active Branches'), 'value' => (string) max(1, $branchCount), 'subtext' => __('Ready to serve'), 'accent' => 'primary'],
                ['label' => __('Available Products'), 'value' => $totalProductsCount > 0 ? $totalProductsCount.'+' : __('Complete'), 'subtext' => __('Updated catalog'), 'accent' => 'neutral'],
                ['label' => __('Categories'), 'value' => $categoryCount > 0 ? (string) $categoryCount : __('Diverse'), 'subtext' => __('Product choices'), 'accent' => 'emerald'],
            ];

            $guideCard = [
                'icon' => 'bag',
                'title' => __('How to Order & Shop'),
                'subtitle' => __('Fast shopping directly from our store'),
                'badge' => __('Fast'),
                'steps' => [
                    ['title' => __('Pick Products from Catalog'), 'description' => __('Check the latest product list, price estimates, and stock availability.')],
                    ['title' => __('Contact Admin or Visit a Branch'), 'description' => __('Confirm your order and preferred variant via WhatsApp or visit us in person.')],
                    ['title' => __('Fast & Reliable Checkout'), 'description' => __('Orders are processed quickly with a clean and transparent transaction receipt.')],
                ],
                'cta' => $waUrl
                    ? ['label' => __('Order Now via WhatsApp'), 'href' => $waUrl, 'external' => true]
                    : ['label' => $hasBranches ? __('View Branch Locations') : __('Explore Product Catalog'), 'href' => $hasBranches ? '#cabang' : '#katalog', 'external' => false],
            ];

            return [
                'badge' => __('Official Store & Product Catalog'),
                'primary_cta' => $primaryCta,
                'secondary_cta' => $secondaryCta,
                'stats' => $stats,
                'guide_card' => $guideCard,
            ];
        }

        $secondaryCta = $waUrl
            ? ['label' => __('WhatsApp Consultation'), 'href' => $waUrl, 'external' => true, 'icon' => 'whatsapp']
            : ($hasBranches ? ['label' => __('View Branch Locations'), 'href' => '#cabang', 'external' => false, 'icon' => null] : null);

        return [
            'badge' => __('Official Service Center & Store'),
            'primary_cta' => [
                'label' => __('Track Repair Status'),
                'href' => route('client.repair.status'),
                'external' => false,
                'icon' => 'search',
            ],
            'secondary_cta' => $secondaryCta,
            'stats' => [
                ['label' => __('Active Branches'), 'value' => (string) max(1, $branchCount), 'subtext' => __('Ready to serve'), 'accent' => 'primary'],
                ['label' => __('Supported Brands'), 'value' => $brandCount > 0 ? $brandCount.'+' : __('Multi'), 'subtext' => __('Multi-device'), 'accent' => 'neutral'],
                ['label' => __('Transparency'), 'value' => '100%', 'subtext' => __('Online tracking'), 'accent' => 'emerald'],
            ],
            'guide_card' => [
                'icon' => 'shield',
                'title' => __('Check Repair Status'),
                'subtitle' => __('Monitor your device right from home'),
                'badge' => __('Real-Time'),
                'steps' => [
                    ['title' => __('Device Intake & Documentation'), 'description' => __('Devices are thoroughly logged with initial condition notes and an official ticket code.')],
                    ['title' => __('Diagnosis, Estimate & Repair'), 'description' => __('Cost breakdowns and technician progress are updated transparently on your ticket.')],
                    ['title' => __('Quality Control & Ready for Pickup'), 'description' => __('Units are double-checked before handover together with an official warranty receipt.')],
                ],
                'cta' => [
                    'label' => __('Enter Ticket Code / Phone No.'),
                    'href' => route('client.repair.status'),
                    'external' => false,
                ],
            ],
        ];
    }

    /**
     * @param  Collection<int, DeviceType>  $deviceTypes
     * @param  Collection<int, Category>  $categories
     * @param  Collection<int, Brand>  $brands
     * @return array<string, mixed>
     */
    private function getHighlightsData(bool $isRetail, Collection $deviceTypes, Collection $categories, Collection $brands): array
    {
        $promises = $isRetail
            ? [
                [
                    'icon' => 'check-badge',
                    'title' => __('Guaranteed Quality Products'),
                    'description' => __('Every product is carefully curated and maintained at high quality for customer satisfaction.'),
                ],
                [
                    'icon' => 'box',
                    'title' => __('Transparent Stock & Pricing'),
                    'description' => __('Pricing and stock availability are continuously updated directly from our store catalog system.'),
                ],
                [
                    'icon' => 'clock',
                    'title' => __('Fast Response & Service'),
                    'description' => __('Easy ordering via WhatsApp or directly at our nearest branch with prompt assistance.'),
                ],
            ]
            : [
                [
                    'icon' => 'wrench',
                    'title' => __('Honest & Transparent Diagnosis'),
                    'description' => __('Every inspection includes clear issue details and upfront cost breakdown before work proceeds.'),
                ],
                [
                    'icon' => 'clock',
                    'title' => __('Online Progress Tracking'),
                    'description' => __('No need to keep asking — track work status, photo documentation, and total bill directly on the web.'),
                ],
                [
                    'icon' => 'check-badge',
                    'title' => __('Official Recorded Warranty'),
                    'description' => __('Every repair and spare part replacement comes with a recorded warranty on your receipt for peace of mind.'),
                ],
            ];

        $groups = [];
        $primaryItems = ($isRetail ? $categories : $deviceTypes)->pluck('name')->all();
        if (! empty($primaryItems)) {
            $groups[] = [
                'title' => $isRetail ? __('Available Product Categories') : __('Device Types We Service'),
                'style' => 'primary',
                'icon' => $isRetail ? 'tag' : 'device',
                'items' => $primaryItems,
            ];
        }

        $brandItems = $brands->pluck('name')->all();
        if (! empty($brandItems)) {
            $groups[] = [
                'title' => $isRetail ? __('Available Brands') : __('Brands We Service'),
                'style' => 'neutral',
                'icon' => null,
                'items' => $brandItems,
            ];
        }

        return [
            'badge' => $isRetail ? __('Why Choose Us') : __('Highlights & Specializations'),
            'title' => $isRetail ? __('Convenient, Fast & Trusted Shopping') : __('Fast Service for All Kinds of Devices'),
            'subtitle' => $isRetail
                ? __('Offering curated quality products with transparent pricing, up-to-date stock, and friendly service.')
                : __('Backed by experienced technicians, quality spare parts, and a tracking system built for your convenience.'),
            'promises' => $promises,
            'groups' => $groups,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getClosingCtaData(bool $isRetail, string $brandName, ?string $waUrl, bool $hasCatalog): array
    {
        if ($isRetail) {
            $primaryCta = $waUrl
                ? ['label' => __('Order via WhatsApp'), 'href' => $waUrl, 'external' => true]
                : ($hasCatalog ? ['label' => __('View Product Catalog'), 'href' => '#katalog', 'external' => false] : null);

            $secondaryCta = ($waUrl && $hasCatalog)
                ? ['label' => __('View Product Catalog'), 'href' => '#katalog', 'external' => false]
                : null;

            return [
                'title' => __('Ready to Order from :brand?', ['brand' => $brandName]),
                'description' => __('Contact our admin via WhatsApp to check the latest stock and place a quick order, or visit our nearest branch.'),
                'primary_cta' => $primaryCta,
                'secondary_cta' => $secondaryCta,
            ];
        }

        return [
            'title' => __('Have a Device in Repair at :brand?', ['brand' => $brandName]),
            'description' => __('Check repair status, photo documentation, and your device cost breakdown directly through our official tracking page.'),
            'primary_cta' => ['label' => __('Check Repair Status Now'), 'href' => route('client.repair.status'), 'external' => false],
            'secondary_cta' => $waUrl ? ['label' => __('Contact Admin via WhatsApp'), 'href' => $waUrl, 'external' => true] : null,
        ];
    }

    /**
     * @param  Collection<int, Branch>|null  $branches
     */
    public function resolvePrimaryWhatsapp(?Collection $branches = null): ?string
    {
        $fromSetting = $this->normalizeWhatsapp((string) settingTenant('store_whatsapp', ''));
        if ($fromSetting !== null) {
            return $fromSetting;
        }

        $branches ??= Branch::where('is_active', true)->orderBy('id')->get();

        return $branches
            ->map(fn (Branch $b) => $this->normalizeWhatsapp($b->phone))
            ->first(fn (?string $w) => $w !== null);
    }

    public function buildWhatsappUrl(?string $number, string $message): ?string
    {
        if (! $number) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    private function resolveProductImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Storage::disk('public')->exists($path)
            ? tenant_asset($path)
            : Storage::url($path);
    }
}
