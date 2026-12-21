@extends('tenant.cms.layouts.default')

@section('title', __('Portfolio') . ' — ' . $store['brand_name'])
@section('meta_description', __('Explore recent projects, works, and documented case studies by :brand.', ['brand' => $store['brand_name']]))

@section('content')
    @php
        $activeCategory = $portfolioIndex['active_category'] ?? null;
        $search = $portfolioIndex['search'] ?? '';
        $categories = $portfolioIndex['categories'] ?? [];
        $items = $portfolioIndex['items'] ?? [];
        $paginator = $portfolioIndex['paginator'] ?? null;
        $totalPublished = (int) ($portfolioIndex['total_published_count'] ?? 0);
    @endphp

    <section class="relative py-12 sm:py-16 border-b border-zinc-200 dark:border-white/10">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 bg-gradient-to-b from-primary-500/[0.08] via-primary-500/[0.02] to-transparent dark:from-primary-500/[0.12] dark:via-primary-500/[0.03] to-transparent"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-zinc-500 dark:text-zinc-400" aria-label="Breadcrumb">
                <a href="{{ route('tenant.home') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">{{ __('Home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-zinc-900 dark:text-white">{{ __('Portfolio') }}</span>
            </nav>

            <div class="mt-4 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                        {{ __('Our Portfolio') }}
                    </span>
                    <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-950 dark:text-white">
                        {{ $activeCategory ? $activeCategory['name'] : __('Featured Works & Case Studies') }}
                    </h1>
                    <p class="mt-2.5 text-sm sm:text-base text-zinc-600 dark:text-zinc-400 leading-relaxed">
                        {{ __('Explore recent projects and documented work completed by :brand.', ['brand' => $store['brand_name']]) }}
                    </p>
                </div>

                <form method="GET" action="{{ route('tenant.portfolio.index') }}" class="w-full lg:w-80">
                    @if ($activeCategory)
                        <input type="hidden" name="category" value="{{ $activeCategory['slug'] }}">
                    @endif
                    <label for="portfolio-search" class="sr-only">{{ __('Search portfolios') }}</label>
                    <div class="relative flex items-center">
                        <input
                            type="search"
                            id="portfolio-search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Search projects or clients...') }}"
                            class="w-full rounded-xl bg-white dark:bg-zinc-900 py-2.5 pl-4 pr-10 text-sm text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-primary-600"
                        >
                        <button type="submit" class="absolute right-2.5 p-1 text-zinc-400 hover:text-primary-600 dark:hover:text-primary-400" aria-label="{{ __('Search') }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            @if (! empty($categories))
                <div class="mt-7 flex flex-wrap items-center gap-2" aria-label="{{ __('Filter Portfolio Categories') }}">
                    <a
                        href="{{ route('tenant.portfolio.index', array_filter(['q' => $search ?: null])) }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors {{ ! $activeCategory ? 'bg-primary-600 text-white shadow-xs' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-300 ring-1 ring-zinc-950/10 dark:ring-white/15 hover:bg-zinc-50 dark:hover:bg-white/5' }}"
                    >
                        {{ __('All') }} ({{ $totalPublished }})
                    </a>
                    @foreach ($categories as $cat)
                        @php $isCurrentCat = $activeCategory && $activeCategory['slug'] === $cat['slug']; @endphp
                        <a
                            href="{{ route('tenant.portfolio.index', array_filter(['category' => $cat['slug'], 'q' => $search ?: null])) }}"
                            class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $isCurrentCat ? 'bg-primary-600 text-white shadow-xs' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-300 ring-1 ring-zinc-950/10 dark:ring-white/15 hover:bg-zinc-50 dark:hover:bg-white/5' }}"
                        >
                            {{ $cat['name'] }} ({{ $cat['count'] }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (! empty($items))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($items as $index => $work)
                        <article class="group flex flex-col justify-between rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs hover:ring-primary-600/30 dark:hover:ring-primary-400/30 overflow-hidden transition-all">
                            <div>
                                <a href="{{ $work['url'] }}" class="block relative aspect-[16/10] bg-zinc-100 dark:bg-zinc-800/70 overflow-hidden border-b border-zinc-200/70 dark:border-white/5">
                                    @if ($work['thumbnail_url'])
                                        <img
                                            src="{{ $work['thumbnail_url'] }}"
                                            alt="{{ $work['title'] }}"
                                            class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"
                                            @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                            decoding="async"
                                        >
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

                                    <h2 class="mt-1 text-base font-bold text-zinc-950 dark:text-white line-clamp-2">
                                        <a href="{{ $work['url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                                            {{ $work['title'] }}
                                        </a>
                                    </h2>

                                    @if ($work['summary'] !== '')
                                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400 line-clamp-2 leading-relaxed">
                                            {{ $work['summary'] }}
                                        </p>
                                    @endif

                                    @if (! empty($work['tags']))
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach (array_slice($work['tags'], 0, 4) as $tag)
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

                @if ($paginator && $paginator->hasPages())
                    <div class="mt-10">
                        {{ $paginator->links() }}
                    </div>
                @endif
            @else
                <div class="max-w-md mx-auto text-center py-16 px-6 rounded-2xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10">
                    <h2 class="text-lg font-bold text-zinc-950 dark:text-white">{{ __('No portfolios found') }}</h2>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                        {{ $search !== '' || $activeCategory ? __('Try clearing the search query or choosing another category.') : __('Published portfolio works will appear here soon.') }}
                    </p>
                    @if ($search !== '' || $activeCategory)
                        <a href="{{ route('tenant.portfolio.index') }}" class="mt-5 inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-500 transition-colors">
                            {{ __('Reset Filter') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
