<?php

declare(strict_types=1);

use App\Http\Controllers\TenantPwaController;
use App\Models\Tenant;
use Illuminate\Contracts\Console\Kernel;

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

// 1. File Service Worker tersedia & tidak meng-cache HTML/Livewire
$swPath = public_path('sw-tenant.js');
$assert(is_file($swPath), 'public/sw-tenant.js tersedia');
$swContent = (string) file_get_contents($swPath);
$assert(str_contains($swContent, "addEventListener('fetch'") && ! str_contains($swContent, 'caches.open'), 'sw-tenant.js menggunakan network-only aman untuk Livewire');

// 2. Route tenant PWA terdaftar
$assert(\Illuminate\Support\Facades\Route::has('tenant.pwa.manifest'), 'Route tenant.pwa.manifest terdaftar');
$assert(\Illuminate\Support\Facades\Route::has('tenant.pwa.icon'), 'Route tenant.pwa.icon terdaftar');

// 3. Manifest, ikon PNG (192 & 512), serta Blade partials berjalan mulus dalam konteks tenant aktif
$tenant = Tenant::first();
$assert($tenant !== null, 'Minimal 1 tenant tersedia untuk pengujian konteks PWA');

$tenant->run(function () use ($assert): void {
    $controller = app(TenantPwaController::class);

    $manifestResponse = $controller->manifest();
    $assert($manifestResponse->getStatusCode() === 200, 'manifest() mengembalikan HTTP 200');
    $assert(str_contains((string) $manifestResponse->headers->get('Content-Type'), 'application/manifest+json'), 'manifest() menggunakan Content-Type application/manifest+json');

    $data = $manifestResponse->getData(true);
    $assert(($data['start_url'] ?? null) === '/admin' && ($data['scope'] ?? null) === '/admin', 'start_url & scope manifest mengarah tepat ke /admin');
    $assert(($data['display'] ?? null) === 'standalone', 'display manifest bernilai standalone');
    $assert(count($data['icons'] ?? []) === 2, 'manifest menyediakan 2 ukuran ikon (192 & 512)');

    foreach ([192, 512] as $size) {
        $iconResponse = $controller->icon($size);
        $assert($iconResponse->getStatusCode() === 200, "icon({$size}) mengembalikan HTTP 200");
        $assert($iconResponse->headers->get('Content-Type') === 'image/png', "icon({$size}) mengembalikan image/png");

        $info = @getimagesizefromstring((string) $iconResponse->getContent());
        $assert(is_array($info) && $info[0] === $size && $info[1] === $size && $info['mime'] === 'image/png', "icon({$size}) valid PNG berukuran tepat {$size}x{$size}");
    }

    $headHtml = view('filament.tenant.partials.pwa-head')->render();
    $assert(str_contains($headHtml, 'rel="manifest"') && str_contains($headHtml, '/sw-tenant.js'), 'pwa-head.blade.php merender link manifest & registrasi sw-tenant.js');

    $buttonHtml = view('filament.tenant.partials.pwa-install-button')->render();
    $assert(str_contains($buttonHtml, 'tenant-pwa-updated') && str_contains($buttonHtml, 'pwa-ios-modal-title'), 'pwa-install-button.blade.php merender tombol install & modal panduan iOS');
});

echo "\nAll tenant PWA checks passed.\n";
