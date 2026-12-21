<?php

declare(strict_types=1);

use App\Enums\TenantFeature;
use App\Filament\Search\ConfigurationSearchIndex;
use App\Filament\Tenant\Pages\Cms\Forms\LandingPageForm;
use App\Filament\Tenant\Pages\Cms\LandingPage;
use App\Models\Tenant;
use App\Services\Cms\LandingPageDataService;
use App\Services\Cms\LandingSettingsService;
use App\Services\Cms\LandingTemplateResolver;
use App\Services\CodeGeneratorService;
use App\Services\TenantManagerService;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$dataService = app(LandingPageDataService::class);
$settingsService = app(LandingSettingsService::class);
$templateResolver = app(LandingTemplateResolver::class);
$codeGenerator = app(CodeGeneratorService::class);

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
};

// 1. Feature flag CUSTOM_LANDING_PAGE ter-register pada enum, grup storefront, & daftar fitur terkelola
$assert(TenantFeature::CUSTOM_LANDING_PAGE->value === 'custom_landing_page', 'TenantFeature::CUSTOM_LANDING_PAGE bernilai custom_landing_page');
$assert(TenantFeature::CUSTOM_LANDING_PAGE->moduleGroup() === 'storefront', 'CUSTOM_LANDING_PAGE masuk grup modul storefront');
$assert(array_key_exists('storefront', TenantFeature::moduleGroups()), 'Grup modul storefront terdaftar pada moduleGroups()');
$assert(in_array(TenantFeature::CUSTOM_LANDING_PAGE, TenantManagerService::getManagedTenantFeatures(), true), 'CUSTOM_LANDING_PAGE termasuk dalam managed tenant features');

// 2. Normalisasi whitelist template pada LandingTemplateResolver
$assert(LandingTemplateResolver::normalizeTemplate(null) === 'default', 'null jatuh ke default');
$assert(LandingTemplateResolver::normalizeTemplate('') === 'default', 'string kosong jatuh ke default');
$assert(LandingTemplateResolver::normalizeTemplate('unknown-theme') === 'default', 'nilai di luar whitelist jatuh ke default');
$assert(LandingTemplateResolver::normalizeTemplate('schienetren') === 'schienetren', 'template schienetren diterima');

// 3. View untuk seluruh template terdaftar di resources/views/tenant/cms/ benar-benar ada
foreach (LandingTemplateResolver::TEMPLATES as $key => $meta) {
    $assert(view()->exists($meta['view']), "Blade view '{$meta['view']}' untuk template '{$key}' tersedia");
}

// 4. Resolusi view dengan feature flag CUSTOM_LANDING_PAGE (aktif vs nonaktif)
$featureTenant = new class(['id' => 'schienetren', 'business_name' => 'Schienetren', 'landing_template' => 'schienetren']) extends Tenant
{
    public bool $allowCustomLanding = false;

    public function hasFeatureCode(TenantFeature|string $featureCode): bool
    {
        $code = $featureCode instanceof TenantFeature ? $featureCode->value : $featureCode;
        if ($code === TenantFeature::CUSTOM_LANDING_PAGE->value) {
            return $this->allowCustomLanding;
        }

        return parent::hasFeatureCode($featureCode);
    }
};

$assert($featureTenant->landing_template === 'schienetren', 'Mutator & fillable menyimpan landing_template=schienetren');
$assert($templateResolver->resolveView($featureTenant) === 'tenant.cms.home', 'Jika fitur CUSTOM_LANDING_PAGE OFF, tetap fallback aman ke tenant.cms.home');

$featureTenant->allowCustomLanding = true;
$assert($templateResolver->resolveView($featureTenant) === 'tenant.cms.themes.schienetren', 'Jika fitur CUSTOM_LANDING_PAGE ON, tenant schienetren me-resolve ke tenant.cms.themes.schienetren');
$assert($dataService->resolveView($featureTenant) === 'tenant.cms.themes.schienetren', 'LandingPageDataService mendelegasikan resolveView dengan benar');

$forgedTenant = new Tenant(['id' => 'toko-nakal', 'business_name' => 'Toko Nakal', 'landing_template' => '../../etc/passwd']);
$assert($forgedTenant->landing_template === 'default', 'Mutator menolak input path traversal dan menormalisasi ke default');

// 5. Merge pengaturan landing_settings mempertahankan list kosong yang disengaja admin & migrasi legacy channels
$mergedLegacy = LandingSettingsService::mergedLandingSettings([
    'stats' => [],
    'channels' => [
        'instagram_handle' => '@schienetren',
        'instagram_url' => 'https://instagram.com/schienetren',
        'tokopedia_name' => 'Schienetren Official',
        'tokopedia_url' => 'https://tokopedia.com/schienetren',
    ],
]);
$assert($mergedLegacy['stats'] === [], 'mergedLandingSettings mempertahankan stats=[] jika dikosongkan admin');
$assert(count($mergedLegacy['channels']['items']) === 2, 'mergedLandingSettings memigrasikan format legacy flat channels ke repeater items');
$assert($mergedLegacy['channels']['items'][0]['icon'] === 'instagram' && $mergedLegacy['channels']['items'][0]['value'] === '@schienetren', 'item migrasi legacy Instagram terbentuk dengan benar');

$mergedRepeaterEmpty = LandingSettingsService::mergedLandingSettings([
    'channels' => ['items' => []],
]);
$assert($mergedRepeaterEmpty['channels']['items'] === [], 'mergedLandingSettings mempertahankan channels.items=[] jika dikosongkan admin');

$mergedCapped = LandingSettingsService::mergedLandingSettings([
    'channels' => [
        'items' => [
            ['platform' => 'Instagram', 'icon' => 'instagram', 'value' => '@a', 'url' => 'https://instagram.com/a'],
            ['platform' => 'TikTok', 'icon' => 'tiktok', 'value' => '@b', 'url' => 'https://tiktok.com/@b'],
            ['platform' => 'Shopee', 'icon' => 'shopee', 'value' => 'Toko C', 'url' => 'https://shopee.co.id/c'],
            ['platform' => 'Extra', 'icon' => 'website', 'value' => 'Extra', 'url' => 'https://example.com'],
        ],
    ],
]);
$assert(count($mergedCapped['channels']['items']) === LandingSettingsService::MAX_CUSTOM_CHANNELS, 'channels.items dibatasi maksimal 3 item (+ 1 WhatsApp paten = 4 kartu)');

// 6. CodeGeneratorService menghasilkan inline SVG QR valid & ter-cache
$qrSvg = $codeGenerator->qrSvg('https://wa.me/6281234567890', ariaLabel: 'QR WA Test');
$assert(str_starts_with($qrSvg, '<svg'), 'qrSvg diawali tag <svg (tanpa <?xml header)');
$assert(str_contains($qrSvg, 'role="img"') && str_contains($qrSvg, 'aria-label="QR WA Test"'), 'qrSvg menyertakan role=img dan aria-label');
$assert(str_contains($qrSvg, '<path '), 'qrSvg berisi elemen <path> QR');

$testCacheKey = 'self_check_qr_svg_'.uniqid();
Cache::store()->forget($testCacheKey);
$cachedSvg = $codeGenerator->cachedQrSvg($testCacheKey, 'https://wa.me/6281234567890', ariaLabel: 'QR Cached');
$assert($cachedSvg !== '' && Cache::store()->has($testCacheKey), 'cachedQrSvg menyimpan hasil SVG ke Cache');
Cache::store()->forget($testCacheKey);

// 6b. Cache QR, penyimpanan LandingSettingsService::save(), & pembersihan aset dalam konteks tenant aktif
$realTenant = Tenant::first();
if ($realTenant) {
    $realTenant->run(function () use ($realTenant, $codeGenerator, $settingsService, $assert): void {
        $pointerKey = 'landing_wa_qr_pointer_'.$realTenant->id;
        $qrKey = 'landing_wa_qr_svg_'.$realTenant->id.'_self_check_'.uniqid();

        Cache::store()->forever($pointerKey, $qrKey);
        $svg = $codeGenerator->cachedQrSvg($qrKey, 'https://wa.me/6281234567890', ariaLabel: 'Tenant QR');
        $assert($svg !== '' && Cache::store()->has($qrKey), 'cachedQrSvg bekerja di dalam konteks tenant tanpa error tagging');

        LandingSettingsService::forgetWhatsappQrCache($realTenant);
        $assert(! Cache::store()->has($qrKey) && ! Cache::store()->has($pointerKey), 'forgetWhatsappQrCache menghapus QR & pointer di konteks tenant tanpa error tagging');

        // Verifikasi round-trip LandingSettingsService::save() & cleanup file logo lama
        $originalRows = DB::table('settings')->where('key', LandingSettingsService::LANDING_SETTINGS_KEY)->get()->map(fn ($r) => (array) $r)->all();
        $oldAsset = 'images/landing/self-check-old-'.uniqid().'.png';
        $newAsset = 'images/landing/self-check-new-'.uniqid().'.png';
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        try {
            Storage::disk('public')->put($oldAsset, $tinyPng);
            Storage::disk('public')->put($newAsset, $tinyPng);

            $payload = LandingSettingsService::defaultLandingSettings();
            $payload['logo_dark'] = $oldAsset;
            $settingsService->save($payload);

            $payload['logo_dark'] = $newAsset;
            $payload['hero_headline'] = 'CMS Refactor Headline';
            $payload['channels']['items'] = [
                ['platform' => 'Instagram', 'icon' => 'instagram', 'custom_icon' => 'should-be-cleared.png', 'value' => '@cms', 'url' => 'https://instagram.com/cms'],
            ];
            $settingsService->save($payload);

            $reloaded = $settingsService->loadForForm();
            $assert($reloaded['hero_headline'] === 'CMS Refactor Headline', 'LandingSettingsService::save() menyimpan dan me-refresh cache landing_settings');
            $assert($reloaded['channels']['items'][0]['custom_icon'] === null, 'LandingSettingsService::save() membersihkan custom_icon jika ikon bukan other');
            $assert(! Storage::disk('public')->exists($oldAsset), 'LandingSettingsService::save() menghapus file logo_dark lama yang diganti');
            $assert(Storage::disk('public')->exists($newAsset), 'LandingSettingsService::save() mempertahankan file logo_dark baru');
        } finally {
            Storage::disk('public')->delete([$oldAsset, $newAsset]);
            DB::table('settings')->where('key', LandingSettingsService::LANDING_SETTINGS_KEY)->delete();
            if ($originalRows !== []) {
                DB::table('settings')->insert($originalRows);
            }
            settingTenant(LandingSettingsService::LANDING_SETTINGS_KEY, null, true);
        }
    });
}

// 7. Grup navigasi CMS, halaman LandingPage, ConfigurationSearchIndex, & ketersediaan feature di DB central
$assert(array_keys(LandingTemplateResolver::templateOptions()) === ['default', 'schienetren'], 'templateOptions mengembalikan key default dan schienetren');
$assert(count(LandingSettingsService::presetIconOptions()) >= 10, 'presetIconOptions menyediakan daftar ikon preset SVG');
$channelIconOpts = LandingSettingsService::channelIconOptions();
$assert(array_key_exists(LandingSettingsService::CHANNEL_ICON_OTHER, $channelIconOpts), 'channelIconOptions menyertakan opsi other untuk upload ikon kustom');
$assert(array_key_exists('tiktok', $channelIconOpts) && array_key_exists('shopee', $channelIconOpts), 'channelIconOptions menyediakan preset platform populer');
$assert(\App\Models\Feature::where('code', TenantFeature::CUSTOM_LANDING_PAGE->value)->exists(), 'Feature custom_landing_page tercatat di tabel central features');

$assert(class_exists(LandingPage::class) && class_exists(LandingPageForm::class), 'LandingPage dan LandingPageForm dapat di-autoload');
$assert(LandingPage::getNavigationGroup() === 'CMS', 'LandingPage menggunakan navigationGroup CMS (tanpa Cluster)');
$assert(LandingPage::canAccess() === false, 'LandingPage::canAccess() menolak akses di luar konteks tenant / tanpa fitur');

$tenantPanel = filament()->getPanel('tenant');
$assert(in_array(LandingPage::class, $tenantPanel->getPages(), true), 'LandingPage ter-discover otomatis pada panel tenant');

$landingPageInstance = new LandingPage;
$landingSchema = $landingPageInstance->form(Schema::make($landingPageInstance));
$searchEntries = (new ConfigurationSearchIndex)->entriesForSchema($landingSchema, 'Landing Page', '/admin/cms/landing-page');
$heroEntry = collect($searchEntries)->firstWhere('label', __('Hero Headline (Main Line)'));
$assert($heroEntry !== null && str_contains($heroEntry['description'], 'Landing Page'), 'ConfigurationSearchIndex mengindeks field pada Pages\\Cms\\LandingPage');

// 8. Render Blade tenant.cms.themes.schienetren dengan data sintetis lengkap
$sampleStore = [
    'mode' => 'service',
    'is_retail' => false,
    'brand_name' => 'Schienetren',
    'brand_logo_url' => null,
    'tagline' => 'Service Laptop & Komputer Surabaya',
    'description' => 'Service cepat & bergaransi.',
    'operating_hours' => 'Setiap Hari 09:00 - 21:00',
    'primary_palette' => [],
    'whatsapp' => '6282140405050',
    'whatsapp_url' => 'https://wa.me/6282140405050?text=Halo',
];
$sampleBranches = [
    'subtitle' => 'Kunjungi cabang terdekat',
    'count' => 2,
    'has_coordinates' => true,
    'grid_class' => 'md:grid-cols-2',
    'items' => [
        [
            'id' => 1,
            'code' => 'SBY-NGL',
            'name' => 'Schienetren Ngagel',
            'address' => 'Jl. Ngagel Jaya Tengah No. 12, Surabaya',
            'phone' => '082140405050',
            'latitude' => -7.2912,
            'longitude' => 112.7568,
            'operating_hours' => 'Setiap Hari 09:00 - 21:00',
            'whatsapp_url' => 'https://wa.me/6282140405050',
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=-7.2912,112.7568',
        ],
        [
            'id' => 2,
            'code' => 'SBY-RKT',
            'name' => 'Schienetren Rungkut',
            'address' => 'Jl. Raya Rungkut Madya No. 45, Surabaya',
            'phone' => '082140405051',
            'latitude' => -7.3315,
            'longitude' => 112.7885,
            'operating_hours' => 'Setiap Hari 09:00 - 21:00',
            'whatsapp_url' => 'https://wa.me/6282140405051',
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=-7.3315,112.7885',
        ],
    ],
];
$sampleCustom = $dataService->getCustomLandingData($sampleStore, $sampleBranches);
$assert(($sampleCustom['official_channels'][0]['type'] ?? null) === 'whatsapp' && ($sampleCustom['official_channels'][0]['caption'] ?? null) === '', 'kartu WhatsApp paten tampil tanpa caption');
$sampleCustom['official_channels'][] = [
    'type' => 'tiktok',
    'icon' => 'tiktok',
    'custom_icon_url' => null,
    'title' => 'TikTok',
    'value' => '@schienetren.id',
    'caption' => 'Video Tips Servis',
    'url' => 'https://tiktok.com/@schienetren.id',
    'qr_svg' => null,
];
$sampleCustom['official_channels'][] = [
    'type' => 'other',
    'icon' => 'other',
    'custom_icon_url' => 'https://example.test/custom-channel-logo.png',
    'title' => 'Blibli Official',
    'value' => 'Schienetren Store',
    'caption' => 'Sparepart Original',
    'url' => 'https://blibli.com/merchant/schienetren',
    'qr_svg' => null,
];
$renderedHtml = view('tenant.cms.themes.schienetren', [
    'store' => $sampleStore,
    'branches' => $sampleBranches,
    'custom' => $sampleCustom,
])->render();

$assert(str_contains($renderedHtml, 'theme-popover-menu'), 'schienetren.blade.php merender popover toggle tema 3-state');
$assert(str_contains($renderedHtml, 'id="hero-repair-code"'), 'schienetren.blade.php merender form Cek Status Reparasi');
$assert(str_contains($renderedHtml, 'id="issue-marquee"'), 'schienetren.blade.php merender marquee keluhan');
$assert(str_contains($renderedHtml, 'id="branch-interactive-map"'), 'schienetren.blade.php merender wadah peta multi-cabang Leaflet');
$assert(str_contains($renderedHtml, '<details class="lp-faq-item">'), 'schienetren.blade.php merender FAQ native <details>');
$assert(str_contains($renderedHtml, 'role="img" aria-label='), 'schienetren.blade.php menyertakan QR WhatsApp SVG dengan role=img');
$assert(str_contains($renderedHtml, '@schienetren.id') && str_contains($renderedHtml, 'https://example.test/custom-channel-logo.png'), 'schienetren.blade.php merender kartu kanal preset & custom uploaded icon');

echo "\nAll CMS module & landing page refactor checks passed.\n";
