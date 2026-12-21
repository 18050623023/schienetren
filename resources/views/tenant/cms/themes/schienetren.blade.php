@php
    $customData = $custom ?? app(\App\Services\Cms\LandingSettingsService::class)->getCustomLandingData($store, $branches);
    $assets = $customData['assets'] ?? [];
    $heroData = $customData['hero'] ?? [];
    $marqueeItems = $customData['marquee_items'] ?? [];
    $services = $customData['services'] ?? [];
    $advantages = $customData['advantages'] ?? [];
    $officialChannels = $customData['official_channels'] ?? [];
    $steps = $customData['steps'] ?? [];
    $testimonials = $customData['testimonials'] ?? [];
    $faqs = $customData['faqs'] ?? [];
    $closingCta = $customData['closing_cta'] ?? [];
    $branchItems = $branches['items'] ?? [];
    $branchCount = (int) ($branches['count'] ?? count($branchItems));
    $hasMapCoordinates = (bool) ($branches['has_coordinates'] ?? false);

    $logoDarkUrl = $assets['logo_dark_url'] ?? $store['brand_logo_url'] ?? null;
    $logoLightUrl = $assets['logo_light_url'] ?? $logoDarkUrl;
    $themeAssetUrl = static function (string $filename): ?string {
        $relative = 'images/themes/schienetren/'.$filename;

        return is_file(public_path($relative)) ? asset($relative) : null;
    };
    $curatedHeroLayers = [
        'laptop' => $themeAssetUrl('hero-laptop.webp'),
        'mobo' => $themeAssetUrl('ornament-mobo.webp'),
        'ram' => $themeAssetUrl('ornament-ram.webp'),
        'screwdriver' => $themeAssetUrl('ornament-screwdriver.webp'),
        'hdd' => $themeAssetUrl('ornament-hdd.webp'),
    ];
    $brandName = $store['brand_name'] ?? 'Schienetren';
    $brandInitials = strtoupper(\Illuminate\Support\Str::substr($brandName, 0, 2));
    $waUrl = $store['whatsapp_url'] ?? null;
    $trackingUrl = $heroData['tracking_url'] ?? route('client.repair.status');

    // Whitelist ikon SVG seragam (stroke-width 1.8) agar konsisten & bebas XSS upload SVG
    $presetIconPaths = [
        'screen' => '<rect x="3" y="4" width="18" height="12" rx="2" /><path d="M8 20h8M12 16v4" />',
        'fan' => '<path d="M12 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" /><path d="M12 10V4.5a2.5 2.5 0 0 1 4.5-1.5c1 1.3-.3 3.5-2.5 5M14 12h5.5a2.5 2.5 0 0 1 1.5 4.5c-1.3 1-3.5-.3-5-2.5M12 14v5.5a2.5 2.5 0 0 1-4.5 1.5c-1-1.3.3-3.5 2.5-5M10 12H4.5A2.5 2.5 0 0 1 3 7.5c1.3-1 3.5.3 5 2.5" />',
        'cpu' => '<rect x="6" y="6" width="12" height="12" rx="2" /><rect x="9.5" y="9.5" width="5" height="5" rx="0.5" /><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4" />',
        'chip' => '<rect x="4" y="4" width="16" height="16" rx="2" /><path d="M9 9h6v6H9zM9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3" />',
        'battery' => '<rect x="2" y="7" width="18" height="10" rx="2" /><path d="M22 10v4M11 10l-2 3h4l-2 3" />',
        'keyboard' => '<rect x="2" y="6" width="20" height="12" rx="2" /><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10" />',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z" />',
        'search' => '<circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />',
        'bolt' => '<path d="M13 2 3 14h8l-1 8 10-12h-8l1-8Z" />',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" /><path d="m9 12 2 2 4-4" />',
    ];

    $portfolioItems = $portfolios['items'] ?? [];
    $portfolioCategories = $portfolios['categories'] ?? [];
    $portfolioIndexUrl = $portfolios['index_url'] ?? (Route::has('tenant.portfolio.index') ? route('tenant.portfolio.index') : url('/portfolio'));

    $navLinks = array_values(array_filter([
        ! empty($services) ? ['href' => '#layanan', 'label' => 'Layanan'] : null,
        ! empty($portfolioItems) ? ['href' => '#portofolio', 'label' => 'Portofolio'] : null,
        ! empty($branchItems) ? ['href' => '#cabang', 'label' => 'Cabang'] : null,
        ['href' => '#cara-servis', 'label' => 'Cara Servis'],
        ! empty($testimonials) ? ['href' => '#testimoni', 'label' => 'Testimoni'] : null,
        ! empty($faqs) ? ['href' => '#faq', 'label' => 'FAQ'] : null,
    ]));

    $mapBranchesPayload = collect($branchItems)
        ->filter(fn (array $b): bool => $b['latitude'] !== null && $b['longitude'] !== null)
        ->map(fn (array $b): array => [
            'id' => $b['id'],
            'name' => $b['name'],
            'address' => $b['address'],
            'lat' => $b['latitude'],
            'lng' => $b['longitude'],
            'whatsapp_url' => $b['whatsapp_url'],
            'maps_url' => $b['maps_url'],
        ])
        ->values()
        ->all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <script>
        /* Anti-FOUC: terapkan preferensi tema tersimpan sebelum CSS/body dirender */
        (function () {
            try {
                var saved = localStorage.getItem('schienetren-theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                    var meta = document.querySelector('meta[name="color-scheme"]');
                    if (meta) meta.setAttribute('content', saved);
                } else {
                    document.documentElement.setAttribute('data-theme', 'system');
                }
            } catch (e) {}
        })();
    </script>

    <title>{{ $brandName }} — {{ $store['tagline'] ?: 'Service Laptop & Komputer Profesional' }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($heroData['subheadline'] ?: $store['description'], 160) }}">
    @if (! empty($logoDarkUrl))
        <link rel="icon" href="{{ $logoDarkUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|unbounded:700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/themes/schienetren.css'])
</head>
<body class="lp-body antialiased selection:bg-[#B0FF14] selection:text-[#090C07]">

    {{-- Skip link untuk navigasi keyboard & screen reader --}}
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-full focus:bg-[#B0FF14] focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-[#090C07]">
        Lewati ke konten utama
    </a>

    {{-- =====================================================================
         SECTION 1: FLOATING PILL NAVBAR
         ===================================================================== --}}
    <header class="fixed top-4 inset-x-0 z-50 px-3 sm:px-6 pointer-events-none">
        <div class="mx-auto max-w-6xl pointer-events-auto">
            <nav class="lp-nav-pill rounded-full px-3.5 sm:px-5 h-16 flex items-center justify-between gap-3" aria-label="Navigasi Utama">
                {{-- Brand Logo (adaptif Light vs Dark Mode) --}}
                <a href="{{ route('tenant.home') }}" class="flex items-center gap-2.5 min-h-11 shrink-0 rounded-full pr-2">
                    @if ($logoLightUrl || $logoDarkUrl)
                        <span class="lp-logo-for-light items-center gap-2.5">
                            <img src="{{ $logoLightUrl }}" alt="{{ $brandName }}" class="h-8 sm:h-9 w-auto max-w-[160px] object-contain" decoding="async">
                        </span>
                        <span class="lp-logo-for-dark items-center gap-2.5">
                            <img src="{{ $logoDarkUrl }}" alt="{{ $brandName }}" class="h-8 sm:h-9 w-auto max-w-[160px] object-contain" decoding="async">
                        </span>
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#B0FF14] text-[#090C07] font-extrabold text-sm border-2 border-[#0A0A0A]">
                            {{ $brandInitials }}
                        </span>
                        <span class="flex flex-col leading-tight">
                            <span class="font-extrabold text-base tracking-tight">{{ $brandName }}</span>
                            <span class="hidden sm:inline text-[11px] font-medium" style="color: var(--lp-muted);">Service Laptop &amp; PC</span>
                        </span>
                    @endif
                </a>

                {{-- Desktop Navigation Links --}}
                <div class="hidden lg:flex items-center gap-1">
                    @foreach ($navLinks as $link)
                        <a href="{{ $link['href'] }}" class="rounded-full px-3.5 py-2 text-sm font-semibold transition-colors hover:bg-[var(--lp-surface-muted)]">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>

                {{-- Right Controls: Toggle Tema 3-State + CTA Desktop + Menu Mobile --}}
                <div class="flex items-center gap-2">
                    {{-- Toggle Tema 3-State: 1 tombol pill >=44px + popover 3 opsi (Auto/Light/Dark) --}}
                    <div class="relative" id="theme-switcher-root">
                        <button
                            type="button"
                            id="theme-toggle-btn"
                            class="lp-btn-outline inline-flex h-11 min-w-11 items-center justify-center gap-1.5 rounded-full px-3 text-xs font-bold cursor-pointer"
                            aria-haspopup="menu"
                            aria-expanded="false"
                            aria-controls="theme-popover-menu"
                            aria-label="Ubah tema tampilan (Auto, Terang, atau Gelap)"
                        >
                            {{-- Ikon Desktop (Auto) --}}
                            <svg data-theme-icon="system" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" />
                            </svg>
                            {{-- Ikon Matahari (Light) --}}
                            <svg data-theme-icon="light" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                            </svg>
                            {{-- Ikon Bulan (Dark) --}}
                            <svg data-theme-icon="dark" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                            </svg>
                            <span id="theme-toggle-badge" class="hidden sm:inline text-[11px] font-bold">Auto</span>
                        </button>

                        <div
                            id="theme-popover-menu"
                            role="menu"
                            aria-label="Pilih tema tampilan"
                            class="lp-theme-menu hidden absolute right-0 mt-2.5 w-48 rounded-2xl p-1.5 z-50"
                        >
                            <button
                                type="button"
                                role="menuitemradio"
                                aria-checked="true"
                                data-set-theme="system"
                                class="lp-theme-option w-full flex items-center justify-between gap-2 rounded-xl px-3 text-left text-sm font-medium cursor-pointer"
                            >
                                <span class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" />
                                    </svg>
                                    <span>Auto (Sistem)</span>
                                </span>
                                <span id="theme-system-hint" class="text-[11px] opacity-75"></span>
                            </button>
                            <button
                                type="button"
                                role="menuitemradio"
                                aria-checked="false"
                                data-set-theme="light"
                                class="lp-theme-option w-full flex items-center gap-2.5 rounded-xl px-3 text-left text-sm font-medium cursor-pointer"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                                </svg>
                                <span>Mode Terang</span>
                            </button>
                            <button
                                type="button"
                                role="menuitemradio"
                                aria-checked="false"
                                data-set-theme="dark"
                                class="lp-theme-option w-full flex items-center gap-2.5 rounded-xl px-3 text-left text-sm font-medium cursor-pointer"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                                </svg>
                                <span>Mode Gelap</span>
                            </button>
                        </div>
                    </div>

                    {{-- CTA Desktop --}}
                    @if ($waUrl)
                        <a
                            href="{{ $waUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="lp-btn-accent hidden md:inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-extrabold"
                        >
                            {{ $heroData['cta_label'] ?: 'Konsultasi GRATIS' }}
                        </a>
                    @endif

                    {{-- Mobile Menu Toggle (>=44x44px) --}}
                    <button
                        type="button"
                        id="mobile-menu-btn"
                        class="lp-btn-outline lg:hidden inline-flex h-11 w-11 items-center justify-center rounded-full cursor-pointer"
                        aria-expanded="false"
                        aria-controls="mobile-nav-drawer"
                        aria-label="Buka menu navigasi"
                    >
                        <svg data-menu-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                        <svg data-menu-close class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
            </nav>

            {{-- Mobile Drawer --}}
            <div id="mobile-nav-drawer" class="lp-theme-menu hidden lg:hidden mt-2.5 rounded-3xl p-4 space-y-1.5">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}" data-mobile-nav-link class="flex min-h-11 items-center rounded-xl px-4 text-sm font-bold hover:bg-[var(--lp-surface-muted)]">
                        {{ $link['label'] }}
                    </a>
                @endforeach
                <div class="pt-2 flex flex-col gap-2 border-t" style="border-color: var(--lp-border-soft);">
                    @if ($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="lp-btn-accent flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-extrabold">
                            {{ $heroData['cta_label'] ?: 'Konsultasi GRATIS' }}
                        </a>
                    @endif
                    <a href="{{ $trackingUrl }}" class="lp-btn-outline flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-bold">
                        Cek Status Reparasi
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content">

        {{-- =====================================================================
             SECTION 2: HERO (ALWAYS DARK DI KEDUA MODE + H1 SLASH + 3D WEBP PARALLAX)
             ===================================================================== --}}
        <section id="hero-section" class="lp-dark-surface lp-hero-bg relative overflow-hidden bg-[#060907] pt-28 pb-16 sm:pt-32 lg:pt-36 lg:pb-24">
            {{-- Ambient Radial Glow + Grid Garis Tipis + Aksen Slash Diagonal Lime --}}
            <div class="pointer-events-none absolute inset-0 lp-hero-grid opacity-80" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -top-24 right-1/4 h-[460px] w-[460px] rounded-full bg-[#B0FF14]/15 blur-[130px]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -top-12 -left-12 h-44 w-44 lp-slash-corner opacity-90" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-12 -right-12 h-44 w-44 lp-slash-corner rotate-180 opacity-90" aria-hidden="true"></div>

            <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                    {{-- Hero Kiri: H1 Tegas + 2 Ornamen SVG Goresan Slash Diagonal + CTA + Cek Status + Statistik --}}
                    <div class="lg:col-span-6 space-y-6 relative z-10">
                        @if (! empty($heroData['eyebrow']))
                            <div class="inline-flex items-center gap-2 rounded-full border border-[#B0FF14]/35 bg-[#B0FF14]/10 px-3.5 py-1.5 text-xs font-bold tracking-wider uppercase text-[#B0FF14]">
                                <span class="h-2 w-2 rounded-full bg-[#B0FF14]" aria-hidden="true"></span>
                                <span>{{ $heroData['eyebrow'] }}</span>
                            </div>
                        @endif

                        {{-- H1 HTML Asli (SEO-friendly & dinamis dari Tenant Setting Landing Page) --}}
                        @php
                            $headlineLine1 = $heroData['headline'] ?: 'Solusi Cepat';
                            $headlineLine2 = $heroData['headline_accent'] ?: '';
                        @endphp
                        <h1 class="sch-heading-slash relative inline-block text-3xl sm:text-5xl xl:text-[3.3rem] pl-1">
                            <span class="relative inline-block">
                                {{-- Bilah slash cahaya meruncing di pojok kiri atas baris pertama --}}
                                <svg class="sch-slash-blade pointer-events-none absolute -top-2.5 -left-4 sm:-left-5 w-24 sm:w-32 h-9 sm:h-11" viewBox="0 0 150 44" fill="none" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="schBladeTop" x1="0" y1="4" x2="146" y2="40" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#B0FF14" stop-opacity="0.15" />
                                            <stop offset="28%" stop-color="#FFFFFF" />
                                            <stop offset="68%" stop-color="#E8FFB8" />
                                            <stop offset="100%" stop-color="#B0FF14" stop-opacity="0" />
                                        </linearGradient>
                                    </defs>
                                    <polygon points="0,3 62,15 148,41 56,22" fill="url(#schBladeTop)" />
                                </svg>
                                <span class="sch-heading-chrome">{{ $headlineLine1 }}</span>
                            </span>
                            @if ($headlineLine2 !== '')
                                <br>
                                <span class="relative inline-block mt-1">
                                    <span class="sch-heading-chrome-accent">{{ $headlineLine2 }}</span>
                                    {{-- Bilah slash cahaya meruncing di pojok kanan bawah baris terakhir --}}
                                    <svg class="sch-slash-blade pointer-events-none absolute -bottom-2.5 -right-3 sm:-right-6 w-28 sm:w-36 h-9 sm:h-11" viewBox="0 0 160 44" fill="none" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="schBladeBottom" x1="0" y1="6" x2="158" y2="40" gradientUnits="userSpaceOnUse">
                                                <stop offset="0%" stop-color="#B0FF14" stop-opacity="0" />
                                                <stop offset="34%" stop-color="#FFFFFF" />
                                                <stop offset="76%" stop-color="#D9FF80" />
                                                <stop offset="100%" stop-color="#B0FF14" stop-opacity="0.1" />
                                            </linearGradient>
                                        </defs>
                                        <polygon points="2,6 76,17 158,39 68,24" fill="url(#schBladeBottom)" />
                                    </svg>
                                </span>
                            @endif
                        </h1>

                        @if (! empty($heroData['subheadline']))
                            <p class="max-w-xl text-base sm:text-lg leading-relaxed text-zinc-300 pt-1">
                                {{ $heroData['subheadline'] }}
                            </p>
                        @endif

                        {{-- Primary CTA + Field Cek Status Reparasi --}}
                        <div class="flex flex-col sm:flex-row sm:items-stretch gap-3 pt-1">
                            @if ($waUrl)
                                <a
                                    href="{{ $waUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="lp-btn-accent inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-sm sm:text-base font-extrabold"
                                >
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z" />
                                    </svg>
                                    <span>{{ $heroData['cta_label'] ?: 'Konsultasi GRATIS' }}</span>
                                </a>
                            @endif

                            {{-- Form Cek Status Reparasi (No. Nota) --}}
                            <form
                                action="{{ $trackingUrl }}"
                                method="GET"
                                role="search"
                                aria-label="Cek Status Reparasi"
                                class="flex flex-1 items-center rounded-xl border border-zinc-700 bg-zinc-900/90 p-1 focus-within:border-[#B0FF14] transition-colors"
                            >
                                <label for="hero-repair-code" class="sr-only">Masukkan Nomor Nota atau Resi Reparasi</label>
                                <input
                                    id="hero-repair-code"
                                    name="code"
                                    type="text"
                                    inputmode="text"
                                    autocomplete="off"
                                    placeholder="Masukkan No. Nota / Resi..."
                                    class="min-h-11 w-full bg-transparent px-3 text-base text-white placeholder:text-zinc-400 focus:outline-none"
                                >
                                <button
                                    type="submit"
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[#B0FF14]/70 bg-white px-4 text-sm font-extrabold text-[#090C07] hover:bg-[#B0FF14] transition-colors cursor-pointer"
                                >
                                    <span>Cek Status</span>
                                </button>
                            </form>
                        </div>

                        {{-- Statistik Kepercayaan (tabular-nums + ikon SVG bintang) --}}
                        @if (! empty($heroData['stats']))
                            <dl class="flex flex-wrap items-center gap-x-8 gap-y-4 pt-4 border-t border-white/10">
                                @foreach ($heroData['stats'] as $stat)
                                    <div class="flex flex-col">
                                        <dt class="order-2 text-xs font-medium text-zinc-400 mt-0.5">{{ $stat['label'] }}</dt>
                                        <dd class="order-1 inline-flex items-center gap-1 text-2xl sm:text-3xl font-extrabold tracking-tight text-white tabular-nums">
                                            <span>{{ $stat['value'] }}</span>
                                            @if (! empty($stat['has_star']))
                                                <svg class="h-5 w-5 text-[#B0FF14] fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M12 2l2.92 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.08-1.01L12 2z" />
                                                </svg>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>

                    {{-- Hero Kanan: Stage Laptop 3D + 4 Ornamen Hardware Parallax + Floating HTML Badges --}}
                    <div class="lg:col-span-6 relative">
                        <div id="hero-parallax-stage" class="relative mx-auto max-w-lg lg:max-w-none select-none">
                            <div class="relative min-h-[300px] sm:min-h-[430px] flex items-center justify-center">
                                {{-- Ambient glow lokal di belakang laptop --}}
                                <div class="pointer-events-none absolute inset-10 rounded-full bg-[#B0FF14]/15 blur-3xl" aria-hidden="true"></div>

                                {{-- Shard segitiga dekoratif neon lime (desktop) --}}
                                <div data-parallax="34" class="pointer-events-none hidden sm:block absolute top-4 left-12 z-10 will-change-transform" aria-hidden="true">
                                    <div class="lp-shard h-5 w-4 -rotate-12"></div>
                                </div>
                                <div data-parallax="-24" class="pointer-events-none hidden sm:block absolute top-14 right-6 z-10 will-change-transform" aria-hidden="true">
                                    <div class="lp-shard h-8 w-6 rotate-[32deg]"></div>
                                </div>

                                {{-- Layer 0: Motherboard (kiri atas, z-10, gerak paling lambat) --}}
                                @if ($curatedHeroLayers['mobo'])
                                    <div data-parallax="14" class="pointer-events-none absolute top-35 left-0 sm:left-2 w-24 sm:w-36 z-10 will-change-transform" aria-hidden="true">
                                        <img
                                            src="{{ $curatedHeroLayers['mobo'] }}"
                                            alt=""
                                            loading="eager"
                                            decoding="async"
                                            width="360"
                                            height="263"
                                            class="sch-float-slow w-full h-auto drop-shadow-[0_18px_24px_rgba(0,0,0,0.65)]"
                                        >
                                    </div>
                                @endif

                                {{-- Layer 1: Laptop Utama (tengah, z-20, fetchpriority=high untuk LCP) --}}
                                @if ($curatedHeroLayers['laptop'])
                                    <div data-parallax="22" class="relative z-20 w-[84%] sm:w-[82%] max-w-[460px] will-change-transform">
                                        <img
                                            src="{{ $curatedHeroLayers['laptop'] }}"
                                            alt="Service Laptop &amp; Komputer {{ $brandName }}"
                                            fetchpriority="high"
                                            decoding="async"
                                            width="920"
                                            height="760"
                                            class="w-full h-auto object-contain -scale-x-100 drop-shadow-[0_28px_45px_rgba(176,255,20,0.16)]"
                                        >
                                    </div>
                                @endif

                                {{-- Layer 2: RAM SODIMM (kiri bawah, z-30, diputar 45deg searah jarum jam) --}}
                                @if ($curatedHeroLayers['ram'])
                                    <div data-parallax="-32" class="pointer-events-none absolute bottom-10 sm:bottom-10 left-0 sm:left-2 w-24 sm:w-36 z-30 will-change-transform" aria-hidden="true">
                                        <img
                                            src="{{ $curatedHeroLayers['ram'] }}"
                                            alt=""
                                            loading="lazy"
                                            decoding="async"
                                            width="360"
                                            height="266"
                                            class="sch-float-med rotate-46 w-full h-auto drop-shadow-[0_20px_25px_rgba(0,0,0,0.75)]"
                                        >
                                    </div>
                                @endif

                                {{-- Layer 3: Obeng Presisi (bawah tengah, z-30, diputar 45deg searah jarum jam) --}}
                                @if ($curatedHeroLayers['screwdriver'])
                                    <div data-parallax="40" class="pointer-events-none hidden sm:block absolute -bottom-20 left-[40%] w-28 sm:w-32 z-30 will-change-transform" aria-hidden="true">
                                        <img
                                            src="{{ $curatedHeroLayers['screwdriver'] }}"
                                            alt=""
                                            loading="lazy"
                                            decoding="async"
                                            width="320"
                                            height="309"
                                            class="sch-float-fast rotate-65 w-full h-auto drop-shadow-[0_20px_22px_rgba(0,0,0,0.75)]"
                                        >
                                    </div>
                                @endif

                                {{-- Layer 4: Hardisk / SSD 2.5" (kanan bawah, z-20, arah berlawanan) --}}
                                @if ($curatedHeroLayers['hdd'])
                                    <div data-parallax="-26" class="pointer-events-none absolute bottom-3 sm:bottom-6 right-0 sm:right-2 w-24 sm:w-32 z-20 will-change-transform" aria-hidden="true">
                                        <img
                                            src="{{ $curatedHeroLayers['hdd'] }}"
                                            alt=""
                                            loading="lazy"
                                            decoding="async"
                                            width="340"
                                            height="294"
                                            class="sch-float-slow w-full h-auto drop-shadow-[0_20px_24px_rgba(0,0,0,0.7)]"
                                        >
                                    </div>
                                @endif
                            </div>

                            {{-- Floating HTML Badges (sm+: melayang dengan parallax, mobile: grid 2 kolom rapi di bawah stage) --}}
                            @if (! empty($heroData['badge_primary']) || ! empty($heroData['badge_secondary']))
                                <div class="mt-4 grid grid-cols-2 gap-3 sm:mt-0 sm:block">
                                    @if (! empty($heroData['badge_primary']))
                                        <div data-parallax="-18" class="sm:absolute sm:top-[46%] sm:-left-2 z-40 inline-flex items-center gap-2.5 rounded-xl border border-[#B0FF14]/40 bg-black/75 backdrop-blur-md px-3.5 py-2.5 shadow-xl will-change-transform">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#B0FF14]/15 text-[#B0FF14]">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />
                                                </svg>
                                            </span>
                                            <div class="leading-tight">
                                                <p class="text-xs sm:text-sm font-extrabold text-white">{{ $heroData['badge_primary'] }}</p>
                                                <p class="text-[11px] font-semibold text-[#B0FF14]">Servis Kilat</p>
                                            </div>
                                        </div>
                                    @endif

                                    @if (! empty($heroData['badge_secondary']))
                                        <div data-parallax="18" class="sm:absolute sm:top-4 sm:right-2 z-40 inline-flex items-center gap-2.5 rounded-xl border border-[#B0FF14]/40 bg-black/75 backdrop-blur-md px-3.5 py-2.5 shadow-xl will-change-transform">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#B0FF14]/15 text-[#B0FF14]">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" /><path d="m9 12 2 2 4-4" />
                                                </svg>
                                            </span>
                                            <div class="leading-tight">
                                                <p class="text-xs sm:text-sm font-extrabold text-[#B0FF14]">{{ $heroData['badge_secondary'] }}</p>
                                                <p class="text-[11px] font-medium text-zinc-300">Segel Resmi</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             SECTION 3: MARQUEE KELUHAN (WCAG 2.2.2 PAUSE + REDUCED MOTION)
             ===================================================================== --}}
        @if (! empty($marqueeItems))
            <div id="issue-marquee" class="lp-marquee relative overflow-hidden py-3" aria-label="Daftar keluhan perangkat yang ditangani">
                <div class="lp-marquee-track items-center gap-6 pr-20">
                    <div class="flex items-center gap-6 shrink-0">
                        @foreach ($marqueeItems as $item)
                            <span class="text-sm sm:text-base font-extrabold tracking-wider uppercase whitespace-nowrap">{{ $item }}</span>
                            <span class="h-2 w-2 rounded-full bg-[#090C07] shrink-0" aria-hidden="true"></span>
                        @endforeach
                    </div>
                    {{-- Duplikat visual disembunyikan dari screen reader agar tidak dibaca berulang --}}
                    <div class="flex items-center gap-6 shrink-0" aria-hidden="true">
                        @foreach ($marqueeItems as $item)
                            <span class="text-sm sm:text-base font-extrabold tracking-wider uppercase whitespace-nowrap">{{ $item }}</span>
                            <span class="h-2 w-2 rounded-full bg-[#090C07] shrink-0"></span>
                        @endforeach
                    </div>
                </div>
                <div class="pointer-events-none absolute right-0 inset-y-0 flex items-center pl-10 pr-2.5 bg-gradient-to-l from-[#B0FF14] via-[#B0FF14] to-transparent">
                    <button
                        type="button"
                        id="marquee-toggle-btn"
                        class="pointer-events-auto inline-flex h-9 items-center gap-1 rounded-full border-2 border-[#090C07] bg-[#B0FF14] px-3 text-xs font-extrabold text-[#090C07] shadow-sm hover:bg-white transition-colors cursor-pointer"
                        aria-label="Jeda teks berjalan"
                    >
                        <span id="marquee-toggle-text">Jeda</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- =====================================================================
             SECTION 4: LAYANAN UTAMA (TANPA HARGA RAM/SSD)
             ===================================================================== --}}
        @if (! empty($services))
            <section id="layanan" class="scroll-mt-24 py-16 sm:py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12 space-y-3">
                        <span class="lp-section-pill">Layanan Utama</span>
                        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Setiap Keluhan Ada Solusinya</h2>
                        <p class="text-sm sm:text-base" style="color: var(--lp-muted);">
                            Layanan perbaikan laptop &amp; PC lengkap langsung dikerjakan oleh teknisi berpengalaman di cabang.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($services as $service)
                            @php $iconSvg = $presetIconPaths[$service['icon']] ?? $presetIconPaths['wrench']; @endphp
                            <article class="lp-card lp-card-interactive p-6 flex flex-col gap-4">
                                <div class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-[#B0FF14] text-[#090C07] border-2 border-[#0A0A0A]">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        {!! $iconSvg !!}
                                    </svg>
                                </div>
                                <div class="space-y-1.5">
                                    <h3 class="text-lg font-extrabold tracking-tight">{{ $service['title'] }}</h3>
                                    <p class="text-sm leading-relaxed" style="color: var(--lp-muted);">{{ $service['description'] }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Bar "Dan Masih Banyak Layanan Lainnya" --}}
                    <div class="lp-dark-surface mt-6 rounded-2xl border-2 border-[#0A0A0A] dark:border-[#B0FF14]/25 px-6 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-lg">
                        <div class="space-y-1">
                            <h3 class="text-base sm:text-lg font-extrabold text-white">Dan Masih Banyak Layanan Lainnya</h3>
                            <p class="text-sm text-zinc-300">Ganti Keyboard, Baterai, Engsel, Instal OS, Data Recovery, hingga konsultasi upgrade hardware.</p>
                        </div>
                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="lp-btn-accent inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl px-5 text-sm font-extrabold">
                                <span>Tanyakan Keluhanmu</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 5l7 7-7 7" />
                                </svg>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             SECTION 5: KENAPA PILIH SCHIENETREN
             ===================================================================== --}}
        @if (! empty($advantages))
            <section id="keunggulan" class="scroll-mt-24 py-14 sm:py-18" style="background-color: var(--lp-bg-subtle);">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center max-w-2xl mx-auto mb-10 space-y-3">
                        <span class="lp-section-pill">Keunggulan Kami</span>
                        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Kenapa Pilih {{ $brandName }}?</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach ($advantages as $adv)
                            @php $iconSvg = $presetIconPaths[$adv['icon']] ?? $presetIconPaths['shield']; @endphp
                            <article class="lp-card p-6 flex items-start gap-4">
                                <div class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#B0FF14] text-[#090C07] border-2 border-[#0A0A0A]">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        {!! $iconSvg !!}
                                    </svg>
                                </div>
                                <div class="space-y-1">
                                    <h3 class="text-base sm:text-lg font-extrabold tracking-tight">{{ $adv['title'] }}</h3>
                                    <p class="text-sm leading-relaxed" style="color: var(--lp-muted);">{{ $adv['description'] }}</p>
                                </div>
                            </article>
                        @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             SECTION 6: OFFICIAL CHANNEL (ID CARD FISIK MENGGANTUNG DI LANYARD)
             ===================================================================== --}}
        @if (! empty($officialChannels))
            <section id="channel" class="scroll-mt-24 py-16 sm:py-20 overflow-x-clip">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 text-center">
                    <div class="max-w-2xl mx-auto space-y-3">
                        <span class="lp-section-pill">Kanal Resmi</span>
                        <h2 class="text-3xl sm:text-4xl font-black uppercase tracking-tight">Official Channel {{ $brandName }}</h2>
                        <p class="text-sm sm:text-base" style="color: var(--lp-muted);">
                            Hubungi dan kunjungi kanal resmi kami untuk layanan cepat, aman, dan terverifikasi.
                        </p>
                    </div>

                    {{-- Area Rel Gantung + Kartu ID Portrait (adaptif untuk 2, 3, atau 4 kanal) --}}
                    <div class="relative mt-12 pt-1">
                        {{-- Rel horizontal di atas (hidden di mobile agar kartu baris 2 tidak tampak terputus) --}}
                        <div class="lp-lanyard-rail pointer-events-none hidden sm:block absolute top-0 inset-x-4 md:inset-x-12 z-20" aria-hidden="true"></div>

                        <div class="flex flex-wrap items-stretch justify-center gap-7 sm:gap-8">
                            @foreach ($officialChannels as $channel)
                                <div class="group relative flex w-[238px] flex-col items-center">
                                    {{-- 1. Aset Lanyard Strap + Pengait Logam (nempel di rel atas, ujung hook masuk lubang oval) --}}
                                    <div class="relative z-20 -mt-[2px] -mb-6 w-[74px] pointer-events-none select-none" aria-hidden="true">
                                        <img
                                            src="{{ asset('images/themes/schienetren/lanyard-clasp.webp') }}"
                                            alt=""
                                            width="74"
                                            height="98"
                                            loading="lazy"
                                            decoding="async"
                                            class="w-full h-auto drop-shadow-[0_8px_10px_rgba(0,0,0,0.65)]"
                                        >
                                    </div>

                                    {{-- 2. Bodi ID Card Fisik (efek plastik akrilik + bingkai dalam chamfer + poros ayunan di slot atas) --}}
                                    <a
                                        href="{{ $channel['url'] }}"
                                        @if (str_starts_with($channel['url'], 'http')) target="_blank" rel="noopener noreferrer" @endif
                                        class="lp-id-card relative z-10 flex flex-1 w-full min-h-[296px] flex-col items-center justify-between overflow-hidden rounded-2xl px-6 pt-9 pb-6 origin-top group-hover:-rotate-1 group-hover:translate-y-0.5"
                                    >
                                        {{-- Strip Header Hijau Neon Khusus Light Mode --}}
                                        <div class="lp-id-header-light absolute top-0 inset-x-0 h-10 z-10" aria-hidden="true"></div>

                                        {{-- Bingkai Border Dalam ID Card (chamfer 45° + aksen sudut neon lime pada dark mode) --}}
                                        <svg
                                            class="lp-id-inner-frame pointer-events-none absolute inset-0 z-10 h-full w-full"
                                            viewBox="0 0 238 296"
                                            preserveAspectRatio="none"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            {{-- Garis border dalam kartu dengan sudut chamfer kiri-atas & kanan-bawah --}}
                                            <path
                                                class="lp-id-inner-stroke"
                                                d="M 22 32 L 220 32 Q 230 32 230 42 L 230 262 L 204 288 L 18 288 Q 8 288 8 278 L 8 46 Z"
                                                stroke-width="1.25"
                                                vector-effect="non-scaling-stroke"
                                            />
                                            {{-- Aksen sudut chamfer neon lime + garis sejajar khusus Dark Mode --}}
                                            <g class="lp-id-corner-dark">
                                                <path d="M 8 16 Q 8 8 16 8 L 30 8 L 8 30 Z" fill="#B0FF14" />
                                                <path d="M 38 8 L 8 38" stroke="#B0FF14" stroke-opacity="0.72" stroke-width="1.25" vector-effect="non-scaling-stroke" />
                                                <path d="M 230 269 L 211 288" stroke="#B0FF14" stroke-opacity="0.72" stroke-width="1.25" vector-effect="non-scaling-stroke" />
                                                <path d="M 231 274 L 231 281 Q 231 289 223 289 L 216 289 Z" fill="#B0FF14" />
                                            </g>
                                        </svg>

                                        {{-- Lapisan Kilau Plastik / Akrilik Diagonal (di atas konten, bebas klik) --}}
                                        <div class="lp-id-plastic-sheen pointer-events-none absolute inset-0 z-30 rounded-2xl" aria-hidden="true"></div>

                                        {{-- Lubang Punched Slot Oval (tempat ujung pengait logam mencantol) --}}
                                        <div class="lp-id-slot relative z-20 -mt-5 mb-3 h-2.5 w-11 rounded-full" aria-hidden="true"></div>

                                        {{-- Konten Tengah ID Card --}}
                                        <div class="relative z-20 flex flex-1 w-full flex-col items-center justify-center text-center">
                                            {{-- Ikon Platform Berbingkai Rapi (48x48px): custom upload atau preset SVG --}}
                                            @php
                                                $channelIcon = $channel['icon'] ?? $channel['type'] ?? 'website';
                                            @endphp
                                            <div class="lp-id-icon-box mb-3 flex h-12 w-12 items-center justify-center rounded-xl overflow-hidden">
                                                @if (! empty($channel['custom_icon_url']))
                                                    <img
                                                        src="{{ $channel['custom_icon_url'] }}"
                                                        alt=""
                                                        width="28"
                                                        height="28"
                                                        loading="lazy"
                                                        decoding="async"
                                                        class="h-7 w-7 object-contain"
                                                    >
                                                @elseif ($channelIcon === 'instagram')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <rect x="2" y="2" width="20" height="20" rx="5" /><circle cx="12" cy="12" r="4" /><path d="M17.5 6.5h.01" />
                                                    </svg>
                                                @elseif ($channelIcon === 'tiktok')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
                                                    </svg>
                                                @elseif ($channelIcon === 'tokopedia')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" /><path d="M3 6h18" /><path d="M16 10a4 4 0 0 1-8 0" />
                                                    </svg>
                                                @elseif ($channelIcon === 'shopee')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M5 7h14l-1.2 13a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8L5 7Z" /><path d="M9 7V6a3 3 0 0 1 6 0v1" /><path d="M14.2 11.8c-.4-.5-1.2-.8-2.1-.8-1.2 0-2.1.6-2.1 1.5 0 1 1 1.3 2.2 1.6 1.2.3 2.1.7 2.1 1.7 0 1-1 1.7-2.3 1.7-1.1 0-2-.4-2.5-1" />
                                                    </svg>
                                                @elseif ($channelIcon === 'youtube')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <rect x="2" y="5" width="20" height="14" rx="4" /><path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none" />
                                                    </svg>
                                                @elseif ($channelIcon === 'facebook')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                                                    </svg>
                                                @elseif ($channelIcon === 'x')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M4 4l16 16M20 4 4 20" />
                                                    </svg>
                                                @elseif ($channelIcon === 'telegram')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="m22 2-7 20-4-9-9-4Z" /><path d="M22 2 11 13" />
                                                    </svg>
                                                @elseif ($channelIcon === 'linkedin')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6Z" /><rect x="2" y="9" width="4" height="12" /><circle cx="4" cy="4" r="2" />
                                                    </svg>
                                                @elseif ($channelIcon === 'maps')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" />
                                                    </svg>
                                                @elseif ($channelIcon === 'email')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <rect x="2" y="4" width="20" height="16" rx="2" /><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                                    </svg>
                                                @elseif ($channelIcon === 'whatsapp')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z" />
                                                    </svg>
                                                @else
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="10" /><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z" />
                                                    </svg>
                                                @endif
                                            </div>

                                            <h3 class="text-sm font-extrabold tracking-tight">{{ $channel['title'] }}</h3>
                                            <p class="mt-0.5 text-xs font-semibold break-words w-full leading-snug">{{ $channel['value'] }}</p>
                                            @if (! empty($channel['caption']))
                                                <p class="mt-0.5 text-[11px] font-medium" style="color: var(--lp-muted);">{{ $channel['caption'] }}</p>
                                            @endif

                                            {{-- QR Code WhatsApp Ringkas (80x80px) agar tinggi kartu tetap sejajar --}}
                                            @if ($channel['type'] === 'whatsapp' && ! empty($channel['qr_svg']))
                                                <div class="lp-id-qr-box mt-3 rounded-lg p-1.5 shadow-md">
                                                    <div class="h-20 w-20 [&>svg]:h-full [&>svg]:w-full">
                                                        {!! $channel['qr_svg'] !!}
                                                    </div>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Footer CTA Ringkas (menyala #B0FF14 saat hover; disembunyikan pada WhatsApp karena seluruh kartu + QR sudah klikable) --}}
                                        @if ($channel['type'] !== 'whatsapp')
                                            <div class="relative z-20 mt-4 w-full border-t pt-2" style="border-color: var(--lp-border-soft);">
                                                <span class="lp-id-cta inline-flex min-h-10 w-full items-center justify-center gap-1 rounded-lg px-3 py-2 text-xs font-extrabold">
                                                    <span>Kunjungi</span>
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M7 17 17 7M7 7h10v10" />
                                                    </svg>
                                                </span>
                                            </div>
                                        @endif
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             SECTION 6B: SHOWCASE PORTOFOLIO & KARYA PILIHAN
             ===================================================================== --}}
        @if (! empty($portfolioItems))
            <section id="portofolio" class="py-16 sm:py-20 scroll-mt-24" style="background-color: var(--lp-bg-subtle);">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-8">
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
                        <div class="space-y-2.5 max-w-2xl">
                            <span class="lp-section-pill">Portofolio</span>
                            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight">
                                Karya &amp; Studi Kasus Pilihan
                            </h2>
                            <p class="text-sm sm:text-base leading-relaxed" style="color: var(--lp-muted);">
                                Dokumentasi proyek dan hasil pengerjaan nyata yang telah diselesaikan oleh tim {{ $brandName }}.
                            </p>
                        </div>

                        @if (count($portfolioCategories) > 1)
                            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter Kategori Portofolio">
                                <button
                                    type="button"
                                    data-sch-portfolio-filter="all"
                                    class="lp-btn-accent rounded-full px-4 py-2 text-xs font-extrabold cursor-pointer"
                                >
                                    Semua
                                </button>
                                @foreach ($portfolioCategories as $cat)
                                    <button
                                        type="button"
                                        data-sch-portfolio-filter="{{ $cat['slug'] }}"
                                        class="lp-btn-outline rounded-full px-4 py-2 text-xs font-bold cursor-pointer"
                                    >
                                        {{ $cat['name'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($portfolioItems as $work)
                            <article
                                data-sch-portfolio-category="{{ $work['category_slug'] ?? '' }}"
                                class="lp-card lp-card-interactive overflow-hidden flex flex-col justify-between"
                            >
                                <div>
                                    <a href="{{ $work['url'] }}" class="block relative aspect-[16/10] overflow-hidden border-b" style="border-color: var(--lp-border-soft); background-color: var(--lp-surface-muted);">
                                        @if ($work['thumbnail_url'])
                                            <img src="{{ $work['thumbnail_url'] }}" alt="{{ $work['title'] }}" class="h-full w-full object-cover transition-transform duration-300 hover:scale-105" loading="lazy" decoding="async">
                                        @else
                                            <div class="h-full w-full flex items-center justify-center font-extrabold text-lg">
                                                {{ $brandInitials }}
                                            </div>
                                        @endif

                                        @if ($work['category_name'])
                                            <span class="absolute top-3 left-3 rounded-full bg-[#B0FF14] px-3 py-1 text-[11px] font-extrabold text-[#090C07] border border-[#0A0A0A]">
                                                {{ $work['category_name'] }}
                                            </span>
                                        @endif
                                    </a>

                                    <div class="p-5 space-y-2.5">
                                        @if ($work['client_name'])
                                            <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--lp-accent-ink);">
                                                {{ $work['client_name'] }}
                                            </p>
                                        @endif

                                        <h3 class="text-base sm:text-lg font-extrabold leading-snug line-clamp-2">
                                            <a href="{{ $work['url'] }}" class="hover:underline">
                                                {{ $work['title'] }}
                                            </a>
                                        </h3>

                                        @if ($work['summary'] !== '')
                                            <p class="text-sm leading-relaxed line-clamp-2" style="color: var(--lp-muted);">
                                                {{ $work['summary'] }}
                                            </p>
                                        @endif

                                        @if (! empty($work['tags']))
                                            <div class="pt-1 flex flex-wrap gap-1.5">
                                                @foreach (array_slice($work['tags'], 0, 3) as $tag)
                                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold border" style="border-color: var(--lp-border-soft); background-color: var(--lp-surface-muted);">
                                                        {{ $tag }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="px-5 py-3.5 border-t flex items-center justify-between gap-3" style="border-color: var(--lp-border-soft);">
                                    <span class="text-xs font-medium" style="color: var(--lp-muted);">{{ $work['published_date'] }}</span>
                                    <a href="{{ $work['url'] }}" class="inline-flex items-center gap-1.5 text-xs font-extrabold" style="color: var(--lp-accent-ink);">
                                        <span>Lihat Detail</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14M13 6l6 6-6 6" />
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="flex justify-center pt-2">
                        <a href="{{ $portfolioIndexUrl }}" class="lp-btn-outline inline-flex min-h-11 items-center gap-2 rounded-full px-6 text-sm font-extrabold">
                            <span>Lihat Semua Portofolio</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </a>
                    </div>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             SECTION 7: TEMUKAN CABANG (MULTI-CABANG ID CARD HORIZONTAL + PETA LEAFLET)
             ===================================================================== --}}
        @if (! empty($branchItems))
            <section id="cabang" class="scroll-mt-24 py-16 sm:py-20" style="background-color: var(--lp-bg-subtle);">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-end justify-between gap-4 mb-10">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="lp-section-pill">Lokasi Workshop</span>
                                <span class="inline-flex items-center rounded-full bg-[#B0FF14] px-3 py-1 text-xs font-extrabold text-[#090C07] border border-[#0A0A0A] tabular-nums">
                                    {{ $branchCount }} Cabang
                                </span>
                            </div>
                            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Temukan Cabang Terdekat</h2>
                        </div>
                        <p class="max-w-md text-sm" style="color: var(--lp-muted);">
                            Datang langsung ke cabang terdekat untuk pengecekan dan konsultasi gratis bersama teknisi kami.
                        </p>
                    </div>

                    <div class="{{ $hasMapCoordinates ? 'grid grid-cols-1 lg:grid-cols-12 gap-6 items-start' : 'grid grid-cols-1 md:grid-cols-2 gap-5' }}">
                        {{-- Daftar Kartu Cabang Horizontal (Access Pass / Warranty Sticker Style) --}}
                        <div class="{{ $hasMapCoordinates ? 'lg:col-span-6 space-y-4' : 'contents' }}">
                            @foreach ($branchItems as $index => $branch)
                                <article
                                    class="lp-branch-card flex {{ $hasMapCoordinates && $branch['latitude'] !== null ? 'cursor-pointer' : '' }}"
                                    data-branch-card
                                    data-branch-id="{{ $branch['id'] }}"
                                    @if ($branch['latitude'] !== null && $branch['longitude'] !== null)
                                        data-lat="{{ $branch['latitude'] }}"
                                        data-lng="{{ $branch['longitude'] }}"
                                    @endif
                                >
                                    {{-- Strip diagonal lime ala stiker garansi --}}
                                    <div class="lp-branch-stripe w-3 sm:w-3.5 shrink-0" aria-hidden="true"></div>

                                    <div class="flex-1 p-4 sm:p-5 space-y-3.5">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="text-base sm:text-lg font-extrabold tracking-tight">{{ $branch['name'] }}</h3>
                                                    @if (! empty($branch['code']))
                                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider" style="background-color: var(--lp-surface-muted); color: var(--lp-accent-ink);">
                                                            {{ $branch['code'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if (! empty($branch['address']))
                                                    <p class="text-xs sm:text-sm leading-relaxed flex items-start gap-1.5" style="color: var(--lp-muted);">
                                                        <svg class="h-4 w-4 shrink-0 mt-0.5" style="color: var(--lp-accent-ink);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" />
                                                        </svg>
                                                        <span>{{ $branch['address'] }}</span>
                                                    </p>
                                                @endif
                                                @if (! empty($branch['operating_hours']))
                                                    <p class="text-xs font-medium flex items-center gap-1.5" style="color: var(--lp-muted);">
                                                        <svg class="h-3.5 w-3.5 shrink-0" style="color: var(--lp-accent-ink);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />
                                                        </svg>
                                                        <span>{{ $branch['operating_hours'] }}</span>
                                                    </p>
                                                @endif
                                            </div>

                                            {{-- Barcode dekoratif ID Card --}}
                                            <div class="hidden sm:block lp-barcode-deco shrink-0" aria-hidden="true"></div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                            @if (! empty($branch['whatsapp_url']))
                                                <a
                                                    href="{{ $branch['whatsapp_url'] }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="lp-btn-accent inline-flex min-h-11 items-center gap-1.5 rounded-xl px-4 text-xs font-extrabold"
                                                >
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z" />
                                                    </svg>
                                                    <span>Chat WhatsApp</span>
                                                </a>
                                            @endif
                                            @if (! empty($branch['maps_url']))
                                                <a
                                                    href="{{ $branch['maps_url'] }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="lp-btn-outline inline-flex min-h-11 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                                                >
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polygon points="3 11 22 2 13 21 11 13 3 11" />
                                                    </svg>
                                                    <span>Petunjuk Arah</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        {{-- Peta Interaktif Leaflet (Lazy-Load dari Aset Lokal Fitur Branch) --}}
                        @if ($hasMapCoordinates)
                            <div class="lg:col-span-6 lg:sticky lg:top-24">
                                <div class="lp-card lp-map-shell overflow-hidden relative">
                                    <div
                                        id="branch-interactive-map"
                                        class="h-full w-full"
                                        role="region"
                                        aria-label="Peta lokasi cabang {{ $brandName }}"
                                    >
                                        <div class="flex h-full w-full items-center justify-center text-sm font-medium" style="color: var(--lp-muted);">
                                            Memuat peta lokasi cabang...
                                        </div>
                                    </div>
                                </div>
                                <p class="mt-2.5 text-xs text-center" style="color: var(--lp-muted);">
                                    Klik kartu cabang di sebelah kiri untuk memfokuskan pin lokasi di peta.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             SECTION 8: SEMUDAH 4 LANGKAH (TANPA ANTAR-JEMPUT)
             ===================================================================== --}}
        <section id="cara-servis" class="scroll-mt-24 py-16 sm:py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12 space-y-3">
                    <span class="lp-section-pill">Cara Servis</span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Semudah 4 Langkah</h2>
                    <p class="text-sm sm:text-base" style="color: var(--lp-muted);">
                        Proses servis praktis dan transparan langsung di cabang terdekat.
                    </p>
                </div>

                <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($steps as $step)
                        <li class="lp-card p-6 flex flex-col gap-4">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#B0FF14] text-[#090C07] border-2 border-[#0A0A0A] text-sm font-extrabold tabular-nums">
                                {{ $step['number'] }}
                            </span>
                            <div class="space-y-1.5">
                                <h3 class="text-base sm:text-lg font-extrabold tracking-tight">{{ $step['title'] }}</h3>
                                <p class="text-sm leading-relaxed" style="color: var(--lp-muted);">{{ $step['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- =====================================================================
             SECTION 9: TESTIMONI + FAQ (NATIVE <details> ACCORDION)
             ===================================================================== --}}
        @if (! empty($testimonials) || ! empty($faqs))
            @php $bothSocialAndFaq = ! empty($testimonials) && ! empty($faqs); @endphp
            <section class="py-16 sm:py-20" style="background-color: var(--lp-bg-subtle);">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="{{ $bothSocialAndFaq ? 'grid grid-cols-1 lg:grid-cols-12 gap-10 items-start' : 'max-w-4xl mx-auto' }}">
                        {{-- Kolom Testimoni --}}
                        @if (! empty($testimonials))
                            <div id="testimoni" class="scroll-mt-24 {{ $bothSocialAndFaq ? 'lg:col-span-6' : '' }} space-y-5">
                                <div class="space-y-2">
                                    <span class="lp-section-pill">Testimoni</span>
                                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Kata Pelanggan Kami</h2>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 {{ $bothSocialAndFaq ? 'lg:grid-cols-1 xl:grid-cols-2' : 'lg:grid-cols-3' }} gap-4">
                                    @foreach ($testimonials as $review)
                                        <article class="lp-card p-5 flex flex-col justify-between gap-4">
                                            <div class="space-y-3">
                                                <div class="flex items-center gap-0.5 text-amber-400" aria-label="Rating {{ $review['rating'] }} dari 5 bintang">
                                                    @for ($star = 1; $star <= 5; $star++)
                                                        <svg class="h-4 w-4 {{ $star <= $review['rating'] ? 'fill-current' : 'text-zinc-500/40 fill-current' }}" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path d="M12 2l2.92 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.08-1.01L12 2z" />
                                                        </svg>
                                                    @endfor
                                                </div>
                                                <p class="text-sm leading-relaxed">“{{ $review['quote'] }}”</p>
                                            </div>
                                            <div class="pt-2 border-t" style="border-color: var(--lp-border-soft);">
                                                <p class="text-sm font-extrabold">{{ $review['name'] }}</p>
                                                @if (! empty($review['role']))
                                                    <p class="text-xs" style="color: var(--lp-muted);">{{ $review['role'] }}</p>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Kolom FAQ (Native <details> + <summary>, tanpa heading di dalam summary) --}}
                        @if (! empty($faqs))
                            <div id="faq" class="scroll-mt-24 {{ $bothSocialAndFaq ? 'lg:col-span-6' : '' }} space-y-5">
                                <div class="space-y-2">
                                    <span class="lp-section-pill">FAQ</span>
                                    <h2 id="faq-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight">Pertanyaan Seputar Layanan</h2>
                                </div>

                                <div class="space-y-3" aria-labelledby="faq-heading">
                                    @foreach ($faqs as $faq)
                                        <details class="lp-faq-item">
                                            <summary class="flex items-center justify-between gap-4 px-5 py-3.5 text-sm sm:text-base font-bold select-none">
                                                <span>{{ $faq['question'] }}</span>
                                                <span class="lp-faq-icon inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#B0FF14] text-[#090C07] border border-[#0A0A0A]" aria-hidden="true">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                                        <path d="M12 5v14M5 12h14" />
                                                    </svg>
                                                </span>
                                            </summary>
                                            <div class="px-5 pb-4 pt-1 text-sm leading-relaxed border-t" style="border-color: var(--lp-border-soft); color: var(--lp-muted);">
                                                {{ $faq['answer'] }}
                                            </div>
                                        </details>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             SECTION 10: CTA PENUTUP & FOOTER (ALWAYS DARK DI KEDUA MODE)
             ===================================================================== --}}
        <section class="lp-dark-surface relative overflow-hidden border-t-2 border-[#B0FF14]/40">
            <div class="pointer-events-none absolute -top-10 -left-10 h-32 w-32 lp-slash-corner opacity-85" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-10 -right-10 h-32 w-32 lp-slash-corner rotate-180 opacity-85" aria-hidden="true"></div>

            <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-xl">
                        <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight text-white">
                            {{ $closingCta['title'] ?: 'Kunjungi Cabang Kami' }}
                        </h2>
                        <p class="text-sm sm:text-base text-zinc-300">
                            {{ $closingCta['subtitle'] ?: 'Bawa laptop Anda ke cabang terdekat untuk pengecekan gratis hari ini!' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="lp-btn-accent inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-6 text-sm font-extrabold">
                                <span>Hubungi WhatsApp</span>
                            </a>
                        @endif
                        @if ($branchCount > 0)
                            <a href="#cabang" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-zinc-600 bg-white/5 px-5 text-sm font-bold text-white hover:border-[#B0FF14] hover:text-[#B0FF14] transition-colors">
                                Lihat {{ $branchCount }} Cabang
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="lp-dark-surface border-t border-white/10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-10">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-8 border-b border-white/10">
                <div class="space-y-2 max-w-sm">
                    <a href="{{ route('tenant.home') }}" class="inline-flex items-center gap-2.5">
                        @if ($logoDarkUrl)
                            <img src="{{ $logoDarkUrl }}" alt="{{ $brandName }}" class="h-8 w-auto max-w-[160px] object-contain" loading="lazy" decoding="async">
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#B0FF14] text-[#090C07] font-extrabold text-xs">
                                {{ $brandInitials }}
                            </span>
                            <span class="font-extrabold text-lg text-white">{{ $brandName }}</span>
                        @endif
                    </a>
                    @if (! empty($store['tagline']))
                        <p class="text-xs text-zinc-400">{{ $store['tagline'] }}</p>
                    @endif
                </div>

                <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-medium text-zinc-300" aria-label="Navigasi Footer">
                    @foreach ($navLinks as $link)
                        <a href="{{ $link['href'] }}" class="hover:text-[#B0FF14] transition-colors">{{ $link['label'] }}</a>
                    @endforeach
                    <a href="{{ $trackingUrl }}" class="hover:text-[#B0FF14] transition-colors">Cek Status</a>
                    <a href="{{ url('/admin') }}" class="text-zinc-400 hover:text-white transition-colors">Staff Login</a>
                </nav>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-400">
                <p>&copy; {{ date('Y') }} {{ $brandName }}. All Rights Reserved.</p>
                @if (! empty($store['operating_hours']))
                    <p>Jam Operasional: {{ $store['operating_hours'] }}</p>
                @endif
            </div>
        </div>
    </footer>

    {{-- =====================================================================
         SCRIPT RINGAN: TOGGLE TEMA 3-STATE, MOBILE MENU, MARQUEE PAUSE, & LAZY LEAFLET MAP
         ===================================================================== --}}
    <script>
        (function () {
            'use strict';

            /* 1. Toggle Tema 3-State (Auto / Light / Dark) + Sinkronisasi Tab */
            var STORAGE_KEY = 'schienetren-theme';
            var html = document.documentElement;
            var metaScheme = document.querySelector('meta[name="color-scheme"]');
            var toggleBtn = document.getElementById('theme-toggle-btn');
            var popover = document.getElementById('theme-popover-menu');
            var toggleBadge = document.getElementById('theme-toggle-badge');
            var systemHint = document.getElementById('theme-system-hint');
            var osDarkMedia = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

            function getStoredTheme() {
                try {
                    var val = localStorage.getItem(STORAGE_KEY);
                    return (val === 'light' || val === 'dark') ? val : 'system';
                } catch (e) {
                    return 'system';
                }
            }

            function applyTheme(mode, persist) {
                var normalized = (mode === 'light' || mode === 'dark') ? mode : 'system';
                html.setAttribute('data-theme', normalized);
                if (metaScheme) {
                    metaScheme.setAttribute('content', normalized === 'system' ? 'light dark' : normalized);
                }

                if (persist) {
                    try {
                        if (normalized === 'system') {
                            localStorage.removeItem(STORAGE_KEY);
                        } else {
                            localStorage.setItem(STORAGE_KEY, normalized);
                        }
                    } catch (e) {}
                }

                // Sinkronkan ikon, badge, dan status aria-checked
                if (toggleBtn) {
                    toggleBtn.querySelectorAll('[data-theme-icon]').forEach(function (icon) {
                        icon.classList.toggle('hidden', icon.getAttribute('data-theme-icon') !== normalized);
                    });
                }
                if (toggleBadge) {
                    var labelMap = { system: 'Auto', light: 'Terang', dark: 'Gelap' };
                    toggleBadge.textContent = labelMap[normalized] || 'Auto';
                }
                if (systemHint && osDarkMedia) {
                    systemHint.textContent = osDarkMedia.matches ? 'Gelap' : 'Terang';
                }
                if (popover) {
                    popover.querySelectorAll('[data-set-theme]').forEach(function (btn) {
                        btn.setAttribute('aria-checked', String(btn.getAttribute('data-set-theme') === normalized));
                    });
                }
            }

            function closeThemeMenu() {
                if (!popover || !toggleBtn) return;
                popover.classList.add('hidden');
                toggleBtn.setAttribute('aria-expanded', 'false');
            }

            applyTheme(getStoredTheme(), false);

            if (toggleBtn && popover) {
                toggleBtn.addEventListener('click', function () {
                    var isOpen = !popover.classList.contains('hidden');
                    if (isOpen) {
                        closeThemeMenu();
                    } else {
                        popover.classList.remove('hidden');
                        toggleBtn.setAttribute('aria-expanded', 'true');
                    }
                });

                popover.querySelectorAll('[data-set-theme]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        applyTheme(btn.getAttribute('data-set-theme'), true);
                        closeThemeMenu();
                        toggleBtn.focus();
                    });
                });

                document.addEventListener('click', function (e) {
                    var root = document.getElementById('theme-switcher-root');
                    if (root && !root.contains(e.target)) closeThemeMenu();
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') closeThemeMenu();
                });
            }

            if (osDarkMedia && osDarkMedia.addEventListener) {
                osDarkMedia.addEventListener('change', function () {
                    if (systemHint) systemHint.textContent = osDarkMedia.matches ? 'Gelap' : 'Terang';
                });
            }

            window.addEventListener('storage', function (e) {
                if (e.key === STORAGE_KEY) applyTheme(getStoredTheme(), false);
            });

            /* 2. Mobile Navigation Drawer */
            var mobileBtn = document.getElementById('mobile-menu-btn');
            var mobileDrawer = document.getElementById('mobile-nav-drawer');
            if (mobileBtn && mobileDrawer) {
                function setMobileDrawer(open) {
                    mobileDrawer.classList.toggle('hidden', !open);
                    mobileBtn.setAttribute('aria-expanded', String(open));
                    var openIcon = mobileBtn.querySelector('[data-menu-open]');
                    var closeIcon = mobileBtn.querySelector('[data-menu-close]');
                    if (openIcon) openIcon.classList.toggle('hidden', open);
                    if (closeIcon) closeIcon.classList.toggle('hidden', !open);
                }

                mobileBtn.addEventListener('click', function () {
                    setMobileDrawer(mobileDrawer.classList.contains('hidden'));
                });

                mobileDrawer.querySelectorAll('[data-mobile-nav-link]').forEach(function (link) {
                    link.addEventListener('click', function () { setMobileDrawer(false); });
                });
            }

            /* 3. Marquee Pause/Play Control (WCAG 2.2.2) */
            var schPortfolioBtns = document.querySelectorAll('[data-sch-portfolio-filter]');
            var schPortfolioCards = document.querySelectorAll('[data-sch-portfolio-category]');
            if (schPortfolioBtns.length > 0) {
                schPortfolioBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var target = btn.getAttribute('data-sch-portfolio-filter');
                        schPortfolioBtns.forEach(function (b) {
                            var active = b.getAttribute('data-sch-portfolio-filter') === target;
                            b.classList.toggle('lp-btn-accent', active);
                            b.classList.toggle('lp-btn-outline', !active);
                        });
                        schPortfolioCards.forEach(function (card) {
                            var cat = card.getAttribute('data-sch-portfolio-category') || '';
                            card.classList.toggle('hidden', target !== 'all' && cat !== target);
                        });
                    });
                });
            }
            var marquee = document.getElementById('issue-marquee');
            var marqueeBtn = document.getElementById('marquee-toggle-btn');
            var marqueeBtnText = document.getElementById('marquee-toggle-text');
            if (marquee && marqueeBtn && marqueeBtnText) {
                marqueeBtn.addEventListener('click', function () {
                    var paused = marquee.classList.toggle('is-paused');
                    marqueeBtnText.textContent = paused ? 'Lanjut' : 'Jeda';
                    marqueeBtn.setAttribute('aria-label', paused ? 'Lanjutkan teks berjalan' : 'Jeda teks berjalan');
                });
            }

            /* 3b. Scroll Parallax 3D Ringan (requestAnimationFrame + lerp 0.08, tanpa library tambahan)
               Hanya memanipulasi transform: translate3d(0, ty, 0) saat scroll pada [data-parallax],
               menghormati prefers-reduced-motion, dan otomatis berhenti saat settled agar 0% CPU ketika idle. */
            var heroSection = document.getElementById('hero-section');
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (heroSection && !reducedMotion) {
                var parallaxLayers = Array.prototype.map.call(
                    heroSection.querySelectorAll('[data-parallax]'),
                    function (el) {
                        return { el: el, depth: parseFloat(el.getAttribute('data-parallax') || '0') };
                    }
                );

                if (parallaxLayers.length > 0) {
                    var targetScroll = Math.min(window.scrollY || 0, 700);
                    var currentScroll = targetScroll;
                    var rafId = null;

                    function scheduleParallax() {
                        if (rafId !== null) return;
                        rafId = window.requestAnimationFrame(tickParallax);
                    }

                    function tickParallax() {
                        rafId = null;
                        currentScroll += (targetScroll - currentScroll) * 0.08;

                        var scrollFactor = currentScroll * 0.06;

                        for (var i = 0; i < parallaxLayers.length; i++) {
                            var item = parallaxLayers[i];
                            // Pada mobile (< 640px), nonaktifkan offset pada badge agar grid 2 kolom tetap sejajar
                            if (window.innerWidth < 640 && item.el.classList.contains('z-40')) {
                                item.el.style.transform = '';
                                continue;
                            }
                            var ty = -(scrollFactor * (item.depth / 20));
                            item.el.style.transform = 'translate3d(0, ' + ty.toFixed(2) + 'px, 0)';
                        }

                        if (Math.abs(targetScroll - currentScroll) > 0.2) {
                            scheduleParallax();
                        }
                    }

                    window.addEventListener('scroll', function () {
                        targetScroll = Math.min(window.scrollY || 0, 700);
                        scheduleParallax();
                    }, { passive: true });

                    if (targetScroll > 0) {
                        scheduleParallax();
                    }
                }
            }

            /* 4. Lazy-Load Leaflet Map dari Aset Lokal Fitur Branch */
            var mapEl = document.getElementById('branch-interactive-map');
            var mapBranches = @json($mapBranchesPayload);
            if (mapEl && Array.isArray(mapBranches) && mapBranches.length > 0) {
                var mapLoaded = false;

                function loadLeafletAssets(callback) {
                    if (window.L) {
                        callback();
                        return;
                    }

                    var cssHref = @json(asset('css/eduardoribeirodev/filament-leaflet/leaflet.css'));
                    if (!document.querySelector('link[href="' + cssHref + '"]')) {
                        var link = document.createElement('link');
                        link.rel = 'stylesheet';
                        link.href = cssHref;
                        document.head.appendChild(link);
                    }

                    var script = document.createElement('script');
                    script.src = @json(asset('js/eduardoribeirodev/filament-leaflet/leaflet-map.js'));
                    script.defer = true;
                    script.onload = callback;
                    document.body.appendChild(script);
                }

                function initBranchMap() {
                    if (!window.L) return;
                    mapEl.innerHTML = '';

                    var first = mapBranches[0];
                    var map = window.L.map(mapEl, {
                        scrollWheelZoom: false,
                        tap: true,
                    }).setView([first.lat, first.lng], 13);

                    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors',
                    }).addTo(map);

                    var pinIcon = window.L.divIcon({
                        className: 'lp-custom-pin',
                        html: '<div style="width:32px;height:32px;border-radius:9999px;background:#B0FF14;border:3px solid #090C07;box-shadow:0 4px 12px rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;"><span style="width:8px;height:8px;border-radius:9999px;background:#090C07;"></span></div>',
                        iconSize: [32, 32],
                        iconAnchor: [16, 16],
                        popupAnchor: [0, -16],
                    });

                    var markersById = {};
                    var bounds = [];

                    mapBranches.forEach(function (b) {
                        var popupHtml = '<div style="min-width:170px;font-family:sans-serif;">'
                            + '<strong style="font-size:13px;display:block;margin-bottom:4px;">' + escapeHtml(b.name) + '</strong>'
                            + (b.address ? '<span style="font-size:11px;color:#52525b;display:block;margin-bottom:6px;">' + escapeHtml(b.address) + '</span>' : '')
                            + (b.maps_url ? '<a href="' + escapeHtml(b.maps_url) + '" target="_blank" rel="noopener noreferrer" style="font-size:11px;font-weight:700;color:#3F6212;">Buka Google Maps &rarr;</a>' : '')
                            + '</div>';

                        var marker = window.L.marker([b.lat, b.lng], { icon: pinIcon }).addTo(map).bindPopup(popupHtml);
                        markersById[String(b.id)] = marker;
                        bounds.push([b.lat, b.lng]);
                    });

                    if (bounds.length > 1) {
                        map.fitBounds(bounds, { padding: [36, 36], maxZoom: 15 });
                    }

                    // Klik kartu cabang -> fokus ke pin cabang di peta
                    var branchCards = document.querySelectorAll('[data-branch-card]');
                    branchCards.forEach(function (card) {
                        card.addEventListener('click', function (e) {
                            if (e.target.closest('a, button')) return;
                            var id = card.getAttribute('data-branch-id');
                            var marker = markersById[String(id)];
                            if (!marker) return;

                            branchCards.forEach(function (c) { c.classList.remove('is-selected'); });
                            card.classList.add('is-selected');
                            map.flyTo(marker.getLatLng(), 15, { duration: 0.5 });
                            marker.openPopup();
                        });
                    });
                }

                function escapeHtml(str) {
                    return String(str || '').replace(/[&<>"']/g, function (c) {
                        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                    });
                }

                function triggerLoad() {
                    if (mapLoaded) return;
                    mapLoaded = true;
                    loadLeafletAssets(initBranchMap);
                }

                if ('IntersectionObserver' in window) {
                    var observer = new IntersectionObserver(function (entries) {
                        if (entries.some(function (entry) { return entry.isIntersecting; })) {
                            observer.disconnect();
                            triggerLoad();
                        }
                    }, { rootMargin: '240px 0px' });
                    observer.observe(mapEl);
                } else {
                    triggerLoad();
                }
            }
        })();
    </script>
</body>
</html>
