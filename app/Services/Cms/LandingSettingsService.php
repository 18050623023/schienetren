<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\Tenant;
use App\Models\Tenant\Setting;
use App\Services\CodeGeneratorService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Mengelola konfigurasi konten Landing Page kustom (key `landing_settings` di tabel settings tenant),
 * termasuk nilai default, migrasi format legacy, preset ikon, pembersihan file upload, dan rakitan data tema kustom.
 */
class LandingSettingsService
{
    public const LANDING_SETTINGS_KEY = 'landing_settings';

    public const CHANNEL_ICON_OTHER = 'other';

    public const MAX_CUSTOM_CHANNELS = 3;

    private const LANDING_UPLOAD_KEYS = ['logo_dark', 'logo_light'];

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
     * Daftar preset ikon platform untuk kartu Official Channel (maks. 3 kanal kustom + 1 kartu WhatsApp paten = 4).
     * Nilai 'other' membuka input upload ikon gambar kustom di halaman Landing Page.
     *
     * @var array<string, string>
     */
    public const CHANNEL_PRESET_ICONS = [
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'tokopedia' => 'Tokopedia / Marketplace',
        'shopee' => 'Shopee / Online Shop',
        'youtube' => 'YouTube',
        'facebook' => 'Facebook',
        'x' => 'X (Twitter)',
        'telegram' => 'Telegram',
        'linkedin' => 'LinkedIn',
        'website' => 'Website / Portal',
        'maps' => 'Google Maps / Location',
        'email' => 'Email',
        self::CHANNEL_ICON_OTHER => 'Other (Upload Custom Icon)',
    ];

    /**
     * Opsi preset ikon untuk dropdown di form Landing Page.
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
     * Opsi preset ikon platform untuk repeater Official Channels di form Landing Page.
     *
     * @return array<string, string>
     */
    public static function channelIconOptions(): array
    {
        return array_map(
            fn (string $label): string => __($label),
            self::CHANNEL_PRESET_ICONS
        );
    }

    /**
     * Struktur bawaan pengaturan Landing Page (disimpan di key JSON `landing_settings`).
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
                'items' => [],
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

            if ($key === 'channels' && is_array($defaultValue)) {
                $merged[$key] = self::normalizeChannelsConfig(
                    is_array($saved[$key]) ? $saved[$key] : []
                );
            } elseif ($key === 'closing_cta' && is_array($defaultValue)) {
                $merged[$key] = array_merge($defaultValue, is_array($saved[$key]) ? $saved[$key] : []);
            } else {
                $merged[$key] = $saved[$key];
            }
        }

        return $merged;
    }

    /**
     * Ambil state `landing_settings` yang sudah di-merge dengan default untuk pengisian form Filament.
     *
     * @return array<string, mixed>
     */
    public function loadForForm(): array
    {
        $rawSaved = settingTenant(self::LANDING_SETTINGS_KEY);

        return self::mergedLandingSettings(is_array($rawSaved) ? $rawSaved : null);
    }

    /**
     * Simpan perubahan `landing_settings`, bersihkan aset gambar lama yang diganti/dihapus, dan segarkan cache tenant.
     *
     * @param  array<string, mixed>  $newLandingSettings
     */
    public function save(array $newLandingSettings): void
    {
        $oldLandingSettings = Setting::where('key', self::LANDING_SETTINGS_KEY)->first()?->value;
        $oldLandingSettings = is_array($oldLandingSettings) ? $oldLandingSettings : [];

        // Bersihkan field custom_icon pada item kanal yang tidak memilih ikon 'other' sebelum disimpan
        if (is_array($newLandingSettings['channels']['items'] ?? null)) {
            $newLandingSettings['channels']['items'] = array_values(array_map(
                static function (mixed $item): mixed {
                    if (! is_array($item)) {
                        return $item;
                    }

                    if (($item['icon'] ?? null) !== self::CHANNEL_ICON_OTHER) {
                        $item['custom_icon'] = null;
                    }

                    return $item;
                },
                $newLandingSettings['channels']['items']
            ));
        }

        Setting::updateOrCreate(
            ['key' => self::LANDING_SETTINGS_KEY],
            ['value' => $newLandingSettings]
        );

        // Hapus aset gambar landing page lama yang sudah diganti atau dikosongkan
        foreach (self::LANDING_UPLOAD_KEYS as $assetKey) {
            $oldPath = $oldLandingSettings[$assetKey] ?? null;
            $newPath = $newLandingSettings[$assetKey] ?? null;

            if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        // Hapus file custom_icon kanal resmi yang sudah dihapus, diganti, atau beralih ke preset icon
        $oldChannelIcons = $this->extractChannelCustomIcons($oldLandingSettings);
        $newChannelIcons = $this->extractChannelCustomIcons($newLandingSettings);

        foreach (array_diff($oldChannelIcons, $newChannelIcons) as $orphanedIcon) {
            if (Storage::disk('public')->exists($orphanedIcon)) {
                Storage::disk('public')->delete($orphanedIcon);
            }
        }

        settingTenant(self::LANDING_SETTINGS_KEY, null, true);

        if (tenancy()->initialized && tenancy()->tenant) {
            $cache = app(CacheRepository::class);
            $cache->forget('settings_tenant_'.tenancy()->tenant->id);
            self::forgetWhatsappQrCache(tenancy()->tenant);
        }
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
     * Kontrak data terstruktur untuk template Landing Page kustom (termasuk Schienetren & tema premium).
     *
     * @param  array<string, mixed>  $store
     * @param  array<string, mixed>  $branchData
     * @return array<string, mixed>
     */
    public function getCustomLandingData(array $store, array $branchData): array
    {
        $settings = $this->loadForForm();

        $logoDarkUrl = $this->resolveLandingAssetUrl($settings['logo_dark'] ?? null) ?? $store['brand_logo_url'];
        $logoLightUrl = $this->resolveLandingAssetUrl($settings['logo_light'] ?? null) ?? $logoDarkUrl;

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

        $officialChannels = [];

        // Kartu ke-1 paten: WhatsApp (otomatis dari WA utama / cabang aktif beserta QR SVG, tanpa caption)
        if (is_string($whatsappUrl) && $whatsappUrl !== '') {
            $officialChannels[] = [
                'type' => 'whatsapp',
                'icon' => 'whatsapp',
                'custom_icon_url' => null,
                'title' => 'WhatsApp Chat',
                'value' => $displayPhone ?: $store['brand_name'],
                'caption' => '',
                'url' => $whatsappUrl,
                'qr_svg' => $whatsappQrSvg,
            ];
        }

        // Maksimal 3 kanal tambahan dari repeater (total maksimal 4 kartu bersama WhatsApp)
        $customChannels = collect(is_array($channelsCfg['items'] ?? null) ? $channelsCfg['items'] : [])
            ->filter(fn ($item): bool => is_array($item))
            ->map(function (array $item): ?array {
                $platform = trim((string) ($item['platform'] ?? ''));
                $value = trim((string) ($item['value'] ?? ''));
                $url = $this->sanitizeChannelUrl($item['url'] ?? null);

                if ($platform === '' || $value === '' || $url === null) {
                    return null;
                }

                $rawIcon = (string) ($item['icon'] ?? 'website');
                $icon = array_key_exists($rawIcon, self::CHANNEL_PRESET_ICONS) ? $rawIcon : 'website';
                $customIconUrl = $icon === self::CHANNEL_ICON_OTHER
                    ? $this->resolveLandingAssetUrl($item['custom_icon'] ?? null)
                    : null;

                return [
                    'type' => $icon,
                    'icon' => $icon,
                    'custom_icon_url' => $customIconUrl,
                    'title' => $platform,
                    'value' => $value,
                    'caption' => trim((string) ($item['caption'] ?? '')),
                    'url' => $url,
                    'qr_svg' => null,
                ];
            })
            ->filter()
            ->take(self::MAX_CUSTOM_CHANNELS)
            ->values()
            ->all();

        $officialChannels = array_merge($officialChannels, $customChannels);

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

    /**
     * Normalisasi konfigurasi Official Channels (repeater `items` maks. 3 kanal; kartu WhatsApp paten tanpa caption).
     * Kompatibel mundur dengan format lama (key flat instagram/tokopedia/website) saat belum memiliki key `items`.
     *
     * @param  array<string, mixed>  $savedChannels
     * @return array{items: array<int, array<string, mixed>>}
     */
    private static function normalizeChannelsConfig(array $savedChannels): array
    {
        if (array_key_exists('items', $savedChannels)) {
            $items = is_array($savedChannels['items'])
                ? array_slice(array_values(array_filter($savedChannels['items'], 'is_array')), 0, self::MAX_CUSTOM_CHANNELS)
                : [];

            return [
                'items' => $items,
            ];
        }

        // Migrasi otomatis dari format flat lama agar data tenant yang sudah tersimpan tidak hilang
        $legacyItems = [];

        $instagramUrl = trim((string) ($savedChannels['instagram_url'] ?? ''));
        if ($instagramUrl !== '') {
            $legacyItems[] = [
                'platform' => 'Instagram',
                'icon' => 'instagram',
                'custom_icon' => null,
                'value' => trim((string) ($savedChannels['instagram_handle'] ?? '')) ?: '@instagram',
                'caption' => trim((string) ($savedChannels['instagram_label'] ?? 'Update & Portfolio')),
                'url' => $instagramUrl,
            ];
        }

        $tokopediaUrl = trim((string) ($savedChannels['tokopedia_url'] ?? ''));
        if ($tokopediaUrl !== '') {
            $legacyItems[] = [
                'platform' => 'Tokopedia',
                'icon' => 'tokopedia',
                'custom_icon' => null,
                'value' => trim((string) ($savedChannels['tokopedia_name'] ?? '')) ?: 'Official Store',
                'caption' => trim((string) ($savedChannels['tokopedia_label'] ?? 'Spareparts & Servis')),
                'url' => $tokopediaUrl,
            ];
        }

        $websiteUrl = trim((string) ($savedChannels['website_url'] ?? ''));
        if ($websiteUrl !== '') {
            $legacyItems[] = [
                'platform' => 'Website',
                'icon' => 'website',
                'custom_icon' => null,
                'value' => trim((string) ($savedChannels['website_label'] ?? '')) ?: $websiteUrl,
                'caption' => trim((string) ($savedChannels['website_caption'] ?? 'Lacak Status Service')),
                'url' => $websiteUrl,
            ];
        }

        return [
            'items' => array_slice($legacyItems, 0, self::MAX_CUSTOM_CHANNELS),
        ];
    }

    /**
     * Kumpulkan seluruh path file `custom_icon` yang aktif dari daftar kanal repeater.
     *
     * @param  array<string, mixed>  $landingSettings
     * @return array<int, string>
     */
    private function extractChannelCustomIcons(array $landingSettings): array
    {
        $items = $landingSettings['channels']['items'] ?? null;
        if (! is_array($items)) {
            return [];
        }

        $paths = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $path = $item['custom_icon'] ?? null;
            if (is_string($path) && trim($path) !== '') {
                $paths[] = trim($path);
            }
        }

        return array_values(array_unique($paths));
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

    /**
     * Izinkan hanya skema URL aman (http, https, mailto, tel, atau path relatif `/...`) agar bebas XSS href.
     */
    private function sanitizeChannelUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return $trimmed;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $trimmed : null;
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
}
