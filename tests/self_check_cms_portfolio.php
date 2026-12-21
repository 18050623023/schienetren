<?php

declare(strict_types=1);

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\CmsPortfolios\CmsPortfolioResource;
use App\Filament\Tenant\Resources\CmsPortfolios\Pages\ListCmsPortfolios;
use App\Filament\Tenant\Resources\CmsPortfolios\Schemas\CmsPortfolioForm;
use App\Filament\Tenant\Resources\CmsPortfolios\Tables\CmsPortfoliosTable;
use App\Models\Feature;
use App\Models\Tenant;
use App\Models\Tenant\Cms\CmsCategory;
use App\Models\Tenant\Cms\CmsPortfolio;
use App\Models\Tenant\User as TenantUser;
use App\Services\TenantManagerService;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
};

// 1. Registrasi Enum TenantFeature::CMS_PORTFOLIO & Master Feature Central
$assert(TenantFeature::CMS_PORTFOLIO->value === 'cms_portfolio', 'TenantFeature::CMS_PORTFOLIO bernilai cms_portfolio');
$assert(TenantFeature::CMS_PORTFOLIO->getType() === 'boolean', 'CMS_PORTFOLIO bertipe boolean');
$assert(TenantFeature::CMS_PORTFOLIO->parentFeature() === null, 'CMS_PORTFOLIO bersifat add-on mandiri (parentFeature === null)');
$assert(TenantFeature::CMS_PORTFOLIO->moduleGroup() === 'storefront', 'CMS_PORTFOLIO masuk grup modul storefront');
$assert(in_array(TenantFeature::CMS_PORTFOLIO, TenantManagerService::getManagedTenantFeatures(), true), 'CMS_PORTFOLIO terdaftar pada getManagedTenantFeatures()');
$assert((TenantManagerService::getDefaultBypassFeatures()['cms_portfolio'] ?? false) === true, 'CMS_PORTFOLIO aktif secara default untuk tenant bypass');
$assert(Feature::where('code', 'cms_portfolio')->exists(), 'Feature cms_portfolio tercatat di tabel features Central');

// 2. Auto-discovery & konfigurasi CmsPortfolioResource pada panel Filament Tenant
$tenantPanel = filament()->getPanel('tenant');
$assert(in_array(CmsPortfolioResource::class, $tenantPanel->getResources(), true), 'CmsPortfolioResource ter-discover otomatis pada panel tenant');
$assert(CmsPortfolioResource::getNavigationGroup() === 'CMS', 'CmsPortfolioResource berada di grup navigasi CMS');
$assert(CmsPortfolioResource::getNavigationSort() === 2, 'CmsPortfolioResource memiliki urutan navigasi 2 (di bawah Landing Page)');
$assert(CmsPortfolioResource::getSlug() === 'cms/portfolios', 'CmsPortfolioResource menggunakan slug cms/portfolios');
$assert(CmsPortfolioResource::canViewAny() === false, 'CmsPortfolioResource::canViewAny() menolak akses di luar konteks tenant');
$assert(Gate::getPolicyFor(CmsPortfolio::class) instanceof \App\Policies\Tenant\CmsPortfolioPolicy, 'Gate meresolusi CmsPortfolioPolicy via atribut #[UsePolicy]');

$dummyPage = new ListCmsPortfolios;
$builtForm = CmsPortfolioForm::configure(Schema::make($dummyPage));
$builtTable = CmsPortfoliosTable::configure(Table::make($dummyPage));
$assert(count($builtForm->getComponents()) > 0, 'CmsPortfolioForm berhasil dikonfigurasi tanpa error');
$assert(count($builtTable->getColumns()) >= 6, 'CmsPortfoliosTable berhasil dikonfigurasi lengkap dengan kolom utama');

// 3. Pengujian End-to-End pada Konteks Tenant (Gating, Isolasi Kategori, Sanitasi XSS/URL, & Cleanup Storage)
$targetTenant = Tenant::find('schienetren') ?? Tenant::first();
$assert($targetTenant !== null, 'Tersedia minimal satu tenant untuk pengujian integrasi Fase 1 & 2');

$targetTenant->run(function () use ($assert, $targetTenant): void {
    $originalLimit = DB::table('tenant_feature_limits')->where('feature_code', 'cms_portfolio')->first();
    $originalToggle = DB::table('tenant_feature_toggles')->where('feature_code', 'cms_portfolio')->first();

    $thumbOld = 'cms/portfolios/thumbnails/self-check-old.webp';
    $thumbNew = 'cms/portfolios/thumbnails/self-check-new.webp';
    $galleryKeep = 'cms/portfolios/gallery/self-check-keep.webp';
    $galleryDrop = 'cms/portfolios/gallery/self-check-drop.webp';

    $createdCategoryIds = [];
    $createdPortfolioIds = [];

    try {
        $bypassRoles = (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']);
        $adminUser = TenantUser::role($bypassRoles)->first() ?? TenantUser::first();
        $assert($adminUser !== null, 'Tersedia user admin/owner pada tenant uji');

        Auth::shouldUse('tenant');
        Auth::guard('tenant')->setUser($adminUser);

        // 3a. Saat fitur CMS_PORTFOLIO dimatikan: UI, Policy, dan Model creating wajib menolak
        DB::table('tenant_feature_limits')->updateOrInsert(
            ['feature_code' => 'cms_portfolio'],
            ['feature_type' => 'boolean', 'max_value' => '0', 'is_expired' => false, 'synced_at' => now()]
        );
        Tenant::flushFeatureCache();

        $assert(! tenant()->hasFeatureCode(TenantFeature::CMS_PORTFOLIO), 'hasFeatureCode(CMS_PORTFOLIO) bernilai false saat limit 0');
        $assert(CmsPortfolioResource::canViewAny() === false, 'CmsPortfolioResource::canViewAny() false saat fitur CMS_PORTFOLIO mati');
        $assert(! $adminUser->can('create', CmsPortfolio::class), 'CmsPortfolioPolicy::create() menolak bahkan untuk owner saat fitur mati');

        $blockedByModel = false;
        try {
            CmsPortfolio::create([
                'title' => 'Should Be Blocked',
                'content' => '<p>Blocked</p>',
                'thumbnail' => $thumbOld,
            ]);
        } catch (HttpException $e) {
            $blockedByModel = $e->getStatusCode() === 403;
        }
        $assert($blockedByModel, 'CmsPortfolio::creating melempar 403 saat fitur CMS_PORTFOLIO mati');

        // 3b. Saat fitur CMS_PORTFOLIO diaktifkan: akses terbuka untuk owner/admin & ditolak untuk user tanpa role/permission
        DB::table('tenant_feature_limits')->updateOrInsert(
            ['feature_code' => 'cms_portfolio'],
            ['feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now()]
        );
        DB::table('tenant_feature_toggles')->updateOrInsert(
            ['feature_code' => 'cms_portfolio'],
            ['is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        Tenant::flushFeatureCache();

        $assert(tenant()->hasFeatureCode(TenantFeature::CMS_PORTFOLIO), 'hasFeatureCode(CMS_PORTFOLIO) bernilai true saat limit & toggle aktif');
        $assert(CmsPortfolioResource::canViewAny() === true, 'CmsPortfolioResource::canViewAny() true untuk owner/admin saat fitur aktif');
        $assert($adminUser->can('create', CmsPortfolio::class), 'CmsPortfolioPolicy::create() mengizinkan owner/admin saat fitur aktif');

        $unprivilegedUser = new TenantUser(['name' => 'No Role Staff', 'email' => 'norole-selfcheck@example.test']);
        $assert(! $unprivilegedUser->can('viewAny', CmsPortfolio::class), 'User tanpa role bypass & tanpa permission ditolak oleh CmsPortfolioPolicy');

        // 3c. Isolasi Kategori (`portfolio` vs `post`) & sinkronisasi modal Kelola Kategori
        $postCategory = CmsCategory::create([
            'type' => CmsCategory::TYPE_POST,
            'name' => 'Web',
            'slug' => 'web-selfcheck',
        ]);
        $createdCategoryIds[] = $postCategory->id;

        $portfolioCategory = CmsCategory::create([
            'type' => CmsCategory::TYPE_PORTFOLIO,
            'name' => 'Web Development',
            'slug' => 'web-selfcheck',
        ]);
        $createdCategoryIds[] = $portfolioCategory->id;

        $assert($postCategory->slug === $portfolioCategory->slug, 'Slug kategori yang sama diizinkan lintas type (post vs portfolio)');

        $duplicateSameTypeRejected = false;
        try {
            $dup = CmsCategory::create([
                'type' => CmsCategory::TYPE_PORTFOLIO,
                'name' => 'Duplicate Web',
                'slug' => 'web-selfcheck',
            ]);
            $createdCategoryIds[] = $dup->id;
        } catch (QueryException) {
            $duplicateSameTypeRejected = true;
        }
        $assert($duplicateSameTypeRejected, 'Slug duplikat di dalam type portfolio yang sama ditolak oleh constraint unique([type, slug])');

        $portfolioScopedIds = CmsCategory::query()->forPortfolio()->pluck('id')->all();
        $assert(
            in_array($portfolioCategory->id, $portfolioScopedIds, true) && ! in_array($postCategory->id, $portfolioScopedIds, true),
            'Scope forPortfolio() tidak pernah membocorkan kategori bertipe post'
        );

        // 3d. Sanitasi XSS RichEditor, validasi skema URL, tolak kategori lintas tipe, & auto published_at
        Storage::disk('public')->put($thumbOld, 'old-thumb');
        Storage::disk('public')->put($thumbNew, 'new-thumb');
        Storage::disk('public')->put($galleryKeep, 'gallery-keep');
        Storage::disk('public')->put($galleryDrop, 'gallery-drop');

        $wrongTypeCategoryRejected = false;
        try {
            $bad = CmsPortfolio::create([
                'cms_category_id' => $postCategory->id,
                'title' => 'Wrong Category Portfolio',
                'content' => '<p>Test</p>',
                'thumbnail' => $thumbOld,
            ]);
            $createdPortfolioIds[] = $bad->id;
        } catch (ValidationException) {
            $wrongTypeCategoryRejected = true;
        }
        $assert($wrongTypeCategoryRejected, 'CmsPortfolio menolak cms_category_id yang bertipe post');

        $badUrlRejected = false;
        try {
            $badUrl = CmsPortfolio::create([
                'title' => 'XSS URL Portfolio',
                'content' => '<p>Test</p>',
                'thumbnail' => $thumbOld,
                'project_url' => 'javascript:alert(1)',
            ]);
            $createdPortfolioIds[] = $badUrl->id;
        } catch (ValidationException) {
            $badUrlRejected = true;
        }
        $assert($badUrlRejected, 'CmsPortfolio menolak project_url berskema javascript:');

        $portfolio = CmsPortfolio::create([
            'cms_category_id' => $portfolioCategory->id,
            'title' => 'Self Check ERP Showcase',
            'summary' => 'Ringkasan proyek ERP',
            'content' => '<p>Studi kasus <strong>aman</strong></p><script>alert("xss")</script><img src="x" onerror="alert(2)">',
            'thumbnail' => $thumbOld,
            'gallery' => [$galleryKeep, $galleryDrop],
            'client_name' => 'PT Uji Coba',
            'project_url' => 'https://demo.schienetren.test/app',
            'tags' => ['Laravel', 'Filament', 'Laravel', '  '],
            'is_featured' => true,
            'status' => CmsPortfolio::STATUS_PUBLISHED,
        ]);
        $createdPortfolioIds[] = $portfolio->id;

        $assert(! str_contains($portfolio->content, '<script') && ! str_contains($portfolio->content, 'onerror'), 'Konten HTML disanitasi dari <script> dan atribut onerror=');
        $assert(str_contains($portfolio->content, '<strong>aman</strong>'), 'Tag formatting aman pada RichEditor tetap dipertahankan');
        $assert($portfolio->published_at !== null && $portfolio->isPublished(), 'published_at otomatis terisi saat status published');
        $assert($portfolio->tags === ['Laravel', 'Filament'], 'Tags dinormalisasi (trim, hapus kosong & duplikat)');
        $assert($portfolio->created_by === $adminUser->id, 'created_by otomatis mencatat user tenant aktif');

        // 3e. Fase 3 & 4: Route Publik, Dual-Skin Resolver, PortfolioPageDataService, Draft Isolation, & Render 6 Blade Views
        $assert(\Illuminate\Support\Facades\Route::has('tenant.portfolio.index') && \Illuminate\Support\Facades\Route::has('tenant.portfolio.show'), 'Route tenant.portfolio.index dan tenant.portfolio.show terdaftar');
        foreach ([
            'tenant.cms.portfolio.index',
            'tenant.cms.portfolio.show',
            'tenant.cms.themes.schienetren.portfolio-index',
            'tenant.cms.themes.schienetren.portfolio-show',
        ] as $viewName) {
            $assert(view()->exists($viewName), "Blade view '{$viewName}' tersedia");
        }

        $resolver = app(\App\Services\Cms\LandingTemplateResolver::class);
        $mockTenant = new class(['id' => 'schienetren', 'business_name' => 'Schienetren', 'landing_template' => 'schienetren']) extends Tenant
        {
            public bool $customLandingEnabled = false;

            public function hasFeatureCode(TenantFeature|string $feature): bool
            {
                $code = $feature instanceof TenantFeature ? $feature->value : $feature;

                return $code === TenantFeature::CUSTOM_LANDING_PAGE->value ? $this->customLandingEnabled : true;
            }
        };

        $assert($resolver->resolvePageView('portfolio.index', $mockTenant) === 'tenant.cms.portfolio.index', 'resolvePageView(portfolio.index) fallback ke skin default saat CUSTOM_LANDING_PAGE OFF');
        $assert($resolver->resolvePageView('portfolio.show', $mockTenant) === 'tenant.cms.portfolio.show', 'resolvePageView(portfolio.show) fallback ke skin default saat CUSTOM_LANDING_PAGE OFF');

        $mockTenant->customLandingEnabled = true;
        $assert($resolver->resolvePageView('portfolio.index', $mockTenant) === 'tenant.cms.themes.schienetren.portfolio-index', 'resolvePageView(portfolio.index) memilih skin schienetren saat CUSTOM_LANDING_PAGE ON');
        $assert($resolver->resolvePageView('portfolio.show', $mockTenant) === 'tenant.cms.themes.schienetren.portfolio-show', 'resolvePageView(portfolio.show) memilih skin schienetren saat CUSTOM_LANDING_PAGE ON');

        $draftPortfolio = CmsPortfolio::create([
            'cms_category_id' => $portfolioCategory->id,
            'title' => 'Hidden Draft Secret Project',
            'content' => '<p>Draft rahasia</p>',
            'thumbnail' => $thumbOld,
            'status' => CmsPortfolio::STATUS_DRAFT,
        ]);
        $createdPortfolioIds[] = $draftPortfolio->id;

        $portfolioService = app(\App\Services\Cms\PortfolioPageDataService::class);
        $landingService = app(\App\Services\Cms\LandingPageDataService::class);

        $landingData = $landingService->getPageData();
        $showcaseTitles = collect($landingData['portfolios']['items'] ?? [])->pluck('title')->all();
        $assert(in_array('Self Check ERP Showcase', $showcaseTitles, true), 'LandingPageDataService menyertakan portfolio published pada showcase');
        $assert(! in_array('Hidden Draft Secret Project', $showcaseTitles, true), 'LandingPageDataService tidak membocorkan portfolio draft');
        $navHrefs = collect($landingData['nav']['links'] ?? [])->pluck('href')->all();
        $assert(in_array('#portofolio', $navHrefs, true), 'Navigasi landing page otomatis menambahkan tautan #portofolio saat ada karya published');

        $indexData = $portfolioService->getIndexPageData('web-selfcheck', 'ERP');
        $indexTitles = collect($indexData['portfolioIndex']['items'] ?? [])->pluck('title')->all();
        $assert($indexTitles === ['Self Check ERP Showcase'], 'getIndexPageData() memfilter akurat berdasarkan slug kategori & pencarian tanpa membocorkan draft');

        $draft404 = false;
        try {
            $portfolioService->getShowPageData($draftPortfolio->slug);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $draft404 = true;
        }
        $assert($draft404, 'getShowPageData() menolak slug portfolio berstatus draft (404 ModelNotFoundException)');

        $showData = $portfolioService->getShowPageData($portfolio->slug);
        $assert(($showData['portfolio']['title'] ?? null) === 'Self Check ERP Showcase', 'getShowPageData() mengembalikan data detail portfolio published');
        $assert(count($showData['portfolio']['all_media_urls'] ?? []) === 3, 'all_media_urls menggabungkan thumbnail utama + 2 foto galeri');

        $defaultHomeHtml = view('tenant.cms.home', $landingData)->render();
        $schHomeHtml = view('tenant.cms.themes.schienetren', $landingData)->render();
        $defaultIndexHtml = view('tenant.cms.portfolio.index', $indexData)->render();
        $schIndexHtml = view('tenant.cms.themes.schienetren.portfolio-index', $indexData)->render();
        $defaultShowHtml = view('tenant.cms.portfolio.show', $showData)->render();
        $schShowHtml = view('tenant.cms.themes.schienetren.portfolio-show', $showData)->render();

        $assert(str_contains($defaultHomeHtml, 'id="portofolio"') && str_contains($defaultHomeHtml, 'Self Check ERP Showcase'), 'home.blade.php merender seksi showcase portfolio');
        $assert(str_contains($schHomeHtml, 'id="portofolio"') && str_contains($schHomeHtml, 'Self Check ERP Showcase'), 'schienetren.blade.php merender seksi showcase portfolio');
        $assert(str_contains($defaultIndexHtml, 'Self Check ERP Showcase') && ! str_contains($defaultIndexHtml, 'Hidden Draft Secret Project'), 'tenant.cms.portfolio.index merender kartu portfolio tanpa draft');
        $assert(str_contains($schIndexHtml, 'Self Check ERP Showcase') && ! str_contains($schIndexHtml, 'Hidden Draft Secret Project'), 'schienetren.portfolio-index merender kartu portfolio tanpa draft');
        $assert(str_contains($defaultShowHtml, 'closedby="any"') && str_contains($defaultShowHtml, 'fetchpriority="high"'), 'tenant.cms.portfolio.show merender native <dialog closedby=any> & LCP fetchpriority=high');
        $assert(str_contains($schShowHtml, 'closedby="any"') && str_contains($schShowHtml, 'fetchpriority="high"'), 'schienetren.portfolio-show merender native <dialog closedby=any> & LCP fetchpriority=high');

        $draftPortfolio->forceDelete();
        $createdPortfolioIds = array_values(array_diff($createdPortfolioIds, [$draftPortfolio->id]));

        // Saat fitur CMS_PORTFOLIO dimatikan kembali, LandingPageDataService wajib menyembunyikan showcase & nav link
        DB::table('tenant_feature_toggles')->updateOrInsert(
            ['feature_code' => 'cms_portfolio'],
            ['is_enabled' => false, 'created_at' => now(), 'updated_at' => now()]
        );
        Tenant::flushFeatureCache();
        $disabledLandingData = $landingService->getPageData();
        $assert(($disabledLandingData['portfolios']['items'] ?? []) === [], 'Showcase portfolio otomatis kosong saat toggle CMS_PORTFOLIO dimatikan');
        $assert(! in_array('#portofolio', collect($disabledLandingData['nav']['links'] ?? [])->pluck('href')->all(), true), 'Link #portofolio otomatis hilang saat toggle CMS_PORTFOLIO dimatikan');

        DB::table('tenant_feature_toggles')->updateOrInsert(
            ['feature_code' => 'cms_portfolio'],
            ['is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        Tenant::flushFeatureCache();

        // 3f. Sinkronisasi modal Kelola Kategori & keamanan nullOnDelete
        $existingOtherPortfolioCats = CmsCategory::query()
            ->forPortfolio()
            ->where('id', '!=', $portfolioCategory->id)
            ->ordered()
            ->get()
            ->map(fn (CmsCategory $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'is_active' => $c->is_active,
            ])
            ->all();

        // Hapus $portfolioCategory via sync modal sambil mempertahankan kategori portfolio asli (bila ada) & memastikan $postCategory tetap utuh
        ListCmsPortfolios::syncPortfolioCategories($existingOtherPortfolioCats);

        $assert(CmsCategory::find($postCategory->id) !== null, 'syncPortfolioCategories() tidak pernah menghapus kategori bertipe post');
        $assert(CmsCategory::find($portfolioCategory->id) === null, 'syncPortfolioCategories() menghapus kategori portfolio yang dikeluarkan dari modal');
        $portfolio->refresh();
        $assert($portfolio->cms_category_id === null, 'Penghapusan kategori portfolio menjaga item portfolio tetap aman (cms_category_id menjadi null)');

        // 3g. Pembersihan otomatis file lama di Storage::disk("public") saat update & delete
        $portfolio->update([
            'thumbnail' => $thumbNew,
            'gallery' => [$galleryKeep],
        ]);

        $assert(! Storage::disk('public')->exists($thumbOld), 'Thumbnail lama otomatis dihapus dari storage saat diganti');
        $assert(! Storage::disk('public')->exists($galleryDrop), 'Foto galeri yang dilepas otomatis dihapus dari storage');
        $assert(Storage::disk('public')->exists($thumbNew) && Storage::disk('public')->exists($galleryKeep), 'File thumbnail & galeri yang masih dipakai tetap utuh');

        $portfolio->delete();
        $createdPortfolioIds = [];
        $assert(! Storage::disk('public')->exists($thumbNew) && ! Storage::disk('public')->exists($galleryKeep), 'Seluruh file thumbnail & galeri dihapus bersih saat portfolio dihapus');
    } finally {
        if ($createdPortfolioIds !== []) {
            DB::table('cms_portfolios')->whereIn('id', $createdPortfolioIds)->delete();
        }
        if ($createdCategoryIds !== []) {
            DB::table('cms_categories')->whereIn('id', $createdCategoryIds)->delete();
        }
        Storage::disk('public')->delete([$thumbOld, $thumbNew, $galleryKeep, $galleryDrop]);

        // Kembalikan state fitur tenant seperti semula (atau aktifkan untuk tenant bypass yang belum memiliki baris cms_portfolio)
        $shouldDefaultActive = $targetTenant->subscription_id === null
            && ($targetTenant->user?->canBypassSubscription() || $targetTenant->id === 'schienetren');

        if ($originalLimit !== null) {
            DB::table('tenant_feature_limits')->updateOrInsert(
                ['feature_code' => 'cms_portfolio'],
                (array) $originalLimit
            );
        } elseif ($shouldDefaultActive) {
            DB::table('tenant_feature_limits')->updateOrInsert(
                ['feature_code' => 'cms_portfolio'],
                ['feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now()]
            );
        } else {
            DB::table('tenant_feature_limits')->where('feature_code', 'cms_portfolio')->delete();
        }

        if ($originalToggle !== null) {
            DB::table('tenant_feature_toggles')->updateOrInsert(
                ['feature_code' => 'cms_portfolio'],
                (array) $originalToggle
            );
        } elseif ($shouldDefaultActive) {
            DB::table('tenant_feature_toggles')->updateOrInsert(
                ['feature_code' => 'cms_portfolio'],
                ['is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        } else {
            DB::table('tenant_feature_toggles')->where('feature_code', 'cms_portfolio')->delete();
        }

        Tenant::flushFeatureCache();
        Auth::guard('tenant')->forgetUser();
    }
});

echo "\nAll CMS Portfolio Phase 1–4 checks passed.\n";
