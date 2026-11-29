<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\BillingService;
use App\Services\TenantManagerService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;

echo "Running self-check for Tahap 1.1 & 1.2 (store_mode, immutable guard, central sync, pricing badges)...\n";

// 1. Cek TenantFeature::serviceOnlyCases(), isServiceOnly(), getDescription()
$serviceOnly = TenantFeature::serviceOnlyCases();
assert(count($serviceOnly) === 3, 'Harus ada 3 fitur khusus servis.');
assert(TenantFeature::MAX_MONTHLY_REPAIR->isServiceOnly() === true, 'MAX_MONTHLY_REPAIR harus service-only.');
assert(TenantFeature::KANBAN_TECHNICIAN->isServiceOnly() === true, 'KANBAN_TECHNICIAN harus service-only.');
assert(TenantFeature::SKILL_MANAGEMENT->isServiceOnly() === true, 'SKILL_MANAGEMENT harus service-only.');
assert(TenantFeature::POS->isServiceOnly() === false, 'POS bukan fitur service-only.');

foreach (TenantFeature::cases() as $case) {
    $desc = trim($case->getDescription());
    assert($desc !== '', "Deskripsi untuk {$case->value} tidak boleh kosong.");
    if ($case->isServiceOnly()) {
        assert(str_contains($desc, 'Khusus mode Servis'), "Deskripsi {$case->value} harus menyebut Khusus mode Servis.");
    }
}
echo "[PASS] TenantFeature serviceOnlyCases(), isServiceOnly(), dan getDescription() valid.\n";

// 2. Cek helper di luar konteks tenant
assert(tenant_store_mode() === 'service', 'Default tenant_store_mode() di luar tenant harus service.');
assert(tenant_is_retail() === false, 'Default tenant_is_retail() di luar tenant harus false.');
assert(tenant_has_service_module() === true, 'Default tenant_has_service_module() di luar tenant harus true.');
echo "[PASS] Helper tenant_store_mode/tenant_is_retail/tenant_has_service_module di luar tenant valid.\n";

// 3. Cek guard validasi & immutability pada Model Tenant (via model events)
assert(in_array('store_mode', Tenant::getCustomColumns(), true), 'store_mode harus terdaftar di Tenant::getCustomColumns().');

$invalidModeRejected = false;
try {
    $badTenant = new Tenant(['id' => 'check-invalid', 'business_name' => 'Bad Mode', 'store_mode' => 'unknown']);
    Tenant::getEventDispatcher()->dispatch('eloquent.creating: ' . Tenant::class, $badTenant);
} catch (\InvalidArgumentException $e) {
    $invalidModeRejected = true;
}
assert($invalidModeRejected === true, 'Nilai store_mode selain service/retail harus ditolak saat creating.');

$immutableRejected = false;
try {
    $existingTenant = new Tenant();
    $existingTenant->setRawAttributes(['id' => 'check-imm', 'business_name' => 'Existing', 'store_mode' => 'service'], true);
    $existingTenant->exists = true;
    $existingTenant->store_mode = 'retail';
    Tenant::getEventDispatcher()->dispatch('eloquent.updating: ' . Tenant::class, $existingTenant);
} catch (\RuntimeException $e) {
    $immutableRejected = str_contains(strtolower($e->getMessage()), 'permanen');
}
assert($immutableRejected === true, 'Perubahan store_mode pada tenant existing harus ditolak (immutable).');
echo "[PASS] Guard validasi creating & immutability updating pada Tenant::store_mode aktif.\n";

// 4. Cek helper di dalam konteks tenant & sinkronisasi fitur retail vs service
$tenant = Tenant::first();
assert($tenant !== null, 'Minimal satu tenant harus tersedia untuk self-check.');

$originalLimits = $tenant->run(fn () => DB::table('tenant_feature_limits')->get()->map(fn ($r) => (array) $r)->toArray());
$originalToggles = $tenant->run(fn () => DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray());
$originalMode = $tenant->store_mode;

try {
    $tenant->run(fn () => DB::table('tenant_feature_toggles')->delete());

    // Simulasikan tenant retail di memory tanpa menulis ke tabel tenants (agar aman baik sebelum/sesudah migrate:fresh)
    $retailTenant = clone $tenant;
    $retailTenant->setAttribute('store_mode', 'retail');

    tenancy()->initialize($retailTenant);
    assert(tenant_store_mode() === 'retail', 'tenant_store_mode() harus retail untuk tenant retail.');
    assert(tenant_is_retail() === true, 'tenant_is_retail() harus true.');
    assert(tenant_has_service_module() === false, 'tenant_has_service_module() harus false.');
    tenancy()->end();

    // Sync semua fitur ON pada tenant retail -> fitur service-only harus otomatis dipaksa 0
    $defaults = TenantManagerService::getDefaultBypassFeatures();
    TenantManagerService::syncCustomFeatures($retailTenant, $defaults);

    assert($retailTenant->hasFeatureCode(TenantFeature::POS) === true, 'POS harus tetap aktif pada tenant retail.');
    assert($retailTenant->hasFeatureCode(TenantFeature::MAX_MONTHLY_REPAIR) === false, 'MAX_MONTHLY_REPAIR harus 0 pada tenant retail.');
    assert($retailTenant->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN) === false, 'KANBAN_TECHNICIAN harus 0 pada tenant retail.');
    assert($retailTenant->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT) === false, 'SKILL_MANAGEMENT harus 0 pada tenant retail.');

    // Sync semua fitur ON pada tenant service -> fitur service-only aktif
    $serviceTenant = clone $tenant;
    $serviceTenant->setAttribute('store_mode', 'service');
    TenantManagerService::syncCustomFeatures($serviceTenant, $defaults);

    assert($serviceTenant->hasFeatureCode(TenantFeature::MAX_MONTHLY_REPAIR) === true, 'MAX_MONTHLY_REPAIR harus aktif pada tenant service.');
    assert($serviceTenant->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN) === true, 'KANBAN_TECHNICIAN harus aktif pada tenant service.');
    assert($serviceTenant->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT) === true, 'SKILL_MANAGEMENT harus aktif pada tenant service.');
    echo "[PASS] TenantManagerService otomatis menonaktifkan fitur service-only pada mode retail dan mempertahankannya pada mode service.\n";

    // 5. Cek BillingService::formatPlansForCards() membawa description & service_only
    $plans = Plan::with('planFeatures.feature')->get();
    $formatted = BillingService::formatPlansForCards($plans, false);
    $foundServiceOnly = false;
    foreach ($formatted as $planCard) {
        foreach ($planCard->features as $code => $feat) {
            assert(array_key_exists('description', $feat), "Plan feature {$code} harus memiliki key description.");
            assert(array_key_exists('service_only', $feat), "Plan feature {$code} harus memiliki key service_only.");
            if (in_array($code, ['max_monthly_repair', 'kanban_technician', 'skill_management'], true)) {
                assert($feat['service_only'] === true, "Plan feature {$code} harus service_only = true.");
                assert(!empty($feat['description']), "Plan feature {$code} harus punya description.");
                $foundServiceOnly = true;
            }
        }
    }
    echo $foundServiceOnly
        ? "[PASS] BillingService::formatPlansForCards() menyertakan description & badge service_only.\n"
        : "[PASS] BillingService::formatPlansForCards() terverifikasi (belum ada plan dengan fitur servis di DB saat ini).\n";

    // 6. Cek kompilasi Blade untuk pricing-cards.blade.php & welcome.blade.php
    foreach ([
        resource_path('views/filament/portal/components/pricing-cards.blade.php'),
        resource_path('views/welcome.blade.php'),
    ] as $bladeFile) {
        $compiled = Blade::compileString(file_get_contents($bladeFile));
        assert(str_contains($compiled, 'Khusus Servis'), "View {$bladeFile} harus memuat badge Khusus Servis.");
    }
    echo "[PASS] Blade views (pricing-cards.blade.php & welcome.blade.php) berhasil dikompilasi.\n";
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

echo "ALL TAHAP 1.1 & 1.2 SELF-CHECKS PASSED!\n";
