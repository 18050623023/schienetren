<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Brand;
use App\Models\Tenant\Category;
use App\Models\Tenant\DeviceType;
use App\Models\Tenant\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class TenantLandingPageService
{
    private const WARRANTY_UNIT_LABELS = [
        'day' => 'Hari',
        'days' => 'Hari',
        'week' => 'Minggu',
        'weeks' => 'Minggu',
        'month' => 'Bulan',
        'months' => 'Bulan',
        'year' => 'Tahun',
        'years' => 'Tahun',
    ];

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
        ];
    }

    public function isRetailMode(): bool
    {
        return settingTenant('store_mode', 'service') === 'retail';
    }

    /**
     * Informasi utama toko, branding, palet warna, dan tautan WhatsApp utama.
     */
    public function getStoreInfo(?bool $isRetail = null, ?string $primaryWhatsapp = null): array
    {
        $isRetail ??= $this->isRetailMode();
        $primaryWhatsapp ??= $this->resolvePrimaryWhatsapp();

        $brandName = trim((string) settingTenant('brand_name', ucfirst((string) tenant('id'))))
            ?: ($isRetail ? 'Toko' : 'Service Center');

        $tagline = trim((string) settingTenant('store_tagline', ''))
            ?: ($isRetail
                ? 'Produk Pilihan, Harga Terbaik & Pelayanan Cepat'
                : 'Solusi Servis Profesional & Sparepart Terpercaya');

        $description = trim((string) settingTenant('store_description', ''))
            ?: ($isRetail
                ? 'Belanja kebutuhan Anda lebih praktis dengan stok terupdate, harga transparan, dan pemesanan cepat langsung melalui WhatsApp atau cabang terdekat.'
                : 'Layanan perbaikan perangkat cepat, transparan, dan bergaransi resmi. Pantau progres servis Anda secara real-time kapan saja.');

        $waMessage = $isRetail
            ? "Halo {$brandName}, saya ingin memesan / menanyakan informasi produk."
            : "Halo {$brandName}, saya ingin menanyakan informasi layanan servis / produk.";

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

            $unitText = $product->warranty_unit
                ? (self::WARRANTY_UNIT_LABELS[strtolower($product->warranty_unit)] ?? $product->warranty_unit)
                : '';

            $waMessage = $isRetail
                ? "Halo {$brandName}, saya ingin pesan {$product->name}. Apakah stok tersedia?"
                : "Halo {$brandName}, saya tertarik dengan {$product->name}. Apakah tersedia?";

            $filterTags = $isRetail
                ? $product->categories->pluck('id')->map(fn ($id) => 'cat-' . $id)->implode(' ')
                : ($isService ? 'service' : 'product');

            return [
                'id' => $product->id,
                'name' => $product->name,
                'is_service' => $isService,
                'image_url' => $this->resolveProductImageUrl($product->image),
                'badge_label' => $isRetail
                    ? ($categoryName ?: 'Produk')
                    : ($isService ? 'Jasa Servis' : 'Produk / Part'),
                'show_stock' => ! $isService,
                'in_stock' => $totalStock > 0,
                'stock_label' => $totalStock > 0 ? "Stok: {$totalStock}" : 'Cek Stok',
                'meta_label' => collect([$product->brand?->name, $categoryName])->filter()->implode(' • '),
                'warranty_label' => ($product->warranty_value && $product->warranty_value > 0)
                    ? trim("Garansi {$product->warranty_value} {$unitText}")
                    : null,
                'price_label' => $minPrice
                    ? ($product->variants->count() > 1 && $maxPrice > $minPrice ? 'Mulai dari' : 'Harga')
                    : null,
                'price_formatted' => $minPrice ? 'Rp' . number_format((float) $minPrice, 0, ',', '.') : null,
                'filter_tags' => $filterTags,
                'whatsapp_url' => $this->buildWhatsappUrl($primaryWhatsapp, $waMessage),
                'cta_label' => $isRetail ? 'Pesan' : 'Tanya',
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
                $filters[] = ['key' => 'all', 'label' => 'Semua (' . count($items) . ')'];
                foreach ($catalogCategories as $category) {
                    $filters[] = ['key' => 'cat-' . $category->id, 'label' => $category->name];
                }
            }
        } else {
            $serviceCount = collect($items)->where('is_service', true)->count();
            $productCount = collect($items)->where('is_service', false)->count();

            if ($serviceCount > 0 && $productCount > 0) {
                $filters = [
                    ['key' => 'all', 'label' => 'Semua (' . count($items) . ')'],
                    ['key' => 'service', 'label' => "Jasa Servis ({$serviceCount})"],
                    ['key' => 'product', 'label' => "Produk ({$productCount})"],
                ];
            }
        }

        return [
            'badge' => $isRetail ? 'Katalog Produk' : 'Layanan & Katalog',
            'title' => $isRetail ? 'Produk Pilihan Kami' : 'Jasa Servis, Produk & Sparepart Pilihan',
            'subtitle' => $isRetail
                ? 'Cek daftar produk terbaru, harga, dan ketersediaan stok langsung dari katalog toko kami.'
                : 'Estimasi harga layanan serta ketersediaan sparepart langsung dari katalog toko kami.',
            'filter_aria_label' => $isRetail ? 'Filter Kategori Produk' : 'Filter Katalog',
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
                ? "Halo {$brandName} ({$branch->name}), saya ingin menanyakan / memesan produk."
                : "Halo {$brandName} ({$branch->name}), saya ingin konsultasi servis/produk.";

            $mapsUrl = (! empty($branch->latitude) && ! empty($branch->longitude))
                ? "https://www.google.com/maps/search/?api=1&query={$branch->latitude},{$branch->longitude}"
                : null;

            return [
                'name' => $branch->name,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'operating_hours' => $operatingHours,
                'whatsapp_url' => $this->buildWhatsappUrl($waNumber, $waMessage),
                'maps_url' => $mapsUrl,
            ];
        })->all();

        $count = count($items);
        $gridClass = match (true) {
            $count === 1 => 'max-w-xl mx-auto',
            $count === 2 => 'md:grid-cols-2 max-w-4xl mx-auto',
            default => 'md:grid-cols-2 lg:grid-cols-3',
        };

        return [
            'subtitle' => $isRetail
                ? 'Kunjungi cabang terdekat atau hubungi admin cabang via WhatsApp untuk pemesanan cepat.'
                : 'Datang langsung ke cabang terdekat atau hubungi admin cabang via WhatsApp untuk konsultasi cepat.',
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

        $rawTerms = (string) settingTenant(
            'repair_terms_and_conditions',
            "1. Nota ini adalah bukti sah pengambilan perangkat. Harap dibawa saat mengambil perangkat.\n2. Garansi berlaku sesuai dengan kesepakatan jenis perbaikan dan tidak berlaku untuk kerusakan akibat kelalaian pengguna (jatuh, kena air, dll).\n3. Perangkat yang tidak diambil lebih dari 30 hari sejak pemberitahuan selesai, di luar tanggung jawab kami.\n4. Segel garansi yang rusak atau robek akan membatalkan garansi."
        );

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
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    private function getNavigationData(bool $isRetail, ?string $waUrl, bool $hasCatalog, bool $hasBranches, bool $hasWarranty): array
    {
        $links = [
            ['label' => $isRetail ? 'Keunggulan' : 'Layanan', 'href' => '#layanan'],
        ];
        if ($hasCatalog) {
            $links[] = ['label' => 'Katalog', 'href' => '#katalog'];
        }
        if ($hasBranches) {
            $links[] = ['label' => 'Lokasi Cabang', 'href' => '#cabang'];
        }
        if ($hasWarranty) {
            $links[] = ['label' => 'Garansi', 'href' => '#garansi'];
        }

        $footerLinks = [
            ['label' => $isRetail ? 'Keunggulan' : 'Layanan', 'href' => '#layanan'],
        ];
        if ($hasCatalog) {
            $footerLinks[] = ['label' => 'Katalog', 'href' => '#katalog'];
        }
        if ($hasBranches) {
            $footerLinks[] = ['label' => 'Cabang', 'href' => '#cabang'];
        }
        if (! $isRetail) {
            $footerLinks[] = ['label' => 'Cek Status', 'href' => route('client.repair.status')];
        }
        $footerLinks[] = ['label' => 'Login Staf', 'href' => url('/admin')];

        $primaryCta = null;
        if (! $isRetail) {
            $primaryCta = [
                'label' => 'Cek Status Servis',
                'href' => route('client.repair.status'),
                'external' => false,
                'icon' => 'search',
            ];
        } elseif ($waUrl) {
            $primaryCta = [
                'label' => 'Pesan via WhatsApp',
                'href' => $waUrl,
                'external' => true,
                'icon' => null,
            ];
        } elseif ($hasCatalog) {
            $primaryCta = [
                'label' => 'Lihat Katalog',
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
                'label' => $hasCatalog ? 'Lihat Katalog Produk' : 'Lihat Lokasi Cabang',
                'href' => $hasCatalog ? '#katalog' : '#cabang',
                'external' => false,
                'icon' => 'bag',
            ];
            $secondaryCta = $waUrl
                ? ['label' => 'Pesan via WhatsApp', 'href' => $waUrl, 'external' => true, 'icon' => 'whatsapp']
                : ($hasBranches && $hasCatalog ? ['label' => 'Lihat Lokasi Cabang', 'href' => '#cabang', 'external' => false, 'icon' => null] : null);

            $stats = [
                ['label' => 'Cabang Aktif', 'value' => (string) max(1, $branchCount), 'subtext' => 'Siap melayani', 'accent' => 'primary'],
                ['label' => 'Produk Tersedia', 'value' => $totalProductsCount > 0 ? $totalProductsCount . '+' : 'Lengkap', 'subtext' => 'Katalog terupdate', 'accent' => 'neutral'],
                ['label' => 'Kategori', 'value' => $categoryCount > 0 ? (string) $categoryCount : 'Beragam', 'subtext' => 'Pilihan produk', 'accent' => 'emerald'],
            ];

            $guideCard = [
                'icon' => 'bag',
                'title' => 'Cara Pesan & Belanja',
                'subtitle' => 'Belanja cepat langsung dari toko kami',
                'badge' => 'Cepat',
                'steps' => [
                    ['title' => 'Pilih Produk di Katalog', 'description' => 'Cek daftar produk terbaru, estimasi harga, dan status ketersediaan stok.'],
                    ['title' => 'Hubungi Admin atau Kunjungi Cabang', 'description' => 'Konfirmasi pesanan dan varian pilihan melalui WhatsApp atau datang langsung.'],
                    ['title' => 'Transaksi Cepat & Terjamin', 'description' => 'Pesanan diproses cepat dengan nota transaksi yang rapi dan transparan.'],
                ],
                'cta' => $waUrl
                    ? ['label' => 'Pesan Sekarang via WhatsApp', 'href' => $waUrl, 'external' => true]
                    : ['label' => $hasBranches ? 'Lihat Lokasi Cabang' : 'Jelajahi Katalog Produk', 'href' => $hasBranches ? '#cabang' : '#katalog', 'external' => false],
            ];

            return [
                'badge' => 'Toko Resmi & Katalog Produk',
                'primary_cta' => $primaryCta,
                'secondary_cta' => $secondaryCta,
                'stats' => $stats,
                'guide_card' => $guideCard,
            ];
        }

        $secondaryCta = $waUrl
            ? ['label' => 'Konsultasi WhatsApp', 'href' => $waUrl, 'external' => true, 'icon' => 'whatsapp']
            : ($hasBranches ? ['label' => 'Lihat Lokasi Cabang', 'href' => '#cabang', 'external' => false, 'icon' => null] : null);

        return [
            'badge' => 'Pusat Layanan Servis & Toko Resmi',
            'primary_cta' => [
                'label' => 'Lacak Status Servis',
                'href' => route('client.repair.status'),
                'external' => false,
                'icon' => 'search',
            ],
            'secondary_cta' => $secondaryCta,
            'stats' => [
                ['label' => 'Cabang Aktif', 'value' => (string) max(1, $branchCount), 'subtext' => 'Siap melayani', 'accent' => 'primary'],
                ['label' => 'Merek Didukung', 'value' => $brandCount > 0 ? $brandCount . '+' : 'Multi', 'subtext' => 'Multi perangkat', 'accent' => 'neutral'],
                ['label' => 'Transparansi', 'value' => '100%', 'subtext' => 'Tracking online', 'accent' => 'emerald'],
            ],
            'guide_card' => [
                'icon' => 'shield',
                'title' => 'Cek Status Perbaikan',
                'subtitle' => 'Pantau unit Anda langsung dari rumah',
                'badge' => 'Real-Time',
                'steps' => [
                    ['title' => 'Penerimaan & Dokumentasi Unit', 'description' => 'Perangkat dicatat lengkap dengan kondisi awal dan kode tiket resmi.'],
                    ['title' => 'Diagnosa, Estimasi & Pengerjaan', 'description' => 'Rincian biaya dan progres teknisi diperbarui transparan pada tiket Anda.'],
                    ['title' => 'Quality Control & Siap Diambil', 'description' => 'Unit dicek ulang sebelum diserahkan bersama nota garansi resmi.'],
                ],
                'cta' => [
                    'label' => 'Masukkan Kode Nota / No. HP',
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
                    'title' => 'Produk Terjamin & Berkualitas',
                    'description' => 'Setiap produk dipilih dengan teliti dan selalu terjaga kualitasnya demi kepuasan pelanggan.',
                ],
                [
                    'icon' => 'box',
                    'title' => 'Stok & Harga Transparan',
                    'description' => 'Informasi harga dan ketersediaan stok selalu diperbarui langsung dari katalog sistem toko kami.',
                ],
                [
                    'icon' => 'clock',
                    'title' => 'Respon & Pelayanan Cepat',
                    'description' => 'Pemesanan mudah lewat WhatsApp atau langsung di cabang terdekat dengan pelayanan yang sigap.',
                ],
            ]
            : [
                [
                    'icon' => 'wrench',
                    'title' => 'Diagnosa Jujur & Transparan',
                    'description' => 'Setiap pengecekan disertai informasi kendala dan rincian biaya yang jelas sebelum pengerjaan dilanjutkan.',
                ],
                [
                    'icon' => 'clock',
                    'title' => 'Tracking Progres Online',
                    'description' => 'Tidak perlu bolak-balik bertanya — pantau status pengerjaan, foto dokumentasi, dan total tagihan langsung via web.',
                ],
                [
                    'icon' => 'check-badge',
                    'title' => 'Garansi Resmi & Tercatat',
                    'description' => 'Setiap perbaikan dan penggantian sparepart dilengkapi garansi tercatat pada nota untuk ketenangan Anda.',
                ],
            ];

        $groups = [];
        $primaryItems = ($isRetail ? $categories : $deviceTypes)->pluck('name')->all();
        if (! empty($primaryItems)) {
            $groups[] = [
                'title' => $isRetail ? 'Kategori Produk Tersedia' : 'Jenis Perangkat yang Ditangani',
                'style' => 'primary',
                'icon' => $isRetail ? 'tag' : 'device',
                'items' => $primaryItems,
            ];
        }

        $brandItems = $brands->pluck('name')->all();
        if (! empty($brandItems)) {
            $groups[] = [
                'title' => $isRetail ? 'Merek & Brand Tersedia' : 'Merek yang Kami Tangani',
                'style' => 'neutral',
                'icon' => null,
                'items' => $brandItems,
            ];
        }

        return [
            'badge' => $isRetail ? 'Keunggulan Toko' : 'Keunggulan & Spesialisasi',
            'title' => $isRetail ? 'Belanja Praktis, Cepat & Terpercaya' : 'Penanganan Cepat untuk Berbagai Perangkat',
            'subtitle' => $isRetail
                ? 'Menyediakan produk pilihan berkualitas dengan harga transparan, stok terupdate, dan pelayanan ramah.'
                : 'Didukung teknisi berpengalaman, sparepart berkualitas, dan sistem pelacakan yang memudahkan Anda.',
            'promises' => $promises,
            'groups' => $groups,
        ];
    }

    private function getClosingCtaData(bool $isRetail, string $brandName, ?string $waUrl, bool $hasCatalog): array
    {
        if ($isRetail) {
            $primaryCta = $waUrl
                ? ['label' => 'Pesan via WhatsApp', 'href' => $waUrl, 'external' => true]
                : ($hasCatalog ? ['label' => 'Lihat Katalog Produk', 'href' => '#katalog', 'external' => false] : null);

            $secondaryCta = ($waUrl && $hasCatalog)
                ? ['label' => 'Lihat Katalog Produk', 'href' => '#katalog', 'external' => false]
                : null;

            return [
                'title' => "Ingin Pesan Produk dari {$brandName}?",
                'description' => 'Hubungi admin kami melalui WhatsApp untuk cek stok terbaru dan pemesanan cepat, atau kunjungi cabang terdekat kami.',
                'primary_cta' => $primaryCta,
                'secondary_cta' => $secondaryCta,
            ];
        }

        return [
            'title' => "Sedang Menyervis Perangkat di {$brandName}?",
            'description' => 'Cek status pengerjaan, dokumentasi foto, dan rincian biaya unit Anda secara langsung melalui halaman pelacakan resmi kami.',
            'primary_cta' => ['label' => 'Cek Status Servis Sekarang', 'href' => route('client.repair.status'), 'external' => false],
            'secondary_cta' => $waUrl ? ['label' => 'Hubungi Admin via WhatsApp', 'href' => $waUrl, 'external' => true] : null,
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

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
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
