<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantManagerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

echo "Running self-check for central_bypass_roles & manual tenant feature config...\n";

$tenant = Tenant::first();
assert($tenant !== null, 'Minimal satu tenant harus tersedia untuk self-check.');

// Backup central_bypass_roles setting
$originalSetting = Setting::where('key', 'central_bypass_roles')->first();
$hadOriginalSetting = $originalSetting !== null;
$originalBypassValue = $originalSetting?->value;

// Backup tenant_feature_limits rows
$originalLimits = $tenant->run(fn () => DB::table('tenant_feature_limits')->get()->map(fn ($r) => (array) $r)->toArray());
$originalToggles = $tenant->run(fn () => DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray());

try {
    // 1. Cek User::canBypassSubscription() mengikuti central_bypass_roles
    $superAdmin = User::role('super_admin')->first();
    assert($superAdmin !== null, 'User super_admin tidak ditemukan.');

    Setting::updateOrCreate(['key' => 'central_bypass_roles'], ['value' => ['super_admin']]);
    settingCentral('central_bypass_roles', null, true);
    assert($superAdmin->canBypassSubscription() === true, 'super_admin harus lolos bypass saat ada di central_bypass_roles.');

    // Uji role lain tidak bisa bypass jika tidak masuk central_bypass_roles
    $nonBypassUser = User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'super_admin'))->first();
    if ($nonBypassUser) {
        assert($nonBypassUser->canBypassSubscription() === false, 'User non-bypass tidak boleh lolos canBypassSubscription().');

        // 2. Uji TenantManagerService::createTenant() menolak non-bypass tanpa subscription_id
        Auth::setUser($superAdmin);
        $rejected = false;
        try {
            TenantManagerService::createTenant([
                'business_name' => 'Self Check Rejected Tenant ' . uniqid(),
                'user_id' => $nonBypassUser->id,
                'subscription_id' => null,
                'is_active' => true,
            ]);
        } catch (\Exception $e) {
            $rejected = str_contains(strtolower($e->getMessage()), 'subscription');
        }
        assert($rejected === true, 'Non-bypass user tanpa subscription_id harus ditolak oleh TenantManagerService::createTenant().');
        echo "[PASS] Non-bypass user tanpa subscription ditolak.\n";
    }

    // Uji central_bypass_roles dinamis (ketika super_admin dihapus dari setting)
    Setting::updateOrCreate(['key' => 'central_bypass_roles'], ['value' => ['custom_nonexistent_role']]);
    settingCentral('central_bypass_roles', null, true);
    assert($superAdmin->canBypassSubscription() === false, 'canBypassSubscription() harus mengikuti perubahan central_bypass_roles.');

    // Kembalikan super_admin ke central_bypass_roles untuk pengujian berikutnya
    Setting::updateOrCreate(['key' => 'central_bypass_roles'], ['value' => ['super_admin']]);
    settingCentral('central_bypass_roles', null, true);
    echo "[PASS] canBypassSubscription() membaca central_bypass_roles secara dinamis.\n";

    // Bersihkan toggles sementara agar pengujian fokus ke layer tenant_feature_limits
    $tenant->run(fn () => DB::table('tenant_feature_toggles')->delete());

    // 3. Uji default bypass features: semua boolean ON, semua limit unlimited (termasuk hasFeatureCode(MAX_BRANCH) === true)
    $defaults = TenantManagerService::getDefaultBypassFeatures();
    assert(!array_key_exists(TenantFeature::TENANT->value, $defaults), 'TenantFeature::TENANT tidak boleh masuk fitur manual tenant.');
    TenantManagerService::syncCustomFeatures($tenant, $defaults);

    assert($tenant->hasFeatureCode(TenantFeature::POS) === true, 'Default POS harus ON.');
    assert($tenant->hasFeatureCode(TenantFeature::PAYROLL) === true, 'Default PAYROLL harus ON.');
    assert($tenant->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN) === true, 'Default KANBAN_TECHNICIAN harus ON.');
    assert($tenant->getFeatureValue(TenantFeature::MAX_BRANCH) === null, 'Default MAX_BRANCH harus unlimited (null).');
    assert($tenant->hasFeatureCode(TenantFeature::MAX_BRANCH) === true, 'hasFeatureCode(MAX_BRANCH) harus true saat unlimited.');
    echo "[PASS] Default bypass features (semua ON & unlimited) berfungsi termasuk MAX_BRANCH unlimited.\n";

    // 4. Uji mematikan fitur tertentu & mengatur angka limit via syncCustomFeatures()
    $custom = $defaults;
    $custom[TenantFeature::POS->value] = false;
    $custom[TenantFeature::PAYROLL->value] = false;
    $custom[TenantFeature::MAX_BRANCH->value] = '0';
    $custom[TenantFeature::MAX_USER->value] = '15';
    TenantManagerService::syncCustomFeatures($tenant, $custom);

    assert($tenant->hasFeatureCode(TenantFeature::POS) === false, 'POS harus OFF setelah dimatikan.');
    assert($tenant->hasFeatureCode(TenantFeature::PAYROLL) === false, 'PAYROLL harus OFF setelah dimatikan.');
    assert($tenant->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN) === true, 'KANBAN_TECHNICIAN harus tetap ON.');
    assert($tenant->hasFeatureCode(TenantFeature::MAX_BRANCH) === false, 'MAX_BRANCH = 0 harus non-aktif di hasFeatureCode().');
    assert($tenant->getFeatureValue(TenantFeature::MAX_USER) === 15, 'MAX_USER harus bernilai 15.');
    assert($tenant->hasFeatureCode(TenantFeature::MAX_USER) === true, 'MAX_USER = 15 harus aktif di hasFeatureCode().');

    // 5. Uji round-trip getTenantFeatureFormState() untuk halaman EditTenant
    $formState = TenantManagerService::getTenantFeatureFormState($tenant);
    assert($formState[TenantFeature::POS->value] === false, 'Form state POS harus false.');
    assert($formState[TenantFeature::KANBAN_TECHNICIAN->value] === true, 'Form state KANBAN_TECHNICIAN harus true.');
    assert($formState[TenantFeature::MAX_BRANCH->value] === '0', 'Form state MAX_BRANCH harus "0".');
    assert($formState[TenantFeature::MAX_USER->value] === '15', 'Form state MAX_USER harus "15".');
    assert($formState[TenantFeature::MAX_PRODUCT->value] === 'unlimited', 'Form state MAX_PRODUCT harus "unlimited".');
    echo "[PASS] Toggle off/on, limit custom, dan round-trip form state berjalan sesuai ekspektasi.\n";

    echo "ALL CHECKS PASSED!\n";
} finally {
    // Restore central_bypass_roles setting
    if ($hadOriginalSetting) {
        Setting::updateOrCreate(['key' => 'central_bypass_roles'], ['value' => $originalBypassValue]);
    } else {
        Setting::where('key', 'central_bypass_roles')->delete();
    }
    settingCentral('central_bypass_roles', null, true);

    // Restore tenant_feature_limits & toggles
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
