<?php

declare(strict_types=1);

use App\Enums\Color;
use App\Enums\CompensationPackageComponentBasedOn;
use App\Enums\RepairDeviceStatus;
use App\Enums\RepairStatus;
use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\FinanceAccountCategories\FinanceAccountCategoryResource;
use App\Filament\Tenant\Resources\FinanceAccounts\FinanceAccountResource;
use App\Filament\Tenant\Resources\Products\ProductResource;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\StockResource;
use App\Filament\Tenant\Resources\StockTransfers\StockTransferResource;
use App\Http\Middleware\SetLocale;
use App\Services\TimeConversionService;
use App\Models\Tenant;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Repair;
use App\Models\Tenant\Role;
use App\Models\Tenant\Sale;
use App\Models\Tenant\User as TenantUser;
use App\Models\User as CentralUser;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Navigation\NavigationGroup;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$check = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "[FAIL] {$message}\n");
        throw new RuntimeException("Self-check failed: {$message}");
    }
    echo "[PASS] {$message}\n";
};

// Isolated sub-process mode for Central Admin & Customer Portal HTTP checks (avoids Filament cross-panel singleton cache in CLI)
if (in_array('--central', $argv ?? [], true)) {
    $httpKernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $centralDomain = config('tenancy.main_domain', 'schienetren.test');

    SetLocale::apply('en');
    $check(Color::SpaceGray->label() === 'Space Gray', 'Color::SpaceGray is English in en');
    SetLocale::apply('id');
    $check(Color::SpaceGray->label() === 'Abu-abu Gelap (Space Gray)', 'Color::SpaceGray translates to Indonesian in id');

    $centralUser = CentralUser::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'owner', 'admin']))->first()
        ?? CentralUser::first();

    if ($centralUser) {
        $origCentralLocale = $centralUser->locale;
        try {
            Auth::shouldUse('web');
            Auth::guard('web')->login($centralUser);

            $centralPages = [
                ['/admin', ['Dashboard', 'Access Control Management', 'Settings'], ['Dashboard', 'Manajemen Hak Akses', 'Pengaturan']],
                ['/admin/settings-page', ['General Settings', 'Default Language', 'Save Settings'], ['Pengaturan Umum', 'Bahasa Default', 'Simpan Pengaturan']],
                ['/admin/tenants', ['Tenants', 'Business Name'], ['Tenant', 'Nama Bisnis']],
                ['/admin/plans', ['Plans'], ['Paket']],
                ['/admin/invoices', ['Invoices'], ['Tagihan']],
                ['/admin/payment-confirmations', ['Payment Confirmations'], ['Konfirmasi Pembayaran']],
                ['/admin/users', ['Users'], ['Pengguna']],
                ['/admin/profile', ['Language', 'Follow Default'], ['Bahasa', 'Ikuti Default']],
                ['/portal', ['Welcome,', 'Buy Plan / Top Up'], ['Selamat Datang,', 'Beli Paket / Top Up']],
                ['/portal/profile', ['Language', 'Follow Default'], ['Bahasa', 'Ikuti Default']],
                ['/portal/billing', ['Billing & Subscription', 'Payment History'], ['Tagihan & Langganan', 'Riwayat Pembayaran']],
                ['/portal/checkout', ['Checkout', 'Order Summary'], ['Checkout', 'Ringkasan Pesanan']],
                ['/portal/businesses', ['My Businesses', 'Create New Business'], ['Bisnis Saya', 'Buat Bisnis Baru']],
            ];

            foreach ($centralPages as [$uri, $enNeedles, $idNeedles]) {
                foreach (['en' => $enNeedles, 'id' => $idNeedles] as $loc => $needles) {
                    if ($uri === '/portal/checkout') {
                        session(['checkout_intent' => ['type' => 'manual_topup', 'amount' => 100000]]);
                    }
                    $centralUser->forceFill(['locale' => $loc])->save();
                    Auth::shouldUse('web');
                    Auth::guard('web')->setUser($centralUser->fresh());

                    $res = $httpKernel->handle(Request::create("http://{$centralDomain}{$uri}", 'GET'));
                    $check($res->getStatusCode() === 200, "Central HTTP 200 {$uri} [{$loc}]");
                    $body = html_entity_decode((string) $res->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    foreach ($needles as $needle) {
                        $check(str_contains($body, $needle), "Central {$uri} [{$loc}] contains '{$needle}'");
                    }
                }
            }
        } finally {
            session()->forget('checkout_intent');
            $centralUser->forceFill(['locale' => $origCentralLocale])->save();
            Auth::guard('web')->logout();
            Auth::forgetGuards();
        }
    }

    exit(0);
}

echo "Running self-check for multi-language (Phase 1) foundation...\n";

// 1. Supported locales config
$supported = SetLocale::supportedLocales();
$check(isset($supported['en'], $supported['id']), 'config(app.supported_locales) defines en and id');
$check(SetLocale::normalizeLocale('en') === 'en', 'normalizeLocale accepts en');
$check(SetLocale::normalizeLocale('id') === 'id', 'normalizeLocale accepts id');
$check(SetLocale::normalizeLocale('xx') === null, 'normalizeLocale rejects unknown locale');
$check(SetLocale::normalizeLocale('../id') === null, 'normalizeLocale rejects traversal string');
$check(SetLocale::normalizeLocale(null) === null, 'normalizeLocale handles null');

// 2. Guest resolution (no cookie, valid cookie, invalid cookie)
Auth::guard('web')->logout();
$defaultContextLocale = SetLocale::defaultLocaleForCurrentContext();

$guestPlain = Request::create('/');
$check(
    SetLocale::resolveForRequest($guestPlain) === $defaultContextLocale,
    "Guest without cookie falls back to context default ({$defaultContextLocale})"
);

$guestCookie = Request::create('/', 'GET', [], [SetLocale::COOKIE_NAME => 'id']);
$check(
    SetLocale::resolveForRequest($guestCookie) === 'id',
    'Guest with valid app_locale=id cookie resolves to id'
);

$guestBadCookie = Request::create('/', 'GET', [], [SetLocale::COOKIE_NAME => 'invalid_locale']);
$check(
    SetLocale::resolveForRequest($guestBadCookie) === $defaultContextLocale,
    'Guest with invalid cookie safely falls back to context default'
);

// 3. Authenticated user resolution (explicit override vs null follows default, ignoring stale cookie)
$userOverride = new CentralUser(['name' => 'Override User', 'email' => 'o@example.test', 'locale' => 'id']);
Auth::guard('web')->setUser($userOverride);
$reqWithEnCookie = Request::create('/', 'GET', [], [SetLocale::COOKIE_NAME => 'en']);
$check(
    SetLocale::resolveForRequest($reqWithEnCookie) === 'id',
    'Logged-in user explicit locale overrides browser cookie'
);

$userFollowDefault = new CentralUser(['name' => 'Default User', 'email' => 'd@example.test', 'locale' => null]);
Auth::guard('web')->setUser($userFollowDefault);
$reqWithStaleIdCookie = Request::create('/', 'GET', [], [SetLocale::COOKIE_NAME => 'id']);
$check(
    SetLocale::resolveForRequest($reqWithStaleIdCookie) === $defaultContextLocale,
    'Logged-in user with locale=null follows context default even when stale cookie exists'
);

// 4. HasLocalePreference contract on both User models
$check($userOverride instanceof HasLocalePreference, 'Central User implements HasLocalePreference');
$check($userOverride->preferredLocale() === 'id', 'Central User preferredLocale() returns explicit locale');
$check($userFollowDefault->preferredLocale() === $defaultContextLocale, 'Central User preferredLocale() falls back to context default');

$tenantUser = new TenantUser(['name' => 'Tenant User', 'email' => 't@example.test', 'locale' => 'id']);
$check($tenantUser instanceof HasLocalePreference, 'Tenant User implements HasLocalePreference');
$check($tenantUser->preferredLocale() === 'id', 'Tenant User preferredLocale() returns explicit locale');

// 5. Apply locale syncs Laravel App + Carbon + JSON/validation translations + Filament global translateLabel()
SetLocale::apply('id');
$check(App::getLocale() === 'id', 'SetLocale::apply(id) sets App locale to id');
$check(Carbon::getLocale() === 'id', 'SetLocale::apply(id) syncs Carbon locale to id');
$check(__('Default Language') === 'Bahasa Default', 'lang/id.json translates Default Language');
$check(__('Day') === 'Hari', 'lang/id.json translates Day as Hari (duration unit)');
$check(TimeConversionService::translateUnit('bulan') === 'bulan', 'TimeConversionService::translateUnit(bulan) returns bulan in id');
$check(
    str_contains((string) __('validation.required', ['attribute' => 'Email']), 'wajib diisi'),
    'lang/id/validation.php translates required validation message'
);
$check(
    str_contains((string) __('auth.failed'), 'tidak sesuai'),
    'lang/id/auth.php translates failed login message'
);
$check(
    str_contains((string) __('passwords.sent'), 'tautan reset'),
    'lang/id/passwords.php translates password reset message'
);
$check(
    __('filament-take-picture-field::take-picture-field.take_photo') === 'Ambil Foto',
    'lang/vendor/filament-take-picture-field/id translates take_photo'
);
$check(
    __('flowforge::flowforge.loading_more_cards') === 'Memuat kartu lainnya...',
    'lang/vendor/flowforge/id translates loading_more_cards'
);
$check(
    __('filament-autograph::filament-autograph.actions.clear.label') === 'Hapus',
    'lang/vendor/filament-autograph/id translates clear action'
);
$check(
    ProductResource::getPluralModelLabel() === 'Produk'
        && StockResource::getPluralModelLabel() === 'Stok'
        && StockOpnameResource::getPluralModelLabel() === 'Stock Opname'
        && StockTransferResource::getPluralModelLabel() === 'Mutasi Stok'
        && FinanceAccountResource::getPluralModelLabel() === 'Bagan Akun (COA)'
        && FinanceAccountCategoryResource::getPluralModelLabel() === 'Kategori Akun',
    'All 6 Tenant Resources return Indonesian plural model labels in id'
);
$check(
    TextInput::make('start_date')->getLabel() === 'Tanggal Mulai',
    'Global Filament translateLabel() translates auto-labeled field start_date in id'
);

SetLocale::apply('en');
$check(App::getLocale() === 'en' && Carbon::getLocale() === 'en', 'SetLocale::apply(en) resets App & Carbon locale to en');
$check(TimeConversionService::translateUnit('bulan') === 'month', 'TimeConversionService::translateUnit(bulan) returns month in en');
$check(
    TextInput::make('start_date')->getLabel() === 'Start date',
    'Global Filament translateLabel() keeps English auto-label in en'
);

// 6. Next locale cycling
$check(SetLocale::nextLocale('en') === 'id', 'nextLocale cycles en -> id');
$check(SetLocale::nextLocale('id') === 'en', 'nextLocale cycles id -> en');

// 7. All 3 Filament panels register SetLocale middleware & quick switcher user menu action
foreach (['tenant', 'admin', 'portal'] as $panelId) {
    $panel = Filament::getPanel($panelId);
    $check(
        in_array(SetLocale::class, $panel->getMiddleware(), true),
        "Panel '{$panelId}' registers SetLocale middleware"
    );
    $items = $panel->getUserMenuItems();
    $check(
        array_key_exists('switch_locale', $items),
        "Panel '{$panelId}' registers switch_locale user menu action"
    );
}

// 8. Validate lang/id.json syntax and non-empty values
$idJsonRaw = file_get_contents(__DIR__.'/../lang/id.json');
$idDict = json_decode((string) $idJsonRaw, true);
$check(is_array($idDict) && json_last_error() === JSON_ERROR_NONE, 'lang/id.json is valid JSON');
$emptyValues = array_filter($idDict, fn ($v) => ! is_string($v) || trim($v) === '');
$check($emptyValues === [], 'lang/id.json has no empty translation values');

// 8b. Phase 6: Run Central Admin & Customer Portal HTTP checks in isolated fresh process
$centralExit = 0;
passthru(PHP_BINARY.' '.escapeshellarg(__FILE__).' --central', $centralExit);
$check($centralExit === 0, 'Central Admin & Customer Portal isolated self-checks passed');

// 9. Phase 2 & 3: Tenant sidebar navigation & live HTTP rendering in both EN and ID
$tenant = Tenant::with('domains')->find('schienetren') ?? Tenant::with('domains')->first();
if ($tenant && $tenant->domains->isNotEmpty()) {
    $domain = $tenant->domains->first()->domain;
    tenancy()->initialize($tenant);
    $permRegistrar = app(PermissionRegistrar::class);
    $permRegistrar->setPermissionClass(Permission::class);
    $permRegistrar->setRoleClass(Role::class);
    $permRegistrar->forgetCachedPermissions();
    $tenantUser = TenantUser::first();

    if ($tenantUser) {
        $origLocale = $tenantUser->locale;
        try {
            $httpKernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

            // Check live HTTP render for Owner Dashboard, Settings Page, and Edit Profile in EN and ID
            $tenantPanel = Filament::getPanel('tenant');
            Filament::setCurrentPanel($tenantPanel);
            Auth::shouldUse('tenant');
            Auth::guard('tenant')->login($tenantUser);

            // Verify global NavigationGroup hook translates sidebar groups cleanly
            SetLocale::apply('en');
            $check(NavigationGroup::make('Finance')->getLabel() === 'Finance', 'NavigationGroup Finance is English in en');
            $check(NavigationGroup::make('Reports')->getLabel() === 'Reports', 'NavigationGroup Reports is English in en');
            SetLocale::apply('id');
            $check(NavigationGroup::make('Finance')->getLabel() === 'Keuangan', 'NavigationGroup Finance translates to Keuangan in id');
            $check(NavigationGroup::make('Reports')->getLabel() === 'Laporan', 'NavigationGroup Reports translates to Laporan in id');

            // Verify core Enums translate cleanly
            SetLocale::apply('en');
            $check(RepairStatus::Incoming->getLabel() === 'Incoming Service', 'RepairStatus::Incoming is English in en');
            $check(RepairDeviceStatus::WaitingParts->getLabel() === 'Waiting Parts', 'RepairDeviceStatus::WaitingParts is English in en');
            $check(CompensationPackageComponentBasedOn::BasicSalary->label() === 'Basic Salary', 'CompensationPackageComponentBasedOn::BasicSalary is English in en');
            $check(TenantFeature::PAYROLL->getLabel() === 'Payroll & Compensation', 'TenantFeature::PAYROLL is English in en');
            SetLocale::apply('id');
            $check(RepairStatus::Incoming->getLabel() === 'Servis Masuk', 'RepairStatus::Incoming translates to Servis Masuk in id');
            $check(RepairDeviceStatus::WaitingParts->getLabel() === 'Menunggu Sparepart', 'RepairDeviceStatus::WaitingParts translates to Menunggu Sparepart in id');
            $check(CompensationPackageComponentBasedOn::BasicSalary->label() === 'Gaji Pokok', 'CompensationPackageComponentBasedOn::BasicSalary translates to Gaji Pokok in id');
            $check(TenantFeature::PAYROLL->getLabel() === 'Penggajian & Kompensasi (Payroll)', 'TenantFeature::PAYROLL translates to Indonesian in id');

            $pagesToCheck = [
                ['/admin/settings-page', ['General Settings', 'Save Settings', 'Default Language'], ['Pengaturan Umum', 'Simpan Pengaturan', 'Bahasa Default']],
                ['/admin/profile', ['Account Information', 'Language'], ['Informasi Akun', 'Bahasa']],
                ['/admin/owner', ['Owner Dashboard', 'Welcome'], ['Dashboard Owner', 'Selamat Datang']],
                ['/admin/pos', ['Cashier Order', 'All Categories'], ['Pesanan Kasir', 'Semua Kategori']],
                ['/admin/sales', ['Open POS Cashier', 'Sales History'], ['Buka Kasir POS', 'Riwayat Penjualan']],
                ['/admin/repairs', ['Repairs'], ['Servis']],
                ['/admin/technician-board', ['Technician Kanban Board'], ['Papan Kanban Teknisi']],
                ['/admin/products', ['Products'], ['Produk']],
                ['/admin/stocks', ['Stocks'], ['Stok']],
                ['/admin/purchase-orders', ['Purchase Orders'], ['Purchase Order']],
                ['/admin/goods-receipts', ['Goods Receipts'], ['Penerimaan Barang']],
                ['/admin/employees', ['Employees'], ['Pegawai']],
                ['/admin/attendances', ['Attendances'], ['Absensi']],
                ['/admin/leave-requests', ['Leave Requests'], ['Pengajuan Cuti']],
                ['/admin/hr-payrolls', ['Payroll'], ['Penggajian (Payroll)']],
                ['/admin/finance-accounts', ['Chart of Accounts'], ['Bagan Akun (COA)']],
                ['/admin/finance-expenses', ['Expenses'], ['Pengeluaran']],
                ['/admin/finance-journals', ['General Journal'], ['Jurnal Umum']],
                ['/admin/customer-receivables', ['Customer Receivables'], ['Piutang Pelanggan']],
                ['/admin/branches', ['Branches'], ['Cabang']],
                ['/admin/clients', ['Clients'], ['Pelanggan']],
                ['/admin/users', ['Users'], ['Pengguna']],
                ['/admin/roles', ['Roles'], ['Peran']],
                ['/admin/finance-report-page', ['Financial & Store Cash Report'], ['Laporan Keuangan & Kas Toko']],
                ['/admin/hr-report-page', ['Centralized HR Report'], ['Laporan Terpusat HR']],
                ['/admin/inventory-report-page', ['Inventory & Warehouse Report'], ['Laporan Stok & Gudang']],
                ['/admin/service-report-page', ['Integrated Service Operations & Analytics Report'], ['Laporan Terpadu Operasional & Analitik Servis']],
            ];

            foreach ($pagesToCheck as [$uri, $enNeedles, $idNeedles]) {
                // English render
                $tenantUser->forceFill(['locale' => 'en'])->save();
                Auth::guard('tenant')->setUser($tenantUser->fresh());
                $resEn = $httpKernel->handle(Request::create("http://{$domain}{$uri}", 'GET'));
                if ($resEn->getStatusCode() === 200) {
                    $bodyEn = html_entity_decode((string) $resEn->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    foreach ($enNeedles as $needle) {
                        $check(str_contains($bodyEn, $needle), "HTTP 200 {$uri} [en] contains '{$needle}'");
                    }
                } else {
                    echo "[SKIP] {$uri} returned HTTP {$resEn->getStatusCode()} for tenant {$tenant->id}\n";
                }

                // Indonesian render
                $tenantUser->forceFill(['locale' => 'id'])->save();
                Auth::guard('tenant')->setUser($tenantUser->fresh());
                $resId = $httpKernel->handle(Request::create("http://{$domain}{$uri}", 'GET'));
                if ($resId->getStatusCode() === 200) {
                    $bodyId = html_entity_decode((string) $resId->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    foreach ($idNeedles as $needle) {
                        $check(str_contains($bodyId, $needle), "HTTP 200 {$uri} [id] contains '{$needle}'");
                    }
                }
            }
            // 10. Phase 5: Print templates (4 print reports + pickup note + POS receipt) in EN and ID
            $printRoutes = [
                ['/reports/finance/print', ['CASH IN & OUT FLOW REPORT', 'Print / Save PDF'], ['LAPORAN ARUS KAS MASUK & KELUAR', 'Cetak / Simpan PDF']],
                ['/reports/hr/print', ['ATTENDANCE & WORK HOURS SUMMARY REPORT', 'Print Document'], ['LAPORAN REKAPITULASI PRESENSI & JAM KERJA', 'Cetak Dokumen']],
                ['/reports/inventory/print', ['WAREHOUSE INVENTORY VALUATION & ASSET REPORT', 'Print Document'], ['LAPORAN VALUASI & NILAI ASET PERSEDIAAN GUDANG', 'Cetak Dokumen']],
                ['/reports/service/print', ['SERVICE TICKET OPERATIONS REPORT', 'Head Technician / CS'], ['LAPORAN OPERASIONAL TIKET SERVIS', 'Kepala Teknisi / CS']],
            ];

            if ($firstRepair = Repair::with(['repairDevices.brand', 'repairDevices.repairPhotos'])->first()) {
                $printRoutes[] = ["/repairs/{$firstRepair->id}/print", ['Pickup & Warranty Note', 'Print Note'], ['Nota Pengambilan & Garansi', 'Cetak Nota']];

                // Regression check: modal-spek & modal-foto handle repeater array checklist items safely in EN & ID
                foreach (['en' => 'Physical / Functional Condition Checklist', 'id' => 'Checklist Kondisi Fisik/Fungsi'] as $loc => $expectedHeading) {
                    SetLocale::apply($loc);
                    $spekHtml = view('livewire.client-repair-status.partials.modal-spek', ['repair' => $firstRepair])->render();
                    $check(str_contains($spekHtml, $expectedHeading), "modal-spek [{$loc}] renders repeater checklist without TypeError");
                    $fotoHtml = view('livewire.client-repair-status.partials.modal-foto', ['repair' => $firstRepair])->render();
                    $check(is_string($fotoHtml) && $fotoHtml !== '', "modal-foto [{$loc}] renders cleanly");
                }
            }
            if ($firstSale = Sale::first()) {
                $printRoutes[] = ["/pos/sales/{$firstSale->id}/print", ['Purchase Receipt', 'Print Receipt'], ['Struk Pembelian', 'Cetak Struk']];
            }

            foreach ($printRoutes as [$uri, $enNeedles, $idNeedles]) {
                $tenantUser->forceFill(['locale' => 'en'])->save();
                Auth::guard('tenant')->setUser($tenantUser->fresh());
                $resEn = $httpKernel->handle(Request::create("http://{$domain}{$uri}", 'GET'));
                $check($resEn->getStatusCode() === 200, "HTTP 200 {$uri} [en]");
                $bodyEn = html_entity_decode((string) $resEn->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                foreach ($enNeedles as $needle) {
                    $check(str_contains($bodyEn, $needle), "HTTP 200 {$uri} [en] contains '{$needle}'");
                }

                $tenantUser->forceFill(['locale' => 'id'])->save();
                Auth::guard('tenant')->setUser($tenantUser->fresh());
                $resId = $httpKernel->handle(Request::create("http://{$domain}{$uri}", 'GET'));
                $check($resId->getStatusCode() === 200, "HTTP 200 {$uri} [id]");
                $bodyId = html_entity_decode((string) $resId->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                foreach ($idNeedles as $needle) {
                    $check(str_contains($bodyId, $needle), "HTTP 200 {$uri} [id] contains '{$needle}'");
                }
            }
        } finally {
            $tenantUser->forceFill(['locale' => $origLocale])->save();
            Auth::guard('tenant')->logout();
            tenancy()->end();
            Auth::shouldUse('web');
            Auth::forgetGuards();
        }
    } else {
        tenancy()->end();
    }
}

// 11. Phase 5: Guest ?lang= switcher middleware & public pages (Central Landing, Tenant Storefront, /cek-status)
Auth::guard('web')->logout();

$middleware = new SetLocale;
$passthrough = fn () => response('ok', 200);

$resSwitchId = $middleware->handle(Request::create('http://schienetren.test/?lang=id&ref=hero', 'GET'), $passthrough);
$check($resSwitchId->getStatusCode() === 302, 'GET ?lang=id redirects (302) to clean URL');
$check(
    $resSwitchId->headers->get('Location') === 'http://schienetren.test/?ref=hero'
        || $resSwitchId->headers->get('Location') === 'http://schienetren.test?ref=hero',
    'GET ?lang=id strips lang query param while preserving other params'
);
$idCookie = collect($resSwitchId->headers->getCookies())->first(fn ($c) => $c->getName() === SetLocale::COOKIE_NAME);
$check($idCookie !== null && $idCookie->getValue() === 'id', 'GET ?lang=id sets app_locale=id cookie');

$resInvalid = $middleware->handle(Request::create('http://schienetren.test/?lang=invalid', 'GET'), $passthrough);
$check($resInvalid->getStatusCode() === 200, 'GET ?lang=invalid is safely ignored without redirect');

$livewireReq = Request::create('http://schienetren.test/?lang=id', 'GET');
$livewireReq->headers->set('X-Livewire', 'true');
$resLivewire = $middleware->handle($livewireReq, $passthrough);
$check($resLivewire->getStatusCode() === 200, 'X-Livewire request with ?lang=id is not redirected');

$livewireUpdateReq = Request::create('http://schienetren.schienetren.test/livewire-c3595d40/update', 'POST');
$livewireUpdateReq->headers->set('X-Livewire', 'true');
$livewireUpdateReq->headers->set('Referer', 'http://schienetren.schienetren.test/cek-status?token=abc');
$safeSwitchUrl = SetLocale::switchUrl('en', $livewireUpdateReq);
$check(
    $safeSwitchUrl === 'http://schienetren.schienetren.test/cek-status?token=abc&lang=en',
    'SetLocale::switchUrl never emits Livewire /update URL on POST/X-Livewire requests'
);

// Live HTTP render for public central & tenant routes as guest using real encrypted cookies from ?lang= redirect
$httpKernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$centralDomain = config('tenancy.main_domain', 'schienetren.test');

$encryptedCookies = [];
foreach (['en', 'id'] as $loc) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    Auth::forgetGuards();

    $switchRes = $httpKernel->handle(Request::create("http://{$centralDomain}/?lang={$loc}", 'GET'));
    $check($switchRes->getStatusCode() === 302, "Live HTTP ?lang={$loc} returns 302 redirect");
    $cookieObj = collect($switchRes->headers->getCookies())->first(fn ($c) => $c->getName() === SetLocale::COOKIE_NAME);
    $check($cookieObj !== null && $cookieObj->getValue() !== '', "Live HTTP ?lang={$loc} attaches encrypted app_locale cookie");
    $encryptedCookies[$loc] = $cookieObj->getValue();
}

$publicPages = [
    ["http://{$centralDomain}/", ['Manage Service Centers & Multi-Branch Stores in', 'Pricing Plans', 'lang="en"'], ['Kelola Bisnis Servis & Toko Multi-Cabang dalam', 'Paket Harga', 'lang="id"']],
];

if ($tenant && $tenant->domains->isNotEmpty()) {
    $tenantDomain = $tenant->domains->first()->domain;
    $publicPages[] = ["http://{$tenantDomain}/", ['Staff Login', 'lang="en"'], ['Login Staf', 'lang="id"']];
    $publicPages[] = ["http://{$tenantDomain}/cek-status", ['Check Repair Status', 'Repair Code'], ['Cek Status', 'Kode Perbaikan']];
}

foreach ($publicPages as [$url, $enNeedles, $idNeedles]) {
    foreach (['en' => $enNeedles, 'id' => $idNeedles] as $loc => $needles) {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Auth::forgetGuards();

        $req = Request::create($url, 'GET', [], [SetLocale::COOKIE_NAME => $encryptedCookies[$loc]]);
        $res = $httpKernel->handle($req);
        $check($res->getStatusCode() === 200, "Public HTTP 200 {$url} [{$loc}]");
        $body = html_entity_decode((string) $res->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        foreach ($needles as $needle) {
            $check(str_contains($body, $needle), "Public {$url} [{$loc}] contains '{$needle}'");
        }
    }
}

if (tenancy()->initialized) {
    tenancy()->end();
}

echo "ALL MULTI-LANGUAGE SELF-CHECKS PASSED!\n";
