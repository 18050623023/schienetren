@php
    $pwaBrandName = trim((string) settingTenant('brand_name', '')) ?: (tenancy()->tenant?->business_name ?? 'Schienetren');
    $pwaThemeColor = tenant_primary_color() ?? '#f59e0b';
@endphp

{{-- PWA Manifest & Meta Tags khusus Panel Staff (/admin) --}}
<link rel="manifest" href="{{ route('tenant.pwa.manifest') }}">
<meta name="theme-color" content="{{ $pwaThemeColor }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ $pwaBrandName }}">
<link rel="apple-touch-icon" href="{{ route('tenant.pwa.icon', ['size' => 192]) }}">

<script>
    // Inisialisasi sekali per window agar state prompt PWA tetap bertahan saat navigasi Filament SPA
    if (!window.__tenantPwaInit) {
        window.__tenantPwaInit = true;
        window.__tenantPwaPrompt = null;

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            window.__tenantPwaPrompt = event;
            window.dispatchEvent(new CustomEvent('tenant-pwa-updated'));
        });

        window.addEventListener('appinstalled', function () {
            window.__tenantPwaPrompt = null;
            window.dispatchEvent(new CustomEvent('tenant-pwa-updated'));
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw-tenant.js', { scope: '/admin' }).catch(function () {
                    // Abaikan jika browser/mode incognito membatasi Service Worker
                });
            });
        }
    }
</script>
