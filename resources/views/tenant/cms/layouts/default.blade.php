<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', $store['brand_name'] . ' — ' . __('Portfolio'))</title>
    <meta name="description" content="@yield('meta_description', \Illuminate\Support\Str::limit($store['description'], 160))">
    @if (! empty($store['brand_logo_url']))
        <link rel="icon" href="{{ $store['brand_logo_url'] }}">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            @foreach ($store['primary_palette'] as $shade => $value)
            --primary-{{ $shade }}: {{ $value }};
            @endforeach
        }

        body {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }

        dialog:modal {
            overscroll-behavior: contain;
        }

        dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background-color: rgba(9, 9, 11, 0.82);
            backdrop-filter: blur(4px);
        }

        .cms-prose > * + * { margin-top: 1rem; }
        .cms-prose h2 { font-size: 1.35rem; font-weight: 700; line-height: 1.35; margin-top: 1.75rem; }
        .cms-prose h3 { font-size: 1.15rem; font-weight: 600; line-height: 1.4; margin-top: 1.5rem; }
        .cms-prose p { line-height: 1.75; }
        .cms-prose ul { list-style: disc; padding-left: 1.5rem; }
        .cms-prose ol { list-style: decimal; padding-left: 1.5rem; }
        .cms-prose li + li { margin-top: 0.35rem; }
        .cms-prose blockquote { border-left: 3px solid var(--primary-500); padding-left: 1rem; font-style: italic; opacity: 0.9; }
        .cms-prose a { color: var(--primary-600); text-decoration: underline; font-weight: 500; }
        .cms-prose pre { padding: 1rem; border-radius: 0.75rem; overflow-x: auto; background: rgba(24, 24, 27, 0.92); color: #f4f4f5; font-size: 0.875rem; }
    </style>
    @stack('head')
</head>
<body class="antialiased bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-white selection:bg-primary-600 selection:text-white">
    <div class="min-h-screen flex flex-col overflow-x-clip">
        @php
            $currentLocale = app()->getLocale();
            $targetLocale = $currentLocale === 'id' ? 'en' : 'id';
            $switchLocaleUrl = \App\Http\Middleware\SetLocale::switchUrl($targetLocale);
            $switchLocaleLabel = __('Switch to :language', ['language' => $targetLocale === 'id' ? 'Bahasa Indonesia' : 'English']);
        @endphp

        <header class="sticky top-0 z-50 bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-2xs">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="{{ __('Store Navigation') }}">
                <div class="flex items-center justify-between h-16">
                    <a href="{{ route('tenant.home') }}" class="flex items-center gap-2.5 group focus:outline-none">
                        @if (! empty($store['brand_logo_url']))
                            <img src="{{ $store['brand_logo_url'] }}" alt="{{ $store['brand_name'] }}" class="h-8 w-auto max-w-[140px] object-contain rounded-lg">
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-600 text-white font-bold text-xs shadow-xs group-hover:bg-primary-500 transition-colors">
                                {{ strtoupper(\Illuminate\Support\Str::substr($store['brand_name'], 0, 2)) }}
                            </span>
                        @endif
                        <div class="flex flex-col leading-tight">
                            <span class="font-bold text-base sm:text-lg tracking-tight text-zinc-950 dark:text-white">{{ $store['brand_name'] }}</span>
                            @if ($store['operating_hours'] !== '')
                                <span class="hidden sm:inline text-[11px] font-medium text-zinc-500 dark:text-zinc-400">{{ $store['operating_hours'] }}</span>
                            @endif
                        </div>
                    </a>

                    <div class="hidden md:flex items-center gap-1">
                        @foreach ($nav['links'] as $link)
                            <a
                                href="{{ $link['href'] }}"
                                class="rounded-lg px-3 py-2 text-sm font-medium transition-colors {{ ! empty($link['active']) ? 'bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
                            >
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>

                    <div class="hidden md:flex items-center gap-2.5">
                        <a
                            href="{{ $switchLocaleUrl }}"
                            title="{{ $switchLocaleLabel }}"
                            aria-label="{{ $switchLocaleLabel }}"
                            class="inline-flex items-center gap-1 rounded-lg bg-white dark:bg-white/5 px-2.5 py-2 text-xs font-semibold ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors"
                        >
                            <span class="{{ $currentLocale === 'en' ? 'text-primary-600 dark:text-primary-400' : 'text-zinc-400 dark:text-zinc-500' }}">EN</span>
                            <span class="text-zinc-300 dark:text-zinc-600" aria-hidden="true">|</span>
                            <span class="{{ $currentLocale === 'id' ? 'text-primary-600 dark:text-primary-400' : 'text-zinc-400 dark:text-zinc-500' }}">ID</span>
                        </a>
                        <a href="{{ url('/admin') }}" class="rounded-lg bg-white dark:bg-white/5 px-3 py-2 text-xs font-semibold text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors">
                            {{ __('Staff Login') }}
                        </a>
                        @if ($nav['primary_cta'])
                            <a
                                href="{{ $nav['primary_cta']['href'] }}"
                                @if ($nav['primary_cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 transition-colors"
                            >
                                {{ $nav['primary_cta']['label'] }}
                            </a>
                        @endif
                    </div>

                    <div class="flex md:hidden items-center gap-1.5">
                        <a
                            href="{{ $switchLocaleUrl }}"
                            title="{{ $switchLocaleLabel }}"
                            aria-label="{{ $switchLocaleLabel }}"
                            class="inline-flex items-center gap-1 rounded-lg bg-white dark:bg-white/5 px-2 py-1.5 text-xs font-semibold ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs"
                        >
                            <span class="{{ $currentLocale === 'en' ? 'text-primary-600 dark:text-primary-400' : 'text-zinc-400 dark:text-zinc-500' }}">EN</span>
                            <span class="text-zinc-300 dark:text-zinc-600" aria-hidden="true">|</span>
                            <span class="{{ $currentLocale === 'id' ? 'text-primary-600 dark:text-primary-400' : 'text-zinc-400 dark:text-zinc-500' }}">ID</span>
                        </a>
                        <button
                            type="button"
                            id="tenant-menu-btn"
                            aria-controls="tenant-mobile-menu"
                            aria-expanded="false"
                            class="inline-flex items-center justify-center rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
                        >
                            <span class="sr-only">{{ __('Open menu') }}</span>
                            <svg id="tenant-icon-open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                            <svg id="tenant-icon-close" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div id="tenant-mobile-menu" class="hidden md:hidden pb-4 pt-2 border-t border-zinc-200 dark:border-white/10 space-y-1">
                    @foreach ($nav['links'] as $link)
                        <a href="{{ $link['href'] }}" class="tenant-nav-link block rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-white/5">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                    <div class="pt-3 mt-2 border-t border-zinc-200 dark:border-white/10 flex flex-col gap-2">
                        @if ($nav['primary_cta'])
                            <a
                                href="{{ $nav['primary_cta']['href'] }}"
                                @if ($nav['primary_cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                class="tenant-nav-link w-full text-center rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500"
                            >
                                {{ $nav['primary_cta']['label'] }}
                            </a>
                        @endif
                        <a href="{{ url('/admin') }}" class="w-full text-center rounded-lg bg-white dark:bg-white/5 px-3.5 py-2 text-sm font-semibold text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15">
                            {{ __('Staff / Admin Login') }}
                        </a>
                    </div>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            @yield('content')
        </main>

        <footer class="border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                    <div>
                        <a href="{{ route('tenant.home') }}" class="inline-flex items-center gap-2.5">
                            @if (! empty($store['brand_logo_url']))
                                <img src="{{ $store['brand_logo_url'] }}" alt="{{ $store['brand_name'] }}" class="h-7 w-auto max-w-[120px] object-contain rounded-lg" loading="lazy">
                            @else
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-600 text-white font-bold text-xs">
                                    {{ strtoupper(\Illuminate\Support\Str::substr($store['brand_name'], 0, 2)) }}
                                </span>
                            @endif
                            <span class="font-bold text-base text-zinc-950 dark:text-white">{{ $store['brand_name'] }}</span>
                        </a>
                        <p class="mt-2 text-xs sm:text-sm text-zinc-500 dark:text-zinc-400 max-w-md">{{ $store['tagline'] }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                        @foreach ($nav['footer_links'] as $link)
                            <a href="{{ $link['href'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="mt-7 pt-6 border-t border-zinc-200 dark:border-white/10 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                    <p>&copy; {{ date('Y') }} {{ $store['brand_name'] }}. {{ __('All rights reserved.') }}</p>
                    <p>{{ __('Theme automatically matches your device.') }}</p>
                </div>
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const menuBtn = document.getElementById('tenant-menu-btn');
            const mobileMenu = document.getElementById('tenant-mobile-menu');
            const iconOpen = document.getElementById('tenant-icon-open');
            const iconClose = document.getElementById('tenant-icon-close');

            if (menuBtn && mobileMenu) {
                const toggleMenu = (forceClose = false) => {
                    const isHidden = forceClose ? true : !mobileMenu.classList.contains('hidden');
                    mobileMenu.classList.toggle('hidden', isHidden);
                    iconOpen.classList.toggle('hidden', !isHidden);
                    iconClose.classList.toggle('hidden', isHidden);
                    menuBtn.setAttribute('aria-expanded', String(!isHidden));
                };

                menuBtn.addEventListener('click', () => toggleMenu());
                mobileMenu.querySelectorAll('.tenant-nav-link').forEach((link) => {
                    link.addEventListener('click', () => toggleMenu(true));
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
