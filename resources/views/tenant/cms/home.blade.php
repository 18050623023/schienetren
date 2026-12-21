<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $store['brand_name'] }} — {{ $store['tagline'] }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($store['description'], 160) }}">
    @if (! empty($store['brand_logo_url']))
        <link rel="icon" href="{{ $store['brand_logo_url'] }}">
    @endif

    <!-- Filament Native Font: Inter -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Sync Primary Color Dynamically from Tenant Settings -->
    <style>
        :root {
            @foreach ($store['primary_palette'] as $shade => $value)
            --primary-{{ $shade }}: {{ $value }};
            @endforeach
        }

        body {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }
    </style>
</head>
<body class="antialiased bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-white selection:bg-primary-600 selection:text-white">
    <div class="min-h-screen flex flex-col overflow-x-clip">

        <!-- Topbar -->
        @php
            $currentLocale = app()->getLocale();
            $targetLocale = $currentLocale === 'id' ? 'en' : 'id';
            $switchLocaleUrl = \App\Http\Middleware\SetLocale::switchUrl($targetLocale);
            $switchLocaleLabel = __('Switch to :language', ['language' => $targetLocale === 'id' ? 'Bahasa Indonesia' : 'English']);
        @endphp
        <header class="sticky top-0 z-50 bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-2xs">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="{{ __('Store Navigation') }}">
                <div class="flex items-center justify-between h-16">
                    <!-- Store Brand -->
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

                    <!-- Desktop Links -->
                    <div class="hidden md:flex items-center gap-1">
                        @foreach ($nav['links'] as $link)
                            <a href="{{ $link['href'] }}" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors">
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>

                    <!-- Desktop Actions -->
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
                                class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition-colors"
                            >
                                @if ($nav['primary_cta']['icon'] === 'search')
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                    </svg>
                                @endif
                                {{ $nav['primary_cta']['label'] }}
                            </a>
                        @endif
                    </div>

                    <!-- Mobile Actions & Menu Toggle -->
                    <div class="flex md:hidden items-center gap-1.5">
                        <a
                            href="{{ $switchLocaleUrl }}"
                            title="{{ $switchLocaleLabel }}"
                            aria-label="{{ $switchLocaleLabel }}"
                            class="inline-flex items-center gap-1 rounded-lg bg-white dark:bg-white/5 px-2 py-1.5 text-xs font-semibold ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors"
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

                <!-- Mobile Menu Drawer -->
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
            <!-- Hero Section -->
            <section class="relative py-12 sm:py-16 lg:py-20">
                <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-80 bg-gradient-to-b from-primary-500/[0.08] via-primary-500/[0.02] to-transparent dark:from-primary-500/[0.12] dark:via-primary-500/[0.03] dark:to-transparent"></div>

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                        <!-- Left Store Intro -->
                        <div class="lg:col-span-7">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                {{ $hero['badge'] }}
                            </span>

                            <h1 class="mt-4 text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950 dark:text-white leading-[1.15]">
                                {{ $store['brand_name'] }} —
                                <span class="text-primary-600 dark:text-primary-400">{{ $store['tagline'] }}</span>
                            </h1>

                            <p class="mt-4 text-base sm:text-lg leading-relaxed text-zinc-600 dark:text-zinc-400 max-w-2xl">
                                {{ $store['description'] }}
                            </p>

                            <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                <a
                                    href="{{ $hero['primary_cta']['href'] }}"
                                    @if ($hero['primary_cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 transition-colors"
                                >
                                    @if ($hero['primary_cta']['icon'] === 'bag')
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                                        </svg>
                                    @else
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                        </svg>
                                    @endif
                                    {{ $hero['primary_cta']['label'] }}
                                </a>

                                @if ($hero['secondary_cta'])
                                    <a
                                        href="{{ $hero['secondary_cta']['href'] }}"
                                        @if ($hero['secondary_cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-white dark:bg-white/5 px-5 py-2.5 text-sm font-semibold text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors"
                                    >
                                        @if ($hero['secondary_cta']['icon'] === 'whatsapp')
                                            <svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                                        @endif
                                        {{ $hero['secondary_cta']['label'] }}
                                    </a>
                                @endif
                            </div>

                            <!-- Stats Cards -->
                            <div class="mt-8 grid grid-cols-3 gap-3.5">
                                @foreach ($hero['stats'] as $stat)
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 p-4 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs">
                                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $stat['label'] }}</p>
                                        <p class="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums {{ $stat['accent'] === 'emerald' ? 'text-primary-600 dark:text-primary-400' : 'text-zinc-950 dark:text-white' }}">
                                            {{ $stat['value'] }}
                                        </p>
                                        <p class="mt-1 text-[11px] font-medium {{ $stat['accent'] === 'primary' ? 'text-primary-600 dark:text-primary-400' : ($stat['accent'] === 'emerald' ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400') }}">
                                            {{ $stat['subtext'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Right Guide Card -->
                        <div class="lg:col-span-5">
                            <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-sm overflow-hidden">
                                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-zinc-200 dark:border-white/10">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-600 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                            @if ($hero['guide_card']['icon'] === 'bag')
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                                                </svg>
                                            @else
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                                </svg>
                                            @endif
                                        </span>
                                        <div>
                                            <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ $hero['guide_card']['title'] }}</h2>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $hero['guide_card']['subtitle'] }}</p>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/30">
                                        {{ $hero['guide_card']['badge'] }}
                                    </span>
                                </div>

                                <div class="p-5">
                                    <ol class="space-y-4">
                                        @foreach ($hero['guide_card']['steps'] as $index => $step)
                                            <li class="flex items-start gap-3">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-semibold tabular-nums {{ $index === 0 ? 'bg-primary-600 text-white' : ($index === 1 ? 'bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400') }}">
                                                    {{ $index + 1 }}
                                                </span>
                                                <div>
                                                    <p class="text-sm font-semibold text-zinc-950 dark:text-white">{{ $step['title'] }}</p>
                                                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $step['description'] }}</p>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>

                                    <div class="mt-5 pt-4 border-t border-zinc-200 dark:border-white/10">
                                        <a
                                            href="{{ $hero['guide_card']['cta']['href'] }}"
                                            @if ($hero['guide_card']['cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 transition-colors"
                                        >
                                            {{ $hero['guide_card']['cta']['label'] }}
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Highlights, Categories / Device Types & Brands Section -->
            <section id="layanan" class="py-16 sm:py-20 border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900/40">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl mx-auto text-center">
                        <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                            {{ $highlights['badge'] }}
                        </span>
                        <h2 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">
                            {{ $highlights['title'] }}
                        </h2>
                        <p class="mt-2.5 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                            {{ $highlights['subtitle'] }}
                        </p>
                    </div>

                    <!-- 3 Core Promises -->
                    <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach ($highlights['promises'] as $promise)
                            <div class="rounded-xl bg-white dark:bg-zinc-900 p-6 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs">
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-50 text-primary-600 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                    @switch($promise['icon'])
                                        @case('wrench')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                                            </svg>
                                            @break
                                        @case('clock')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            @break
                                        @case('box')
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                            </svg>
                                            @break
                                        @default
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                                            </svg>
                                    @endswitch
                                </span>
                                <h3 class="mt-4 text-base font-semibold text-zinc-950 dark:text-white">{{ $promise['title'] }}</h3>
                                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed">{{ $promise['description'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <!-- Dynamic Tag Groups (Categories / Device Types & Brands) -->
                    @if (! empty($highlights['groups']))
                        <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-5">
                            @foreach ($highlights['groups'] as $group)
                                <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs overflow-hidden {{ count($highlights['groups']) === 1 ? 'lg:col-span-2' : '' }}">
                                    <div class="px-5 py-3.5 border-b border-zinc-200 dark:border-white/10">
                                        <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ $group['title'] }}</h3>
                                    </div>
                                    <div class="p-5 flex flex-wrap gap-2">
                                        @foreach ($group['items'] as $itemName)
                                            <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $group['style'] === 'primary' ? 'bg-primary-50 text-primary-700 ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30' : 'bg-zinc-50 text-zinc-700 ring-zinc-950/10 dark:bg-white/5 dark:text-zinc-300 dark:ring-white/10' }}">
                                                @if ($group['icon'] === 'tag')
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                                                    </svg>
                                                @elseif ($group['icon'] === 'device')
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                                                    </svg>
                                                @endif
                                                {{ $itemName }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <!-- Catalog Section -->
            @if (! empty($catalog['items']))
                <section id="katalog" class="py-16 sm:py-20 border-t border-zinc-200 dark:border-white/10">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
                            <div class="max-w-2xl">
                                <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                    {{ $catalog['badge'] }}
                                </span>
                                <h2 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">
                                    {{ $catalog['title'] }}
                                </h2>
                                <p class="mt-2 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                                    {{ $catalog['subtitle'] }}
                                </p>
                            </div>

                            @if (! empty($catalog['filters']))
                                <div class="inline-flex flex-wrap self-start md:self-auto gap-1 rounded-xl bg-white dark:bg-zinc-900 p-1.5 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs" role="tablist" aria-label="{{ $catalog['filter_aria_label'] }}">
                                    @foreach ($catalog['filters'] as $index => $filter)
                                        <button
                                            type="button"
                                            data-catalog-filter="{{ $filter['key'] }}"
                                            class="catalog-filter-btn rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors {{ $index === 0 ? 'bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400' : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
                                        >
                                            {{ $filter['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                            @foreach ($catalog['items'] as $item)
                                <article data-catalog-tags="{{ $item['filter_tags'] }}" class="group flex flex-col justify-between rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs hover:ring-primary-600/30 dark:hover:ring-primary-400/30 overflow-hidden transition-all">
                                    <div>
                                        <div class="relative aspect-[16/10] bg-zinc-100 dark:bg-zinc-800/70 overflow-hidden flex items-center justify-center border-b border-zinc-200/70 dark:border-white/5">
                                            @if ($item['image_url'])
                                                <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                            @else
                                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white dark:bg-zinc-900 text-primary-600 dark:text-primary-400 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-2xs">
                                                    @if ($item['is_service'])
                                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                                                        </svg>
                                                    @else
                                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                                        </svg>
                                                    @endif
                                                </div>
                                            @endif

                                            <span class="absolute top-2.5 left-2.5 rounded-md px-2 py-0.5 text-[11px] font-medium {{ $item['is_service'] ? 'bg-primary-600 text-white' : 'bg-zinc-900/85 text-white dark:bg-zinc-950/90' }}">
                                                {{ $item['badge_label'] }}
                                            </span>

                                            @if ($item['show_stock'])
                                                <span class="absolute top-2.5 right-2.5 rounded-md px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $item['in_stock'] ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/90 dark:text-emerald-300 dark:ring-emerald-400/30' : 'bg-zinc-100 text-zinc-700 ring-zinc-950/10 dark:bg-zinc-900/90 dark:text-zinc-300 dark:ring-white/15' }}">
                                                    {{ $item['stock_label'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="p-4">
                                            @if ($item['meta_label'] !== '')
                                                <p class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">{{ $item['meta_label'] }}</p>
                                            @endif

                                            <h3 class="mt-1 text-sm font-semibold text-zinc-950 dark:text-white line-clamp-2">{{ $item['name'] }}</h3>

                                            @if ($item['warranty_label'])
                                                <p class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                                    {{ $item['warranty_label'] }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="px-4 py-3 border-t border-zinc-200 dark:border-white/10 bg-zinc-50/50 dark:bg-white/[0.02] flex items-center justify-between gap-2">
                                        <div>
                                            @if ($item['price_formatted'])
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $item['price_label'] }}</p>
                                                <p class="text-sm font-bold text-primary-600 dark:text-primary-400 tabular-nums">{{ $item['price_formatted'] }}</p>
                                            @else
                                                <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">{{ __('Contact Store') }}</p>
                                            @endif
                                        </div>

                                        @if ($item['whatsapp_url'])
                                            <a href="{{ $item['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg bg-white dark:bg-white/5 px-2.5 py-1.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/15 hover:bg-primary-600 hover:text-white hover:ring-primary-600 transition-colors">
                                                {{ $item['cta_label'] }}
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- Portfolio Showcase Section -->
            @if (! empty($portfolios['items']))
                <section id="portofolio" class="py-16 sm:py-20 border-t border-zinc-200 dark:border-white/10">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
                            <div class="max-w-2xl">
                                <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                    {{ __('Our Portfolio') }}
                                </span>
                                <h2 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">
                                    {{ __('Featured Works & Case Studies') }}
                                </h2>
                                <p class="mt-2 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                                    {{ __('Explore recent projects and documented work completed by :brand.', ['brand' => $store['brand_name']]) }}
                                </p>
                            </div>

                            @if (count($portfolios['categories'] ?? []) > 1)
                                <div class="inline-flex flex-wrap self-start md:self-auto gap-1 rounded-xl bg-white dark:bg-zinc-900 p-1.5 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs" role="tablist" aria-label="{{ __('Filter Portfolio Categories') }}">
                                    <button
                                        type="button"
                                        data-portfolio-filter="all"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400"
                                    >
                                        {{ __('All') }}
                                    </button>
                                    @foreach ($portfolios['categories'] as $cat)
                                        <button
                                            type="button"
                                            data-portfolio-filter="{{ $cat['slug'] }}"
                                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white"
                                        >
                                            {{ $cat['name'] }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach ($portfolios['items'] as $work)
                                <article data-portfolio-category="{{ $work['category_slug'] ?? '' }}" class="group flex flex-col justify-between rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs hover:ring-primary-600/30 dark:hover:ring-primary-400/30 overflow-hidden transition-all">
                                    <div>
                                        <a href="{{ $work['url'] }}" class="block relative aspect-[16/10] bg-zinc-100 dark:bg-zinc-800/70 overflow-hidden border-b border-zinc-200/70 dark:border-white/5">
                                            @if ($work['thumbnail_url'])
                                                <img src="{{ $work['thumbnail_url'] }}" alt="{{ $work['title'] }}" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" decoding="async">
                                            @else
                                                <div class="h-full w-full flex items-center justify-center text-primary-600 dark:text-primary-400">
                                                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </div>
                                            @endif

                                            @if ($work['category_name'])
                                                <span class="absolute top-3 left-3 rounded-md bg-zinc-900/85 dark:bg-zinc-950/90 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                                    {{ $work['category_name'] }}
                                                </span>
                                            @endif
                                        </a>

                                        <div class="p-5">
                                            @if ($work['client_name'])
                                                <p class="text-xs font-medium text-primary-600 dark:text-primary-400">{{ $work['client_name'] }}</p>
                                            @endif

                                            <h3 class="mt-1 text-base font-bold text-zinc-950 dark:text-white line-clamp-2">
                                                <a href="{{ $work['url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                                                    {{ $work['title'] }}
                                                </a>
                                            </h3>

                                            @if ($work['summary'] !== '')
                                                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400 line-clamp-2 leading-relaxed">
                                                    {{ $work['summary'] }}
                                                </p>
                                            @endif

                                            @if (! empty($work['tags']))
                                                <div class="mt-3 flex flex-wrap gap-1.5">
                                                    @foreach (array_slice($work['tags'], 0, 3) as $tag)
                                                        <span class="inline-flex items-center rounded-md bg-zinc-100 dark:bg-white/5 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:text-zinc-300">
                                                            {{ $tag }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="px-5 py-3.5 border-t border-zinc-200 dark:border-white/10 bg-zinc-50/50 dark:bg-white/[0.02] flex items-center justify-between gap-3">
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $work['published_date'] }}</span>
                                        <a href="{{ $work['url'] }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                                            {{ __('View Case Study') }}
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        @if (! empty($portfolios['index_url']))
                            <div class="mt-10 text-center">
                                <a href="{{ $portfolios['index_url'] }}" class="inline-flex items-center gap-2 rounded-lg bg-white dark:bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-zinc-900 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/5 transition-colors">
                                    {{ __('View All Portfolios') }}
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            <!-- Branches Location Section -->
            @if (! empty($branches['items']))
                <section id="cabang" class="py-16 sm:py-20 border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900/40">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="max-w-2xl mx-auto text-center">
                            <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                {{ __('Visit Us') }}
                            </span>
                            <h2 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">
                                {{ __(':brand Branch Locations', ['brand' => $store['brand_name']]) }}
                            </h2>
                            <p class="mt-2.5 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                                {{ $branches['subtitle'] }}
                            </p>
                        </div>

                        <div class="mt-10 grid grid-cols-1 {{ $branches['grid_class'] }} gap-5">
                            @foreach ($branches['items'] as $branch)
                                <div class="flex flex-col justify-between rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs overflow-hidden">
                                    <div class="p-5">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                                    </svg>
                                                </span>
                                                <h3 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $branch['name'] }}</h3>
                                            </div>
                                            <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/30">{{ __('Active') }}</span>
                                        </div>

                                        <div class="mt-4 space-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                                            @if ($branch['address'])
                                                <p class="leading-relaxed">{{ $branch['address'] }}</p>
                                            @endif
                                            @if ($branch['phone'])
                                                <p class="inline-flex items-center gap-1.5 font-medium text-zinc-700 dark:text-zinc-300 tabular-nums">
                                                    <svg class="h-4 w-4 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                                    </svg>
                                                    {{ $branch['phone'] }}
                                                </p>
                                            @endif
                                            @if ($branch['operating_hours'] !== '')
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $branch['operating_hours'] }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($branch['whatsapp_url'] || $branch['maps_url'])
                                        <div class="px-5 py-3.5 border-t border-zinc-200 dark:border-white/10 bg-zinc-50/50 dark:bg-white/[0.02] flex flex-wrap gap-2">
                                            @if ($branch['whatsapp_url'])
                                                <a href="{{ $branch['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-500 transition-colors">
                                                    {{ __('WhatsApp') }}
                                                </a>
                                            @endif
                                            @if ($branch['maps_url'])
                                                <a href="{{ $branch['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-white dark:bg-white/5 px-3 py-2 text-xs font-semibold text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors">
                                                    Google Maps
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- Warranty & Service Terms Section -->
            @if (! empty($warranty_terms))
                <section id="garansi" class="py-16 sm:py-20 border-t border-zinc-200 dark:border-white/10">
                    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs overflow-hidden">
                            <div class="flex items-center gap-3.5 px-6 py-4 border-b border-zinc-200 dark:border-white/10">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                    </svg>
                                </span>
                                <div>
                                    <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Warranty & Device Pickup Terms') }}</h2>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Please take note for your convenience and device safety.') }}</p>
                                </div>
                            </div>

                            <ol class="divide-y divide-zinc-200 dark:divide-white/10">
                                @foreach ($warranty_terms as $idx => $term)
                                    <li class="flex items-start gap-3 px-6 py-3.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-zinc-100 dark:bg-white/10 text-xs font-semibold text-zinc-700 dark:text-zinc-200 mt-0.5 tabular-nums">
                                            {{ $idx + 1 }}
                                        </span>
                                        <span>{{ $term }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </section>
            @endif

            <!-- Closing CTA Banner -->
            <section class="pb-16 sm:pb-20 px-4 sm:px-6 lg:px-8">
                <div class="max-w-5xl mx-auto rounded-xl bg-primary-600 dark:bg-primary-700 px-6 py-12 sm:px-12 sm:py-14 text-center shadow-sm ring-1 ring-inset ring-white/15">
                    <div class="max-w-2xl mx-auto">
                        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">{{ $cta['title'] }}</h2>
                        <p class="mt-3 text-sm sm:text-base text-primary-100 leading-relaxed">{{ $cta['description'] }}</p>

                        @if ($cta['primary_cta'] || $cta['secondary_cta'])
                            <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
                                @if ($cta['primary_cta'])
                                    <a
                                        href="{{ $cta['primary_cta']['href'] }}"
                                        @if ($cta['primary_cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                        class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-primary-700 shadow-xs hover:bg-primary-50 transition-colors"
                                    >
                                        {{ $cta['primary_cta']['label'] }}
                                    </a>
                                @endif
                                @if ($cta['secondary_cta'])
                                    <a
                                        href="{{ $cta['secondary_cta']['href'] }}"
                                        @if ($cta['secondary_cta']['external']) target="_blank" rel="noopener noreferrer" @endif
                                        class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-white/10 px-5 py-2.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/25 hover:bg-white/20 transition-colors"
                                    >
                                        {{ $cta['secondary_cta']['label'] }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                    <div>
                        <a href="{{ route('tenant.home') }}" class="inline-flex items-center gap-2.5">
                            @if (! empty($store['brand_logo_url']))
                                <img src="{{ $store['brand_logo_url'] }}" alt="{{ $store['brand_name'] }}" class="h-7 w-auto max-w-[120px] object-contain rounded-lg">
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

            const filterBtns = document.querySelectorAll('[data-catalog-filter]');
            const catalogCards = document.querySelectorAll('[data-catalog-tags]');
            const activeBtnClasses = ['bg-primary-50', 'text-primary-600', 'dark:bg-primary-400/10', 'dark:text-primary-400'];
            const inactiveBtnClasses = ['text-zinc-600', 'hover:bg-zinc-50', 'hover:text-zinc-900', 'dark:text-zinc-400', 'dark:hover:bg-white/5', 'dark:hover:text-white'];

            filterBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const filter = btn.dataset.catalogFilter;
                    filterBtns.forEach((b) => {
                        const isActive = b.dataset.catalogFilter === filter;
                        b.classList.remove(...(isActive ? inactiveBtnClasses : activeBtnClasses));
                        b.classList.add(...(isActive ? activeBtnClasses : inactiveBtnClasses));
                    });
                    catalogCards.forEach((card) => {
                        const tags = (card.dataset.catalogTags || '').split(' ').filter(Boolean);
                        const show = filter === 'all' || tags.includes(filter);
                        card.classList.toggle('hidden', !show);
                    });
                });
            });

            const portfolioFilterBtns = document.querySelectorAll('[data-portfolio-filter]');
            const portfolioCards = document.querySelectorAll('[data-portfolio-category]');

            portfolioFilterBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const filter = btn.dataset.portfolioFilter;
                    portfolioFilterBtns.forEach((b) => {
                        const isActive = b.dataset.portfolioFilter === filter;
                        b.classList.remove(...(isActive ? inactiveBtnClasses : activeBtnClasses));
                        b.classList.add(...(isActive ? activeBtnClasses : inactiveBtnClasses));
                    });
                    portfolioCards.forEach((card) => {
                        const cat = card.dataset.portfolioCategory || '';
                        const show = filter === 'all' || cat === filter;
                        card.classList.toggle('hidden', !show);
                    });
                });
            });
        });
    </script>
</body>
</html>
