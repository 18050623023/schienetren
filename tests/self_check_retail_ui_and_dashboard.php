<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\Dashboard\OwnerDashboard;
use App\Filament\Tenant\Pages\Dashboard\RetailOwnerDashboard;
use App\Filament\Tenant\Pages\PosPage;
use App\Filament\Tenant\Pages\Settings\SettingsPage;
use App\Filament\Tenant\Resources\Clients\ClientResource;
use App\Filament\Tenant\Widgets\Retail\RetailFinancialOverviewWidget;
use App\Filament\Tenant\Widgets\Retail\RetailPaymentMethodChartWidget;
use App\Filament\Tenant\Widgets\Retail\RetailRecentSalesWidget;
use App\Filament\Tenant\Widgets\Retail\RetailSalesChartWidget;
use App\Models\Tenant;
use App\Models\Tenant\User as TenantUser;
use App\Policies\Tenant\ClientPolicy;
use App\Services\PermissionService;
use App\Services\TenantLandingPageService;
use App\Services\TenantManagerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

echo "Running self-check for Tahap 1.4 & 1.5 (SettingsPage filter, LandingPage, RetailOwnerDashboard & Widgets)...\n";

$tenant = Tenant::first();
assert($tenant !== null, 'Minimal satu tenant harus tersedia.');

$originalLimits = $tenant->run(fn () => DB::table('tenant_feature_limits')->get()->map(fn ($r) => (array) $r)->toArray());
$originalToggles = $tenant->run(fn () => DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray());

try {
    $tenant->run(fn () => DB::table('tenant_feature_toggles')->delete());

    // === 1. RETAIL MODE ===
    $retailTenant = clone $tenant;
    $retailTenant->setAttribute('store_mode', 'retail');
    $custom = TenantManagerService::getDefaultBypassFeatures();
    $custom[TenantFeature::PAYROLL->value] = false; // fitur dimatikan Central -> tidak boleh muncul di SettingsPage
    TenantManagerService::syncCustomFeatures($retailTenant, $custom);

    tenancy()->initialize($retailTenant);
    $tenantUser = TenantUser::first();
    assert($tenantUser !== null, 'Minimal satu user tenant harus tersedia.');
    Auth::setUser($tenantUser);

    // 1a. TenantLandingPageService::isRetailMode() otomatis true
    $landing = app(TenantLandingPageService::class);
    assert($landing->isRetailMode() === true, 'TenantLandingPageService::isRetailMode() harus true di retail mode.');
    $pageData = $landing->getPageData();
    assert(($pageData['store']['is_retail'] ?? false) === true, 'Landing page data harus dalam mode retail.');

    // 1b. SettingsPage::getAvailableFeatureLimits() memfilter fitur 0/false dan fitur khusus servis
    $availableCodes = (new SettingsPage())->getAvailableFeatureLimits()->pluck('feature_code')->all();
    assert(in_array(TenantFeature::POS->value, $availableCodes, true), 'POS (aktif dari Central) harus muncul di SettingsPage.');
    assert(in_array(TenantFeature::CLIENT->value, $availableCodes, true), 'CLIENT (retail toggle) harus muncul di SettingsPage retail.');
    assert(!in_array(TenantFeature::PAYROLL->value, $availableCodes, true), 'PAYROLL (0 dari Central) tidak boleh muncul di SettingsPage.');
    foreach (TenantFeature::serviceOnlyCases() as $svc) {
        assert(!in_array($svc->value, $availableCodes, true), "Fitur servis {$svc->value} tidak boleh muncul di SettingsPage retail.");
    }

    // 1b2. Toggle CLIENT ON vs OFF pada mode retail
    assert(ClientResource::canAccess() === true, 'ClientResource harus dapat diakses saat CLIENT ON di retail.');
    assert(app(PermissionService::class)->isPermissionSlugEnabledForTenant('client') === true, 'Permission client harus aktif saat CLIENT ON di retail.');
    assert((new PosPage())->clientFeatureEnabled === true, 'PosPage::clientFeatureEnabled harus true saat CLIENT ON di retail.');

    DB::table('tenant_feature_toggles')->updateOrInsert(
        ['feature_code' => TenantFeature::CLIENT->value],
        ['is_enabled' => false, 'created_at' => now(), 'updated_at' => now()]
    );
    Tenant::flushFeatureCache();
    assert(tenant()->hasFeatureCode(TenantFeature::CLIENT) === false, 'CLIENT harus false saat toggle OFF di retail.');
    assert(ClientResource::canAccess() === false, 'ClientResource harus terkunci saat CLIENT OFF di retail.');
    assert((new ClientPolicy())->before($tenantUser, 'viewAny') === false, 'ClientPolicy::before() harus menolak saat CLIENT OFF di retail.');
    assert(app(PermissionService::class)->isPermissionSlugEnabledForTenant('client') === false, 'Permission client harus tersembunyi saat CLIENT OFF di retail.');
    assert((new PosPage())->clientFeatureEnabled === false, 'PosPage::clientFeatureEnabled harus false saat CLIENT OFF di retail.');

    DB::table('tenant_feature_toggles')->where('feature_code', TenantFeature::CLIENT->value)->delete();
    Tenant::flushFeatureCache();

    // 1c. Mutual exclusivity Dashboard Owner
    assert(OwnerDashboard::canAccess() === false, 'OwnerDashboard::canAccess() harus false di retail mode.');
    assert(RetailOwnerDashboard::canAccess() === true, 'RetailOwnerDashboard::canAccess() harus true di retail mode.');

    // 1d. Semua 4 widget ritel aktif & berhasil menjalankan query tanpa error
    assert(RetailFinancialOverviewWidget::canView() === true, 'RetailFinancialOverviewWidget::canView() harus true di retail.');
    assert(RetailSalesChartWidget::canView() === true, 'RetailSalesChartWidget::canView() harus true di retail.');
    assert(RetailPaymentMethodChartWidget::canView() === true, 'RetailPaymentMethodChartWidget::canView() harus true di retail.');
    assert(RetailRecentSalesWidget::canView() === true, 'RetailRecentSalesWidget::canView() harus true di retail.');

    $overviewWidget = new class extends RetailFinancialOverviewWidget {
        public function exposedStats(): array
        {
            return $this->getStats();
        }
    };
    $stats = $overviewWidget->exposedStats();
    assert(count($stats) === 4, 'RetailFinancialOverviewWidget harus menghasilkan 4 kartu KPI.');

    $salesChart = new class extends RetailSalesChartWidget {
        public function exposedData(string $filter): array
        {
            $this->filter = $filter;
            return $this->getData();
        }
    };
    foreach (['week', 'month', 'year'] as $f) {
        $chartData = $salesChart->exposedData($f);
        assert(!empty($chartData['labels']) && !empty($chartData['datasets']), "RetailSalesChartWidget({$f}) harus mengembalikan datasets & labels.");
    }

    $pmChart = new class extends RetailPaymentMethodChartWidget {
        public function exposedData(string $filter): array
        {
            $this->filter = $filter;
            return $this->getData();
        }
    };
    foreach (['today', 'month', 'all'] as $f) {
        $pmData = $pmChart->exposedData($f);
        assert(!empty($pmData['labels']) && !empty($pmData['datasets']), "RetailPaymentMethodChartWidget({$f}) harus mengembalikan datasets & labels.");
    }

    tenancy()->end();
    echo "[PASS] Mode RETAIL: SettingsPage filter, LandingPage, RetailOwnerDashboard, & 4 widget ritel lulus.\n";

    // === 2. SERVICE MODE ===
    $serviceTenant = clone $tenant;
    $serviceTenant->setAttribute('store_mode', 'service');
    $customService = TenantManagerService::getDefaultBypassFeatures();
    $customService[TenantFeature::PAYROLL->value] = false;
    TenantManagerService::syncCustomFeatures($serviceTenant, $customService);

    tenancy()->initialize($serviceTenant);
    Auth::setUser($tenantUser);

    assert(app(TenantLandingPageService::class)->isRetailMode() === false, 'Landing page harus mode service.');
    $serviceAvailable = (new SettingsPage())->getAvailableFeatureLimits()->pluck('feature_code')->all();
    assert(in_array(TenantFeature::SKILL_MANAGEMENT->value, $serviceAvailable, true), 'SKILL_MANAGEMENT harus muncul di SettingsPage mode service.');
    assert(!in_array(TenantFeature::CLIENT->value, $serviceAvailable, true), 'Toggle CLIENT harus disembunyikan di SettingsPage mode service.');
    assert(!in_array(TenantFeature::PAYROLL->value, $serviceAvailable, true), 'PAYROLL (0 dari Central) tetap tidak muncul di SettingsPage mode service.');

    // CLIENT selalu aktif di mode service meskipun ada toggle OFF di DB
    DB::table('tenant_feature_toggles')->updateOrInsert(
        ['feature_code' => TenantFeature::CLIENT->value],
        ['is_enabled' => false, 'created_at' => now(), 'updated_at' => now()]
    );
    Tenant::flushFeatureCache();
    assert(tenant()->hasFeatureCode(TenantFeature::CLIENT) === true, 'CLIENT harus selalu aktif di mode service.');
    assert(ClientResource::canAccess() === true, 'ClientResource harus selalu bisa diakses di mode service.');
    assert(app(PermissionService::class)->isPermissionSlugEnabledForTenant('client') === true, 'Permission client harus selalu aktif di mode service.');
    DB::table('tenant_feature_toggles')->where('feature_code', TenantFeature::CLIENT->value)->delete();
    Tenant::flushFeatureCache();

    // 2a. Service HYBRID (POS ON): 2 widget POS inti muncul di OwnerDashboard, chart retail tetap terisolasi
    $hybridWidgets = (new OwnerDashboard())->getWidgets();
    assert(in_array(RetailFinancialOverviewWidget::class, $hybridWidgets, true), 'OwnerDashboard hybrid (POS ON) harus menyertakan RetailFinancialOverviewWidget.');
    assert(in_array(RetailRecentSalesWidget::class, $hybridWidgets, true), 'OwnerDashboard hybrid (POS ON) harus menyertakan RetailRecentSalesWidget.');
    assert(RetailFinancialOverviewWidget::getSort() >= 10, 'Sort RetailFinancialOverviewWidget di hybrid harus di bawah widget servis.');
    assert(RetailRecentSalesWidget::getSort() > RetailFinancialOverviewWidget::getSort(), 'Sort RetailRecentSalesWidget harus setelah RetailFinancialOverviewWidget.');

    assert(RetailOwnerDashboard::canAccess() === false, 'RetailOwnerDashboard::canAccess() harus false di service mode.');
    assert(RetailFinancialOverviewWidget::canView() === true, 'RetailFinancialOverviewWidget::canView() harus true di service hybrid (POS ON).');
    assert(RetailRecentSalesWidget::canView() === true, 'RetailRecentSalesWidget::canView() harus true di service hybrid (POS ON).');
    assert(RetailSalesChartWidget::canView() === false, 'RetailSalesChartWidget::canView() harus false di service mode.');
    assert(RetailPaymentMethodChartWidget::canView() === false, 'RetailPaymentMethodChartWidget::canView() harus false di service mode.');

    // 2b. Service TANPA POS (POS OFF): semua widget POS tidak tampil di OwnerDashboard
    DB::table('tenant_feature_toggles')->updateOrInsert(
        ['feature_code' => TenantFeature::POS->value],
        ['is_enabled' => false, 'created_at' => now(), 'updated_at' => now()]
    );
    Tenant::flushFeatureCache();
    $serviceOnlyWidgets = (new OwnerDashboard())->getWidgets();
    assert(!in_array(RetailFinancialOverviewWidget::class, $serviceOnlyWidgets, true), 'OwnerDashboard (POS OFF) tidak boleh menyertakan RetailFinancialOverviewWidget.');
    assert(!in_array(RetailRecentSalesWidget::class, $serviceOnlyWidgets, true), 'OwnerDashboard (POS OFF) tidak boleh menyertakan RetailRecentSalesWidget.');
    assert(RetailFinancialOverviewWidget::canView() === false, 'RetailFinancialOverviewWidget::canView() harus false saat POS OFF.');
    assert(RetailRecentSalesWidget::canView() === false, 'RetailRecentSalesWidget::canView() harus false saat POS OFF.');

    tenancy()->end();
    echo "[PASS] Mode SERVICE: LandingPage, SettingsPage (CLIENT hidden & selalu aktif), & Dashboard Hybrid POS ON/OFF lulus.\n";
} finally {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    $tenant->run(function () use ($originalLimits, $originalToggles) {
        DB::table('tenant_feature_limits')->delete();
        if (!empty($originalLimits)) {
            DB::table('tenant_feature_limits')->insert($originalLimits);
        }
        DB::table('tenant_feature_toggles')->delete();
        if (!empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
    });
    Tenant::flushFeatureCache();
}

echo "ALL TAHAP 1.4 & 1.5 SELF-CHECKS PASSED!\n";
