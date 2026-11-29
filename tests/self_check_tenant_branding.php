<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Tenant;
use App\Models\Tenant\Setting;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Storage;

function assertSameValue(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$label}" . PHP_EOL;
}

// 1. Central context checks
assertSameValue(null, tenant_primary_color(), 'Central context: tenant_primary_color() is null');
assertSameValue(null, tenant_brand_logo_url(), 'Central context: tenant_brand_logo_url() is null');
assertSameValue(11, count(tenant_primary_palette()), 'Central context: tenant_primary_palette() returns 11 shades');

$tenant = Tenant::with('domains')->first();
if (! $tenant) {
    echo "SKIP: No tenant found in database; central checks passed." . PHP_EOL;
    exit(0);
}

$originalColor = null;
$originalLogo = null;
$testLogoPath = 'branding/self-check-logo-' . uniqid() . '.png';

try {
    tenancy()->initialize($tenant);

    // Save original settings so test is non-destructive
    $originalColor = Setting::where('key', 'color_primary')->first()?->value;
    $originalLogo = Setting::where('key', 'brand_logo')->first()?->value;

    // 2. Public disk URL under tenancy
    assertSameValue('/tenancy/assets', config('filesystems.disks.public.url'), 'Tenant public disk URL points to /tenancy/assets');

    // 3. Valid primary color + FilamentColor override on TenancyBootstrapped
    Setting::updateOrCreate(['key' => 'color_primary'], ['value' => '#10b981']);
    settingTenant('color_primary', null, true);

    // Simulate fresh HTTP request lifecycle: SetUpPanel (default Amber) -> TenancyBootstrapped
    tenancy()->end();
    app()->forgetInstance(\Filament\Support\Colors\ColorManager::class);
    FilamentColor::register(['primary' => Color::Amber]);
    tenancy()->initialize($tenant);

    $expectedEmerald = Color::generatePalette('#10b981');
    assertSameValue('#10b981', tenant_primary_color(), 'tenant_primary_color() returns saved hex');
    assertSameValue($expectedEmerald, tenant_primary_palette(), 'tenant_primary_palette() matches emerald palette');
    assertSameValue($expectedEmerald, FilamentColor::getColor('primary'), 'FilamentColor primary overridden by tenant color');

    // 4. Invalid color falls back safely without exception
    Setting::updateOrCreate(['key' => 'color_primary'], ['value' => 'not-a-valid-color']);
    settingTenant('color_primary', null, true);
    assertSameValue(null, tenant_primary_color(), 'Invalid color_primary safely returns null');
    assertSameValue(11, count(tenant_primary_palette()), 'Invalid color_primary safely falls back to 11-shade palette');

    // 5. Logo upload storage + panel brandLogo & favicon + missing file fallback
    Storage::disk('public')->put($testLogoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    Setting::updateOrCreate(['key' => 'brand_logo'], ['value' => $testLogoPath]);
    settingTenant('brand_logo', null, true);

    $logoUrl = tenant_brand_logo_url();
    $expectedMtime = Storage::disk('public')->lastModified($testLogoPath);
    assertSameValue(true, is_string($logoUrl) && str_ends_with($logoUrl, '/tenancy/assets/' . $testLogoPath . '?v=' . $expectedMtime), 'tenant_brand_logo_url() resolves via tenancy/assets with mtime cache-buster');
    assertSameValue('/tenancy/assets/' . $testLogoPath, Storage::disk('public')->url($testLogoPath), 'Storage::disk(public)->url() resolves to /tenancy/assets for FileUpload preview');

    // Updating the same filename changes the cache-busted URL
    touch(Storage::disk('public')->path($testLogoPath), $expectedMtime + 5);
    $updatedLogoUrl = tenant_brand_logo_url();
    assertSameValue(true, is_string($updatedLogoUrl) && $updatedLogoUrl !== $logoUrl && str_ends_with($updatedLogoUrl, '?v=' . ($expectedMtime + 5)), 'tenant_brand_logo_url() updates ?v= when logo file is replaced');

    $tenantPanel = filament()->getPanel('tenant');
    assertSameValue($updatedLogoUrl, $tenantPanel->getBrandLogo(), 'TenantPanel brandLogo returns tenant logo URL');
    assertSameValue($updatedLogoUrl, $tenantPanel->getFavicon(), 'TenantPanel favicon returns tenant logo URL');

    // Missing file on disk falls back to null (no broken img)
    Storage::disk('public')->delete($testLogoPath);
    assertSameValue(null, tenant_brand_logo_url(), 'Missing logo file gracefully returns null');
} finally {
    if (tenant()) {
        if (Storage::disk('public')->exists($testLogoPath)) {
            Storage::disk('public')->delete($testLogoPath);
        }

        if ($originalColor !== null) {
            Setting::updateOrCreate(['key' => 'color_primary'], ['value' => $originalColor]);
        } else {
            Setting::where('key', 'color_primary')->delete();
        }

        if ($originalLogo !== null) {
            Setting::updateOrCreate(['key' => 'brand_logo'], ['value' => $originalLogo]);
        } else {
            Setting::where('key', 'brand_logo')->delete();
        }

        settingTenant('color_primary', null, true);
        tenancy()->end();
    }
}

assertSameValue(
    rtrim((string) config('app.url'), '/') . '/storage',
    config('filesystems.disks.public.url'),
    'RevertedToCentralContext restores central public disk URL'
);

echo PHP_EOL . 'ALL TENANT BRANDING CHECKS PASSED!' . PHP_EOL;
