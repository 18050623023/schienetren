@php
    $customData = $custom ?? app(\App\Services\Cms\LandingSettingsService::class)->getCustomLandingData($store, $branches);
    $assets = $customData['assets'] ?? [];
    $heroData = $customData['hero'] ?? [];
    $closingCta = $customData['closing_cta'] ?? [];
    $branchItems = $branches['items'] ?? [];
    $branchCount = (int) ($branches['count'] ?? count($branchItems));

    $logoDarkUrl = $assets['logo_dark_url'] ?? $store['brand_logo_url'] ?? null;
    $logoLightUrl = $assets['logo_light_url'] ?? $logoDarkUrl;
    $brandName = $store['brand_name'] ?? 'Schienetren';
    $brandInitials = strtoupper(\Illuminate\Support\Str::substr($brandName, 0, 2));
    $waUrl = $store['whatsapp_url'] ?? null;
    $homeUrl = route('tenant.home');
    $portfolioIndexUrl = route('tenant.portfolio.index');
    $trackingUrl = (! ($store['is_retail'] ?? false) && \Illuminate\Support\Facades\Route::has('client.repair.status'))
        ? route('client.repair.status')
        : null;

    $navLinks = array_values(array_filter([
        ['href' => $homeUrl, 'label' => __('Home'), 'active' => false],
        ['href' => $portfolioIndexUrl, 'label' => __('Portfolio'), 'active' => true],
        ! empty($branchItems) ? ['href' => $homeUrl . '#cabang', 'label' => __('Branches'), 'active' => false] : null,
        $trackingUrl ? ['href' => $trackingUrl, 'label' => __('Check Status'), 'active' => false] : null,
    ]));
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

    <title>@yield('title', __('Portfolio') . ' — ' . $brandName)</title>
    <meta name="description" content="@yield('meta_description', \Illuminate\Support\Str::limit($heroData['subheadline'] ?: $store['description'], 160))">
    @if (! empty($logoDarkUrl))
        <link rel="icon" href="{{ $logoDarkUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|unbounded:700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/themes/schienetren.css'])
    @stack('head')
</head>
<body class="lp-body antialiased selection:bg-[#B0FF14] selection:text-[#090C07] min-h-screen flex flex-col">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-full focus:bg-[#B0FF14] focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-[#090C07]">
        {{ __('Skip to main content') }}
    </a>

    <header class="fixed top-4 inset-x-0 z-50 px-3 sm:px-6 pointer-events-none">
        <div class="mx-auto max-w-6xl pointer-events-auto">
            <nav class="lp-nav-pill rounded-full px-3.5 sm:px-5 h-16 flex items-center justify-between gap-3" aria-label="Navigasi Utama">
                <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 min-h-11 shrink-0 rounded-full pr-2">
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
                        <span class="font-extrabold text-base tracking-tight">{{ $brandName }}</span>
                    @endif
                </a>

                <div class="hidden lg:flex items-center gap-1">
                    @foreach ($navLinks as $link)
                        <a
                            href="{{ $link['href'] }}"
                            class="rounded-full px-3.5 py-2 text-sm font-semibold transition-colors {{ $link['active'] ? 'bg-[#B0FF14] text-[#090C07] font-extrabold' : 'hover:bg-[var(--lp-surface-muted)]' }}"
                        >
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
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
                            <svg data-theme-icon="system" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" />
                            </svg>
                            <svg data-theme-icon="light" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                            </svg>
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
                            <button type="button" role="menuitemradio" aria-checked="true" data-set-theme="system" class="lp-theme-option w-full flex items-center justify-between gap-2 rounded-xl px-3 text-left text-sm font-medium cursor-pointer">
                                <span class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" />
                                    </svg>
                                    <span>Auto (Sistem)</span>
                                </span>
                                <span id="theme-system-hint" class="text-[11px] opacity-75"></span>
                            </button>
                            <button type="button" role="menuitemradio" aria-checked="false" data-set-theme="light" class="lp-theme-option w-full flex items-center gap-2.5 rounded-xl px-3 text-left text-sm font-medium cursor-pointer">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                                </svg>
                                <span>Mode Terang</span>
                            </button>
                            <button type="button" role="menuitemradio" aria-checked="false" data-set-theme="dark" class="lp-theme-option w-full flex items-center gap-2.5 rounded-xl px-3 text-left text-sm font-medium cursor-pointer">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                                </svg>
                                <span>Mode Gelap</span>
                            </button>
                        </div>
                    </div>

                    @if ($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="lp-btn-accent hidden md:inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-extrabold">
                            {{ $heroData['cta_label'] ?: 'Konsultasi GRATIS' }}
                        </a>
                    @endif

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

            <div id="mobile-nav-drawer" class="lp-theme-menu hidden lg:hidden mt-2.5 rounded-3xl p-4 space-y-1.5">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}" data-mobile-nav-link class="flex min-h-11 items-center rounded-xl px-4 text-sm font-bold hover:bg-[var(--lp-surface-muted)]">
                        {{ $link['label'] }}
                    </a>
                @endforeach
                @if ($waUrl)
                    <div class="pt-2">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="lp-btn-accent flex min-h-11 w-full items-center justify-center rounded-xl px-4 text-sm font-extrabold">
                            {{ $heroData['cta_label'] ?: 'Konsultasi GRATIS' }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-grow pt-24 sm:pt-28">
        @yield('content')
    </main>

    <section class="lp-dark-surface relative overflow-hidden border-t-2 border-[#B0FF14]/40 mt-12">
        <div class="pointer-events-none absolute -top-10 -left-10 h-32 w-32 lp-slash-corner opacity-85" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-10 -right-10 h-32 w-32 lp-slash-corner rotate-180 opacity-85" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2 max-w-xl">
                    <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight text-white">
                        {{ $closingCta['title'] ?: 'Ingin Konsultasi Proyek atau Servis?' }}
                    </h2>
                    <p class="text-sm sm:text-base text-zinc-300">
                        {{ $closingCta['subtitle'] ?: 'Diskusikan kebutuhan Anda langsung bersama tim ' . $brandName . ' hari ini.' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @if ($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="lp-btn-accent inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-6 text-sm font-extrabold">
                            <span>Hubungi WhatsApp</span>
                        </a>
                    @endif
                    @if ($branchCount > 0)
                        <a href="{{ $homeUrl }}#cabang" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-zinc-600 bg-white/5 px-5 text-sm font-bold text-white hover:border-[#B0FF14] hover:text-[#B0FF14] transition-colors">
                            Lihat {{ $branchCount }} Cabang
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <footer class="lp-dark-surface border-t border-white/10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-10">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-8 border-b border-white/10">
                <div class="space-y-2 max-w-sm">
                    <a href="{{ $homeUrl }}" class="inline-flex items-center gap-2.5">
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

    <script>
        (function () {
            'use strict';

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
                        if (normalized === 'system') localStorage.removeItem(STORAGE_KEY);
                        else localStorage.setItem(STORAGE_KEY, normalized);
                    } catch (e) {}
                }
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
                    if (isOpen) closeThemeMenu();
                    else {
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
        })();
    </script>
    @stack('scripts')
</body>
</html>
