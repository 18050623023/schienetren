@extends('tenant.cms.layouts.schienetren')

@section('title', __('Portfolio') . ' — ' . ($store['brand_name'] ?? 'Schienetren'))
@section('meta_description', __('Explore recent projects, works, and documented case studies by :brand.', ['brand' => $store['brand_name'] ?? 'Schienetren']))

@section('content')
    @php
        $brandName = $store['brand_name'] ?? 'Schienetren';
        $brandInitials = strtoupper(\Illuminate\Support\Str::substr($brandName, 0, 2));
        $activeCategory = $portfolioIndex['active_category'] ?? null;
        $search = $portfolioIndex['search'] ?? '';
        $categories = $portfolioIndex['categories'] ?? [];
        $items = $portfolioIndex['items'] ?? [];
        $paginator = $portfolioIndex['paginator'] ?? null;
        $totalPublished = (int) ($portfolioIndex['total_published_count'] ?? 0);
    @endphp

    <section class="py-8 sm:py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-8">
            <nav class="flex items-center gap-2 text-xs font-bold" style="color: var(--lp-muted);" aria-label="Breadcrumb">
                <a href="{{ route('tenant.home') }}" class="hover:underline">{{ __('Home') }}</a>
                <span aria-hidden="true">/</span>
                <span style="color: var(--lp-text);">{{ __('Portfolio') }}</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <span class="lp-section-pill">{{ __('Our Portfolio') }}</span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight">
                        {{ $activeCategory ? $activeCategory['name'] : __('Featured Works & Case Studies') }}
                    </h1>
                    <p class="text-sm sm:text-base leading-relaxed" style="color: var(--lp-muted);">
                        {{ __('Explore recent projects and documented work completed by :brand.', ['brand' => $brandName]) }}
                    </p>
                </div>

                <form method="GET" action="{{ route('tenant.portfolio.index') }}" class="w-full lg:w-80">
                    @if ($activeCategory)
                        <input type="hidden" name="category" value="{{ $activeCategory['slug'] }}">
                    @endif
                    <label for="sch-portfolio-search" class="sr-only">{{ __('Search portfolios') }}</label>
                    <div class="relative flex items-center">
                        <input
                            type="search"
                            id="sch-portfolio-search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Search projects or clients...') }}"
                            class="lp-card w-full rounded-full py-3 pl-5 pr-12 text-sm font-medium focus:outline-none"
                        >
                        <button
                            type="submit"
                            class="absolute right-2 inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#B0FF14] text-[#090C07] border border-[#0A0A0A] cursor-pointer"
                            aria-label="{{ __('Search') }}"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            @if (! empty($categories))
                <div class="flex flex-wrap items-center gap-2.5" aria-label="{{ __('Filter Portfolio Categories') }}">
                    <a
                        href="{{ route('tenant.portfolio.index', array_filter(['q' => $search ?: null])) }}"
                        class="{{ ! $activeCategory ? 'lp-btn-accent font-extrabold' : 'lp-btn-outline font-bold' }} inline-flex min-h-10 items-center rounded-full px-4 py-2 text-xs"
                    >
                        {{ __('All') }} ({{ $totalPublished }})
                    </a>
                    @foreach ($categories as $cat)
                        @php $isCurrentCat = $activeCategory && $activeCategory['slug'] === $cat['slug']; @endphp
                        <a
                            href="{{ route('tenant.portfolio.index', array_filter(['category' => $cat['slug'], 'q' => $search ?: null])) }}"
                            class="{{ $isCurrentCat ? 'lp-btn-accent font-extrabold' : 'lp-btn-outline font-bold' }} inline-flex min-h-10 items-center rounded-full px-4 py-2 text-xs"
                        >
                            {{ $cat['name'] }} ({{ $cat['count'] }})
                        </a>
                    @endforeach
                </div>
            @endif

            @if (! empty($items))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 pt-2">
                    @foreach ($items as $index => $work)
                        <article class="lp-card lp-card-interactive overflow-hidden flex flex-col justify-between">
                            <div>
                                <a href="{{ $work['url'] }}" class="block relative aspect-[16/10] overflow-hidden border-b" style="border-color: var(--lp-border-soft); background-color: var(--lp-surface-muted);">
                                    @if ($work['thumbnail_url'])
                                        <img
                                            src="{{ $work['thumbnail_url'] }}"
                                            alt="{{ $work['title'] }}"
                                            class="h-full w-full object-cover transition-transform duration-300 hover:scale-105"
                                            @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                            decoding="async"
                                        >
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

                                    <h2 class="text-base sm:text-lg font-extrabold leading-snug line-clamp-2">
                                        <a href="{{ $work['url'] }}" class="hover:underline">
                                            {{ $work['title'] }}
                                        </a>
                                    </h2>

                                    @if ($work['summary'] !== '')
                                        <p class="text-sm leading-relaxed line-clamp-2" style="color: var(--lp-muted);">
                                            {{ $work['summary'] }}
                                        </p>
                                    @endif

                                    @if (! empty($work['tags']))
                                        <div class="pt-1 flex flex-wrap gap-1.5">
                                            @foreach (array_slice($work['tags'], 0, 4) as $tag)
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
                                    <span>{{ __('View Case Study') }}</span>
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12h14M13 6l6 6-6 6" />
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($paginator && $paginator->hasPages())
                    <div class="pt-6">
                        {{ $paginator->links() }}
                    </div>
                @endif
            @else
                <div class="lp-card max-w-lg mx-auto text-center p-10 space-y-3">
                    <h2 class="text-xl font-extrabold">{{ __('No portfolios found') }}</h2>
                    <p class="text-sm" style="color: var(--lp-muted);">
                        {{ $search !== '' || $activeCategory ? __('Try clearing the search query or choosing another category.') : __('Published portfolio works will appear here soon.') }}
                    </p>
                    @if ($search !== '' || $activeCategory)
                        <div class="pt-2">
                            <a href="{{ route('tenant.portfolio.index') }}" class="lp-btn-accent inline-flex min-h-10 items-center justify-center rounded-full px-5 text-xs font-extrabold">
                                {{ __('Reset Filter') }}
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
