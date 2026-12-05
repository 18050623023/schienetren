@php
    $tenantBrandName = tenant() ? (trim((string) settingTenant('brand_name', '')) ?: 'Service Center') : config('app.name');
    $tenantLogoUrl = tenant_brand_logo_url();
    $tenantPrimaryPalette = tenant() ? tenant_primary_palette() : [];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <script>
        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Check Repair Status') }} — {{ $tenantBrandName }}</title>
    @if ($tenantLogoUrl)
        <link rel="icon" href="{{ $tenantLogoUrl }}">
    @endif
    <!-- x-cloak removed for debugging -->
    <link href="{{ asset('css/filament/filament/app.css') }}" rel="stylesheet" />
    @vite('resources/css/app.css')
    @filamentStyles
    @if (!empty($tenantPrimaryPalette))
        <style>
            :root {
                @foreach ($tenantPrimaryPalette as $shade => $value)
                --primary-{{ $shade }}: {{ $value }};
                @endforeach
            }
        </style>
    @endif
</head>
<body class="fi-body antialiased bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-white">
    {{ $slot }}
    @filamentScripts
    @vite('resources/js/app.js')
</body>
</html>
