<?php

declare(strict_types=1);

use App\Enums\TenantFeature;
use App\Models\Tenant;
use App\Services\CodeGeneratorService;
use App\Services\TenantLandingPageService;
use App\Services\TenantManagerService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$service = app(TenantLandingPageService::class);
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

// 2. Normalisasi whitelist template
$assert(TenantLandingPageService::normalizeTemplate(null) === 'default', 'null jatuh ke default');
$assert(TenantLandingPageService::normalizeTemplate('') === 'default', 'string kosong jatuh ke default');
$assert(TenantLandingPageService::normalizeTemplate('unknown-theme') === 'default', 'nilai di luar whitelist jatuh ke default');
$assert(TenantLandingPageService::normalizeTemplate('schienetren') === 'schienetren', 'template schienetren diterima');

// 3. View untuk seluruh template terdaftar benar-benar ada
foreach (TenantLandingPageService::TEMPLATES as $key => $meta) {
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
$assert($service->resolveView($featureTenant) === 'tenant.home', 'Jika fitur CUSTOM_LANDING_PAGE OFF, tetap fallback aman ke tenant.home');

$featureTenant->allowCustomLanding = true;
$assert($service->resolveView($featureTenant) === 'tenant.themes.schienetren', 'Jika fitur CUSTOM_LANDING_PAGE ON, tenant schienetren me-resolve ke tenant.themes.schienetren');

$forgedTenant = new Tenant(['id' => 'toko-nakal', 'business_name' => 'Toko Nakal', 'landing_template' => '../../etc/passwd']);
$assert($forgedTenant->landing_template === 'default', 'Mutator menolak input path traversal dan menormalisasi ke default');

// 5. Merge pengaturan landing_settings mempertahankan list kosong yang disengaja admin
$mergedEmptyStats = TenantLandingPageService::mergedLandingSettings(['stats' => [], 'channels' => ['instagram_handle' => '@schienetren']]);
$assert($mergedEmptyStats['stats'] === [], 'mergedLandingSettings mempertahankan stats=[] jika dikosongkan admin');
$assert($mergedEmptyStats['channels']['instagram_handle'] === '@schienetren', 'mergedLandingSettings menggabungkan channels dengan benar');
$assert($mergedEmptyStats['channels']['whatsapp_caption'] === 'Fast Response 24/7', 'mergedLandingSettings mempertahankan default key channels lainnya');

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

// 6b. Cache QR & invalidasi tetap aman di dalam konteks tenant aktif (saat CacheTenancyBootstrapper aktif pada store non-taggable)
$realTenant = Tenant::first();
if ($realTenant) {
    $realTenant->run(function () use ($realTenant, $codeGenerator, $assert): void {
        $pointerKey = 'landing_wa_qr_pointer_'.$realTenant->id;
        $qrKey = 'landing_wa_qr_svg_'.$realTenant->id.'_self_check_'.uniqid();

        Cache::store()->forever($pointerKey, $qrKey);
        $svg = $codeGenerator->cachedQrSvg($qrKey, 'https://wa.me/6281234567890', ariaLabel: 'Tenant QR');
        $assert($svg !== '' && Cache::store()->has($qrKey), 'cachedQrSvg bekerja di dalam konteks tenant tanpa error tagging');

        TenantLandingPageService::forgetWhatsappQrCache($realTenant);
        $assert(! Cache::store()->has($qrKey) && ! Cache::store()->has($pointerKey), 'forgetWhatsappQrCache menghapus QR & pointer di konteks tenant tanpa error tagging');
    });
}

// 7. Opsi preset ikon, opsi template, & ketersediaan feature di DB central
$assert(array_keys(TenantLandingPageService::templateOptions()) === ['default', 'schienetren'], 'templateOptions mengembalikan key default dan schienetren');
$assert(count(TenantLandingPageService::presetIconOptions()) >= 10, 'presetIconOptions menyediakan daftar ikon preset SVG');
$assert(\App\Models\Feature::where('code', TenantFeature::CUSTOM_LANDING_PAGE->value)->exists(), 'Feature custom_landing_page tercatat di tabel central features');
$assert(class_exists(\App\Filament\Tenant\Pages\Settings\Forms\LandingPageForm::class), 'LandingPageForm dapat di-autoload');
$assert(\App\Filament\Tenant\Pages\Settings\Forms\LandingPageForm::make() === null, 'LandingPageForm mengembalikan null saat di luar konteks tenant / tanpa fitur');

// 8. Render Blade schienetren.blade.php dengan data sintetis lengkap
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
$sampleCustom = $service->getCustomLandingData($sampleStore, $sampleBranches);
$renderedHtml = view('tenant.themes.schienetren', [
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

echo "\nAll Phase 1 & 2 landing page checks passed.\n";
