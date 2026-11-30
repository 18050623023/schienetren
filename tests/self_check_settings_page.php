<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\Settings\Actions\LoadTenantSettings;
use App\Filament\Tenant\Pages\Settings\Actions\ResolveAvailableFeatures;
use App\Filament\Tenant\Pages\Settings\Actions\SaveTenantSettings;
use App\Filament\Tenant\Pages\Settings\SettingsPage;
use App\Models\Tenant;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\FinanceAccount;
use App\Models\Tenant\Setting;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function checkAssert(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$message}" . PHP_EOL;
}

// 1. Central/non-tenancy form construction must remain lazy & safe (no DB crash)
$page = new SettingsPage();
$centralSchema = $page->form(Schema::make($page));
$centralComponents = $centralSchema->getComponents();
checkAssert(count($centralComponents) === 1 && $centralComponents[0] instanceof Tabs, 'SettingsPage::form() returns Tabs without tenancy');
checkAssert(count($centralComponents[0]->getDefaultChildComponents()) === 5, 'Without feature limits, form defines 5 base tabs');

$tenant = Tenant::first();
if (! $tenant) {
    echo "SKIP: No tenant found in database; central checks passed." . PHP_EOL;
    exit(0);
}

$originalSettings = [];
$originalToggles = [];
$oldLogoPath = 'images/branding/self-check-old-' . uniqid() . '.png';
$newLogoPath = 'images/branding/self-check-new-' . uniqid() . '.png';

try {
    tenancy()->initialize($tenant);

    $originalSettings = DB::table('settings')->get()->map(fn ($r) => (array) $r)->toArray();
    $originalToggles = DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray();

    // 2. ResolveAvailableFeatures matches SettingsPage wrapper
    $resolver = new ResolveAvailableFeatures();
    $limits = $resolver->execute();
    $wrapperLimits = $page->getAvailableFeatureLimits();
    checkAssert(
        $limits->pluck('feature_code')->all() === $wrapperLimits->pluck('feature_code')->all(),
        'ResolveAvailableFeatures::execute() matches SettingsPage::getAvailableFeatureLimits()'
    );

    // 3. Form tabs with active tenant
    $tenantSchema = $page->form(Schema::make($page));
    $tabsComponent = $tenantSchema->getComponents()[0];
    $expectedTabCount = $limits->isEmpty() ? 5 : 6;
    checkAssert(
        count($tabsComponent->getDefaultChildComponents()) === $expectedTabCount,
        "Tenant form defines {$expectedTabCount} tabs"
    );

    // 4. LoadTenantSettings defaults & batch COA validation
    $loader = new LoadTenantSettings();
    $loaded = $loader->execute($limits);
    checkAssert(array_key_exists('default_client_name', $loaded), 'default_client_name exists in LoadTenantSettings for POS walk-in client');
    checkAssert(array_key_exists('brand_name', $loaded) && array_key_exists('invoice_prefix', $loaded), 'Core setting keys exist in LoadTenantSettings');

    $coaKeys = [
        'finance_account_cash',
        'finance_account_inventory',
        'finance_account_ap',
        'finance_account_revenue_repair',
        'finance_account_salary_expense',
        'finance_account_general_expense',
    ];
    foreach ($coaKeys as $coaKey) {
        $id = $loaded[$coaKey];
        checkAssert(
            $id === null || FinanceAccount::where('id', $id)->exists(),
            "COA key {$coaKey} resolves to valid account ID or null"
        );
    }

    // 5. Lazy memoized option resolvers
    $accountOptionsResolver = $loader->financeAccountOptionsResolver();
    $accountOptions = $accountOptionsResolver();
    checkAssert(is_array($accountOptions), 'financeAccountOptionsResolver() returns array');
    checkAssert($accountOptionsResolver() === $accountOptions, 'financeAccountOptionsResolver() returns memoized array');

    $roleOptionsResolver = $loader->roleOptionsResolver();
    $roleOptions = $roleOptionsResolver();
    checkAssert(is_array($roleOptions), 'roleOptionsResolver() returns array');
    checkAssert($roleOptionsResolver() === $roleOptions, 'roleOptionsResolver() returns memoized array');

    // 6. SaveTenantSettings: Setting upsert, FeatureToggle upsert, old brand_logo cleanup, cache flush
    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    Storage::disk('public')->put($oldLogoPath, $tinyPng);
    Storage::disk('public')->put($newLogoPath, $tinyPng);
    Setting::updateOrCreate(['key' => 'brand_logo'], ['value' => $oldLogoPath]);
    settingTenant('brand_logo', null, true);

    $testFeatureCode = $limits->first()?->feature_code ?? TenantFeature::POS->value;
    $saver = new SaveTenantSettings();
    $saver->execute([
        'brand_name' => 'SelfCheck Brand Refactor',
        'brand_logo' => $newLogoPath,
        'feature_toggle_' . $testFeatureCode => false,
    ]);

    checkAssert(settingTenant('brand_name') === 'SelfCheck Brand Refactor', 'SaveTenantSettings persists Setting and flushes settingTenant cache');
    checkAssert(! Storage::disk('public')->exists($oldLogoPath), 'SaveTenantSettings deletes replaced brand_logo file');
    checkAssert(Storage::disk('public')->exists($newLogoPath), 'SaveTenantSettings keeps new brand_logo file');

    $savedToggle = FeatureToggle::where('feature_code', $testFeatureCode)->first();
    checkAssert($savedToggle !== null && (bool) $savedToggle->is_enabled === false, 'SaveTenantSettings persists feature_toggle_* into tenant_feature_toggles');
} finally {
    if (tenancy()->initialized) {
        if (Storage::disk('public')->exists($oldLogoPath)) {
            Storage::disk('public')->delete($oldLogoPath);
        }
        if (Storage::disk('public')->exists($newLogoPath)) {
            Storage::disk('public')->delete($newLogoPath);
        }

        DB::table('settings')->delete();
        if (! empty($originalSettings)) {
            DB::table('settings')->insert($originalSettings);
        }

        DB::table('tenant_feature_toggles')->delete();
        if (! empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }

        settingTenant('brand_name', null, true);
        tenancy()->end();
    }
}

echo PHP_EOL . 'ALL SETTINGS PAGE REFACTOR SELF-CHECKS PASSED!' . PHP_EOL;
