<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Filament\Admin\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Portal\Resources\Businesses\Pages\CreateBusiness;
use App\Models\Tenant;
use App\Services\TenantManagerService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

// 1. Verify instant loading notification Blade renders Filament toast markup + wire:loading target
$html = view('filament.components.tenant-creating-notification', [
    'title' => 'Sedang memproses pembuatan tenant...',
    'body' => 'Mohon tunggu...',
])->render();

assert(str_contains($html, 'wire:loading.block'), 'Missing wire:loading.block directive.');
assert(str_contains($html, 'wire:target="create,createAnother"'), 'Missing wire:target="create,createAnother".');
assert(str_contains($html, 'fi-no-notification fi-status-info'), 'Missing Filament notification classes.');
assert(str_contains($html, 'visibility: visible'), 'Missing visibility: visible override.');
assert(str_contains($html, 'fi-loading-indicator'), 'Missing loading spinner.');
assert(str_contains($html, 'Sedang memproses pembuatan tenant...'), 'Missing custom title.');
echo "[PASS] Blade loading notification renders cleanly.\n";

// 2. Verify CreateTenant & CreateBusiness include instant loading view and return success notification on finish
$dummyTenant = new Tenant([
    'id' => 'demo-tenant',
    'business_name' => 'Demo Toko',
]);

foreach ([
    ['admin', CreateTenant::class, 'Tenant berhasil dibuat'],
    ['portal', CreateBusiness::class, 'Toko berhasil dibuat'],
] as [$panelId, $pageClass, $expectedTitle]) {
    Filament::setCurrentPanel(Filament::getPanel($panelId));
    $page = new $pageClass();
    $page->record = $dummyTenant;

    $schema = Schema::make($page);
    $components = $page->content($schema)->getComponents();
    assert($components[0] instanceof View, "{$pageClass} must render View component.");
    assert($components[0]->getView() === 'filament.components.tenant-creating-notification', "{$pageClass} must use tenant-creating-notification view.");

    $ref = new ReflectionMethod($page, 'getCreatedNotification');
    $ref->setAccessible(true);
    $notification = $ref->invoke($page);
    assert($notification instanceof Notification, "{$pageClass}::getCreatedNotification() must return Notification.");

    $data = $notification->toArray();
    assert(($data['status'] ?? null) === 'success', "{$pageClass} notification status must be success.");
    assert(($data['title'] ?? null) === $expectedTitle, "{$pageClass} notification title mismatch.");
    echo "[PASS] {$pageClass} content + success notification verified.\n";
}

// 3. Verify syncTenantFeaturesIfReady returns bool true on an existing migrated tenant
$existingTenant = Tenant::first();
if ($existingTenant) {
    $isSynced = TenantManagerService::syncTenantFeaturesIfReady($existingTenant);
    assert($isSynced === true, 'syncTenantFeaturesIfReady() must return true when tenant_feature_limits exists.');
    echo "[PASS] TenantManagerService::syncTenantFeaturesIfReady() returns true for ready tenant.\n";
}

echo "ALL CHECKS PASSED!\n";
