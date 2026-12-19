<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TenantFeature;
use App\Models\Tenant;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Brand;
use App\Models\Tenant\Category;
use App\Models\Tenant\DeviceType;
use App\Models\Tenant\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class TenantLandingPageService
{
    public const DEFAULT_TEMPLATE = 'default';

    public const LANDING_SETTINGS_KEY = 'landing_settings';

    /**
     * Daftar preset ikon SVG internal untuk kartu layanan & keunggulan (bebas XSS upload SVG).
     *
     * @var array<string, string>
     */
    public const PRESET_ICONS = [
        'screen' => 'Screen / LCD',
        'fan' => 'Cooling / Repasta',
        'cpu' => 'RAM & SSD Upgrade',
        'chip' => 'Mainboard / IC',
        'battery' => 'Battery & Power',
        'keyboard' => 'Keyboard & Input',
        'wrench' => 'General Repair',
        'search' => 'Free Check & Diagnosis',
        'bolt' => 'Fast Service',
        'shield' => 'Official Warranty',
    ];

    /**
     * Daftar template landing page tenant yang diizinkan (whitelist).
     * Pilihan disimpan di atribut virtual `landing_template` pada model Tenant (kolom JSON `data`)
     * sehingga hanya dikelola dari Admin Central tanpa migration baru.
     *
     * @var array<string, array{label: string, view: string}>
     */
    public const TEMPLATES = [
        'default' => [
            'label' => 'Default Tenant Template',
            'view' => 'tenant.home',
        ],
        'schienetren' => [
            'label' => 'Schienetren Custom Template',
            'view' => 'tenant.themes.schienetren',
        ],
    ];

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

    /**
     * Opsi pilihan template untuk form Filament Admin Central.
     *
     * @return array<string, string>
     */
    public static function templateOptions(): array
    {
        return array_map(
            fn (array $meta): string => __($meta['label']),
            self::TEMPLATES
        );
    }

    /**
     * Label tampilan untuk sebuah key template landing page.
     */
    public static function templateLabel(?string $template): string
    {
        $key = self::normalizeTemplate($template);

        return __(self::TEMPLATES[$key]['label']);
    }

    /**
     * Normalisasi key template terhadap whitelist agar nilai tidak valid selalu jatuh ke default.
     */
    public static function normalizeTemplate(?string $template): string
    {
        if (is_string($template) && array_key_exists($template, self::TEMPLATES)) {
            return $template;
        }

        return self::DEFAULT_TEMPLATE;
    }

    /**
     * Opsi preset ikon untuk dropdown di form Landing Page Settings.
     *
     * @return array<string, string>
     */
    public static function presetIconOptions(): array
    {
        return array_map(
            fn (string $label): string => __($label),
            self::PRESET_ICONS
        );
    }

    /**
     * Cek apakah tenant memiliki hak akses fitur Custom Landing Page.
     */
    public static function canCustomizeLandingPage(?Tenant $tenant = null): bool
    {
        $tenant ??= tenant();
        if (! $tenant) {
            return false;
        }

        return $tenant->hasFeatureCode(TenantFeature::CUSTOM_LANDING_PAGE);
    }

    /**
     * Tentukan nama Blade view landing page untuk tenant aktif (atau tenant yang diberikan).
     * Otomatis fallback ke template default jika fitur CUSTOM_LANDING_PAGE nonaktif atau file view belum tersedia.
     */
    public function resolveView(?Tenant $tenant = null): string
    {
        $tenant ??= tenant();
        if (! self::canCustomizeLandingPage($tenant)) {
            return self::TEMPLATES[self::DEFAULT_TEMPLATE]['view'];
        }

        $templateKey = self::normalizeTemplate($tenant?->landing_template);
        $viewName = self::TEMPLATES[$templateKey]['view'];

        if (view()->exists($viewName)) {
            return $viewName;
        }

        return self::TEMPLATES[self::DEFAULT_TEMPLATE]['view'];
    }

    /**
     * Struktur bawaan pengaturan tab Landing Page (disimpan di key JSON `landing_settings`).
     *
     * @return array<string, mixed>
     */
    public static function defaultLandingSettings(): array
    {
        return [
            'hero_eyebrow' => 'Surabaya • Cek & Konsultasi GRATIS',
            'hero_headline' => 'Solusi Cepat',
            'hero_headline_accent' => 'Masalah Laptop & PC',
            'hero_subheadline' => 'Laptop lemot, layar pecah, mati total, atau overheat? Ditangani langsung oleh teknisi ahli — cepat, transparan, dan bergaransi resmi.',
            'hero_cta_label' => 'Konsultasi GRATIS',
            'hero_badge_primary' => 'Pengerjaan 2 Jam',
            'hero_badge_secondary' => 'Garansi 5 Tahun',
            'logo_dark' => null,
            'logo_light' => null,
            'hero_image' => null,
            'stats' => [
                ['value' => '5.200+', 'label' => 'Pelanggan', 'has_star' => false],
                ['value' => '4.9', 'label' => 'Ulasan', 'has_star' => true],
                ['value' => '100%', 'label' => 'Bergaransi', 'has_star' => false],
            ],
            'marquee_items' => [
                'LCD PECAH',
                'MATI TOTAL',
                'OVERHEAT',
                'BOOTLOOP',
                'NO DISPLAY',
                'UPGRADE SSD & RAM',
            ],
            'services' => [
                [
                    'icon' => 'screen',
                    'title' => 'Ganti LCD',
                    'description' => 'Layar pecah, blank, bergaris, berkedip. Suku cadang original.',
                ],
                [
                    'icon' => 'fan',
                    'title' => 'Cleaning & Repasta',
                    'description' => 'Atasi laptop overheat & lemot. Ganti thermal paste premium.',
                ],
                [
                    'icon' => 'cpu',
                    'title' => 'Upgrade SSD & RAM',
                    'description' => 'Performa laptop lebih kencang dengan komponen original bergaransi.',
                ],
                [
                    'icon' => 'chip',
                    'title' => 'Servis Mainboard',
                    'description' => 'Laptop mati total, korsleting, IC reball, & perbaikan BIOS.',
                ],
            ],
            'advantages' => [
                [
                    'icon' => 'search',
                    'title' => 'Cek & Konsultasi GRATIS',
                    'description' => 'Diagnosa kerusakan transparan tanpa biaya awal.',
                ],
                [
                    'icon' => 'bolt',
                    'title' => 'Pengerjaan Cepat & Jujur',
                    'description' => 'Pengerjaan kilat mulai 2 jam dengan estimasi biaya jelas.',
                ],
                [
                    'icon' => 'shield',
                    'title' => 'Garansi Segel Resmi',
                    'description' => 'Dilindungi segel garansi resmi dengan cakupan hingga 5 tahun.',
                ],
            ],
            'channels' => [
                'whatsapp_caption' => 'Fast Response 24/7',
                'instagram_handle' => '',
                'instagram_label' => 'Update & Portfolio',
                'instagram_url' => '',
                'tokopedia_name' => '',
                'tokopedia_label' => 'Spareparts & Servis',
                'tokopedia_url' => '',
                'website_label' => '',
                'website_caption' => 'Lacak Status Service',
                'website_url' => '',
            ],
            'testimonials' => [
                [
                    'name' => 'Andi Pratama',
                    'role' => 'Surabaya',
                    'rating' => 5,
                    'quote' => 'Servis cepat, diagnosa transparan sebelum dikerjakan, dan hasilnya rapi bergaransi.',
                ],
                [
                    'name' => 'Rina Kartika',
                    'role' => 'Surabaya',
                    'rating' => 5,
                    'quote' => 'Laptop sempat mati total, dicek gratis dulu dan dijelaskan kerusakannya dengan jelas.',
                ],
                [
                    'name' => 'Budi Santoso',
                    'role' => 'Surabaya',
                    'rating' => 5,
                    'quote' => 'Upgrade SSD dan cleaning selesai di hari yang sama, teknisi ramah dan profesional.',
                ],
            ],
            'faqs' => [
                [
                    'question' => 'Berapa lama estimasi pengecekan?',
                    'answer' => 'Pengecekan awal dilakukan langsung di cabang secara gratis. Estimasi kerusakan ringan umumnya 15–30 menit.',
                ],
                [
                    'question' => 'Apakah ada biaya jika tidak jadi diservis?',
                    'answer' => 'Tidak ada. Cek dan konsultasi kerusakan gratis tanpa kewajiban servis.',
                ],
                [
                    'question' => 'Apakah suku cadang bergaransi?',
                    'answer' => 'Ya, setiap penggantian komponen dan pengerjaan dilengkapi segel garansi resmi sesuai jenis layanan.',
                ],
                [
                    'question' => 'Bagaimana cara klaim garansi?',
                    'answer' => 'Cukup bawa unit beserta nomor nota servis ke cabang terdekat dengan segel garansi yang masih utuh.',
                ],
            ],
            'closing_cta' => [
                'title' => 'Kunjungi Cabang Kami',
                'subtitle' => 'Bawa laptop Anda ke cabang terdekat untuk pengecekan gratis hari ini!',
            ],
        ];
    }

    /**
     * Gabungkan nilai tersimpan dengan default struktur.
     * Array list (stats, testimonials, faqs, dll.) dipertahankan walau kosong bila admin sengaja mengosongkannya.
     *
     * @param  array<string, mixed>|null  $saved
     * @return array<string, mixed>
     */
    public static function mergedLandingSettings(?array $saved = null): array
    {
        $defaults = self::defaultLandingSettings();
        if (! is_array($saved) || $saved === []) {
            return $defaults;
        }

        $merged = $defaults;
        foreach ($defaults as $key => $defaultValue) {
            if (! array_key_exists($key, $saved)) {
                continue;
            }

            if (in_array($key, ['channels', 'closing_cta'], true) && is_array($defaultValue)) {
                $merged[$key] = array_merge($defaultValue, is_array($saved[$key]) ? $saved[$key] : []);
            } else {
                $merged[$key] = $saved[$key];
            }
        }

        return $merged;
    }

    /**
     * Hapus cache QR WhatsApp milik tenant agar langsung diperbarui saat pengaturan disimpan.
     */
    public static function forgetWhatsappQrCache(?Tenant $tenant = null): void
    {
        $tenant ??= tenant();
        if (! $tenant) {
            return;
        }

        $pointerKey = 'landing_wa_qr_pointer_'.$tenant->id;
        // Pakai Cache::store() agar melewati wrapper tagging CacheTenancyBootstrapper (tidak didukung driver database/file)
        $cache = Cache::store();
        $lastCacheKey = $cache->get($pointerKey);
        if (is_string($lastCacheKey) && $lastCacheKey !== '') {
            $cache->forget($lastCacheKey);
        }
        $cache->forget($pointerKey);
    }

    /**
     * Ambil seluruh data landing page tenant dalam bentuk array terstruktur siap render di Blade.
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
        $branchData = $this->getBranchesData($branches, $store['brand_name'], $store['operating_hours'], $isRetail);
        $warrantyTerms = $this->getWarrantyTerms($isRetail);

        $hasCatalog = ! empty($catalog['items']);
        $hasBranches = ! empty($branchData['items']);
        $hasWarranty = ! empty($warrantyTerms);

        return [
            'store' => $store,
            'nav' => $this->getNavigationData($isRetail, $store['whatsapp_url'], $hasCatalog, $hasBranches, $hasWarranty),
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
            'branches' => $branchData,
            'warranty_terms' => $warrantyTerms,
            'cta' => $this->getClosingCtaData($isRetail, $store['brand_name'], $store['whatsapp_url'], $hasCatalog),
            'custom' => self::canCustomizeLandingPage()
                ? $this->getCustomLandingData($store, $branchData)
                : null,
        ];
    }

    public function isRetailMode(): bool
    {
        return tenant_is_retail();
    }

    /**
     * Informasi utama toko, branding, palet warna, dan tautan WhatsApp utama.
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

    private function getNavigationData(bool $isRetail, ?string $waUrl, bool $hasCatalog, bool $hasBranches, bool $hasWarranty): array
    {
        $links = [
            ['label' => $isRetail ? __('Highlights') : __('Services'), 'href' => '#layanan'],
        ];
        if ($hasCatalog) {
            $links[] = ['label' => __('Catalog'), 'href' => '#katalog'];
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

    private function resolvePrimaryWhatsapp(?Collection $branches = null): ?string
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

    private function buildWhatsappUrl(?string $number, string $message): ?string
    {
        if (! $number) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    /**
     * Kontrak data terstruktur untuk template Landing Page kustom (termasuk Schienetren & tema premium).
     *
     * @param  array<string, mixed>  $store
     * @param  array<string, mixed>  $branchData
     * @return array<string, mixed>
     */
    public function getCustomLandingData(array $store, array $branchData): array
    {
        $rawSaved = settingTenant(self::LANDING_SETTINGS_KEY);
        $settings = self::mergedLandingSettings(is_array($rawSaved) ? $rawSaved : null);

        $logoDarkUrl = $this->resolveLandingAssetUrl($settings['logo_dark'] ?? null) ?? $store['brand_logo_url'];
        $logoLightUrl = $this->resolveLandingAssetUrl($settings['logo_light'] ?? null) ?? $logoDarkUrl;
        $heroImageUrl = $this->resolveLandingAssetUrl($settings['hero_image'] ?? null);

        $whatsappUrl = $store['whatsapp_url'] ?? null;
        $whatsappQrSvg = null;
        if (is_string($whatsappUrl) && $whatsappUrl !== '') {
            $tenantId = (string) (tenant()?->id ?? 'global');
            $qrCacheKey = 'landing_wa_qr_svg_'.$tenantId.'_'.sha1($whatsappUrl);
            // Pakai Cache::store() agar melewati wrapper tagging CacheTenancyBootstrapper (key sudah scoped per tenant)
            Cache::store()->forever('landing_wa_qr_pointer_'.$tenantId, $qrCacheKey);

            $whatsappQrSvg = app(CodeGeneratorService::class)->cachedQrSvg(
                cacheKey: $qrCacheKey,
                payload: $whatsappUrl,
                ariaLabel: __('WhatsApp QR Code for :brand', ['brand' => $store['brand_name']]),
            );
        }

        $channelsCfg = is_array($settings['channels'] ?? null) ? $settings['channels'] : [];
        $displayPhone = $this->formatWhatsappDisplay($store['whatsapp'] ?? null);
        $trackingUrl = route('client.repair.status');
        $websiteUrl = trim((string) ($channelsCfg['website_url'] ?? '')) ?: $trackingUrl;
        $websiteLabel = trim((string) ($channelsCfg['website_label'] ?? '')) ?: request()->getHost();

        $officialChannels = array_values(array_filter([
            $whatsappUrl ? [
                'type' => 'whatsapp',
                'title' => 'WhatsApp Chat',
                'value' => $displayPhone ?: $store['brand_name'],
                'caption' => trim((string) ($channelsCfg['whatsapp_caption'] ?? 'Fast Response 24/7')),
                'url' => $whatsappUrl,
                'qr_svg' => $whatsappQrSvg,
            ] : null,
            trim((string) ($channelsCfg['instagram_url'] ?? '')) !== '' ? [
                'type' => 'instagram',
                'title' => 'Instagram',
                'value' => trim((string) ($channelsCfg['instagram_handle'] ?? '@instagram')),
                'caption' => trim((string) ($channelsCfg['instagram_label'] ?? 'Update & Portfolio')),
                'url' => trim((string) $channelsCfg['instagram_url']),
                'qr_svg' => null,
            ] : null,
            trim((string) ($channelsCfg['tokopedia_url'] ?? '')) !== '' ? [
                'type' => 'tokopedia',
                'title' => 'Tokopedia',
                'value' => trim((string) ($channelsCfg['tokopedia_name'] ?? $store['brand_name'])),
                'caption' => trim((string) ($channelsCfg['tokopedia_label'] ?? 'Spareparts & Servis')),
                'url' => trim((string) $channelsCfg['tokopedia_url']),
                'qr_svg' => null,
            ] : null,
            [
                'type' => 'website',
                'title' => 'Website',
                'value' => $websiteLabel,
                'caption' => trim((string) ($channelsCfg['website_caption'] ?? 'Lacak Status Service')),
                'url' => $websiteUrl,
                'qr_svg' => null,
            ],
        ]));

        // 4 langkah servis baku tanpa layanan antar-jemput
        $steps = [
            [
                'number' => '01',
                'title' => 'Konsultasi via WhatsApp',
                'description' => 'Tanyakan keluhan laptop atau PC Anda secara online untuk estimasi awal.',
            ],
            [
                'number' => '02',
                'title' => 'Datang ke Cabang Terdekat',
                'description' => 'Bawa perangkat Anda langsung ke lokasi cabang pilihan Anda.',
            ],
            [
                'number' => '03',
                'title' => 'Cek & Estimasi Gratis',
                'description' => 'Diagnosa langsung oleh teknisi transparan tanpa biaya pengecekan.',
            ],
            [
                'number' => '04',
                'title' => 'Selesai & Bergaransi',
                'description' => 'Perangkat selesai diperbaiki, diuji menyeluruh, dan dilengkapi segel garansi resmi.',
            ],
        ];

        $validIcons = array_keys(self::PRESET_ICONS);
        $services = collect(is_array($settings['services'] ?? null) ? $settings['services'] : [])
            ->filter(fn ($item): bool => is_array($item) && trim((string) ($item['title'] ?? '')) !== '')
            ->map(fn (array $item): array => [
                'icon' => in_array($item['icon'] ?? '', $validIcons, true) ? $item['icon'] : 'wrench',
                'title' => trim((string) $item['title']),
                'description' => trim((string) ($item['description'] ?? '')),
            ])
            ->values()
            ->all();

        $advantages = collect(is_array($settings['advantages'] ?? null) ? $settings['advantages'] : [])
            ->filter(fn ($item): bool => is_array($item) && trim((string) ($item['title'] ?? '')) !== '')
            ->map(fn (array $item): array => [
                'icon' => in_array($item['icon'] ?? '', $validIcons, true) ? $item['icon'] : 'shield',
                'title' => trim((string) $item['title']),
                'description' => trim((string) ($item['description'] ?? '')),
            ])
            ->values()
            ->all();

        $stats = collect(is_array($settings['stats'] ?? null) ? $settings['stats'] : [])
            ->filter(fn ($item): bool => is_array($item) && trim((string) ($item['value'] ?? '')) !== '' && trim((string) ($item['label'] ?? '')) !== '')
            ->map(fn (array $item): array => [
                'value' => trim((string) $item['value']),
                'label' => trim((string) $item['label']),
                'has_star' => (bool) ($item['has_star'] ?? false),
            ])
            ->values()
            ->all();

        $marqueeItems = collect(is_array($settings['marquee_items'] ?? null) ? $settings['marquee_items'] : [])
            ->map(fn ($item): string => strtoupper(trim((string) $item)))
            ->filter()
            ->values()
            ->all();

        $testimonials = collect(is_array($settings['testimonials'] ?? null) ? $settings['testimonials'] : [])
            ->filter(fn ($item): bool => is_array($item) && trim((string) ($item['quote'] ?? '')) !== '' && trim((string) ($item['name'] ?? '')) !== '')
            ->map(fn (array $item): array => [
                'name' => trim((string) $item['name']),
                'role' => trim((string) ($item['role'] ?? '')),
                'rating' => max(1, min(5, (int) ($item['rating'] ?? 5))),
                'quote' => trim((string) $item['quote']),
            ])
            ->values()
            ->all();

        $faqs = collect(is_array($settings['faqs'] ?? null) ? $settings['faqs'] : [])
            ->filter(fn ($item): bool => is_array($item) && trim((string) ($item['question'] ?? '')) !== '' && trim((string) ($item['answer'] ?? '')) !== '')
            ->map(fn (array $item): array => [
                'question' => trim((string) $item['question']),
                'answer' => trim((string) $item['answer']),
            ])
            ->values()
            ->all();

        $closingCfg = is_array($settings['closing_cta'] ?? null) ? $settings['closing_cta'] : [];

        return [
            'assets' => [
                'logo_dark_url' => $logoDarkUrl,
                'logo_light_url' => $logoLightUrl,
                'hero_image_url' => $heroImageUrl,
            ],
            'hero' => [
                'eyebrow' => trim((string) ($settings['hero_eyebrow'] ?? '')),
                'headline' => trim((string) ($settings['hero_headline'] ?? 'Solusi Cepat')),
                'headline_accent' => trim((string) ($settings['hero_headline_accent'] ?? 'Masalah Laptop & PC')),
                'subheadline' => trim((string) ($settings['hero_subheadline'] ?? $store['description'])),
                'cta_label' => trim((string) ($settings['hero_cta_label'] ?? 'Konsultasi GRATIS')),
                'badge_primary' => trim((string) ($settings['hero_badge_primary'] ?? '')),
                'badge_secondary' => trim((string) ($settings['hero_badge_secondary'] ?? '')),
                'tracking_url' => $trackingUrl,
                'stats' => $stats,
            ],
            'marquee_items' => $marqueeItems,
            'services' => $services,
            'advantages' => $advantages,
            'official_channels' => $officialChannels,
            'steps' => $steps,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'closing_cta' => [
                'title' => trim((string) ($closingCfg['title'] ?? 'Kunjungi Cabang Kami')),
                'subtitle' => trim((string) ($closingCfg['subtitle'] ?? 'Bawa laptop Anda ke cabang terdekat untuk pengecekan gratis hari ini!')),
                'branch_count' => (int) ($branchData['count'] ?? count($branchData['items'] ?? [])),
            ],
        ];
    }

    private function resolveLandingAssetUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $path = trim($path);

        return Storage::disk('public')->exists($path)
            ? tenant_asset($path)
            : null;
    }

    private function formatWhatsappDisplay(?string $normalized): ?string
    {
        if (! $normalized) {
            return null;
        }

        if (str_starts_with($normalized, '62')) {
            return '+62 '.substr($normalized, 2);
        }

        return '+'.$normalized;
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
