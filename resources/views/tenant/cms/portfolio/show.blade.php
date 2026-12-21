@extends('tenant.cms.layouts.default')

@section('title', $portfolio['title'] . ' — ' . $store['brand_name'])
@section('meta_description', \Illuminate\Support\Str::limit($portfolio['summary'] ?: $store['description'], 160))

@section('content')
    @php
        $mediaUrls = $portfolio['all_media_urls'] ?? [];
        $mainImage = $mediaUrls[0] ?? null;
    @endphp

    <article class="py-10 sm:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-zinc-500 dark:text-zinc-400" aria-label="Breadcrumb">
                <a href="{{ route('tenant.home') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">{{ __('Home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('tenant.portfolio.index') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">{{ __('Portfolio') }}</a>
                @if ($portfolio['category_name'])
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('tenant.portfolio.index', ['category' => $portfolio['category_slug']]) }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                        {{ $portfolio['category_name'] }}
                    </a>
                @endif
            </nav>

            <div class="mt-5 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($portfolio['category_name'])
                        <a
                            href="{{ route('tenant.portfolio.index', ['category' => $portfolio['category_slug']]) }}"
                            class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30"
                        >
                            {{ $portfolio['category_name'] }}
                        </a>
                    @endif
                    @if ($portfolio['published_date'])
                        <time datetime="{{ $portfolio['published_iso'] }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                            {{ $portfolio['published_date'] }}
                        </time>
                    @endif
                </div>

                <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-950 dark:text-white">
                    {{ $portfolio['title'] }}
                </h1>

                @if ($portfolio['summary'] !== '')
                    <p class="mt-3 text-base sm:text-lg text-zinc-600 dark:text-zinc-300 leading-relaxed">
                        {{ $portfolio['summary'] }}
                    </p>
                @endif
            </div>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                <div class="lg:col-span-8 space-y-6">
                    @if ($mainImage)
                        <div class="space-y-3">
                            <div class="relative rounded-2xl overflow-hidden bg-zinc-100 dark:bg-zinc-900 ring-1 ring-zinc-950/10 dark:ring-white/10 aspect-[16/10]">
                                <img
                                    id="portfolio-active-image"
                                    src="{{ $mainImage }}"
                                    alt="{{ $portfolio['title'] }}"
                                    fetchpriority="high"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                                <button
                                    type="button"
                                    id="portfolio-open-lightbox"
                                    class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-lg bg-zinc-950/80 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-xs hover:bg-zinc-950 transition-colors cursor-pointer"
                                    aria-label="{{ __('View larger image') }}"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                                    </svg>
                                    {{ __('Zoom') }}
                                </button>
                            </div>

                            @if (count($mediaUrls) > 1)
                                <div class="grid grid-cols-4 sm:grid-cols-6 gap-2.5" role="list" aria-label="{{ __('Gallery Photos') }}">
                                    @foreach ($mediaUrls as $idx => $mediaUrl)
                                        <button
                                            type="button"
                                            data-gallery-thumb="{{ $mediaUrl }}"
                                            data-gallery-index="{{ $idx }}"
                                            class="relative aspect-[16/10] rounded-xl overflow-hidden bg-zinc-100 dark:bg-zinc-800 ring-2 transition-all cursor-pointer {{ $idx === 0 ? 'ring-primary-600 dark:ring-primary-400' : 'ring-transparent opacity-75 hover:opacity-100' }}"
                                            aria-label="{{ __('Photo :number', ['number' => $idx + 1]) }}"
                                        >
                                            <img src="{{ $mediaUrl }}" alt="{{ $portfolio['title'] }} ({{ $idx + 1 }})" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="rounded-2xl bg-white dark:bg-zinc-900 p-6 sm:p-8 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs">
                        <div class="cms-prose text-sm sm:text-base text-zinc-700 dark:text-zinc-200">
                            {!! $portfolio['content_html'] !!}
                        </div>
                    </div>
                </div>

                <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
                    <div class="rounded-2xl bg-white dark:bg-zinc-900 p-6 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs space-y-5">
                        <h2 class="text-base font-bold text-zinc-950 dark:text-white">{{ __('Project Details') }}</h2>

                        <dl class="divide-y divide-zinc-200 dark:divide-white/10 text-sm">
                            @if ($portfolio['client_name'])
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Client / Device') }}</dt>
                                    <dd class="font-semibold text-right text-zinc-950 dark:text-white">{{ $portfolio['client_name'] }}</dd>
                                </div>
                            @endif

                            @if ($portfolio['category_name'])
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Category') }}</dt>
                                    <dd class="font-semibold text-right text-zinc-950 dark:text-white">{{ $portfolio['category_name'] }}</dd>
                                </div>
                            @endif

                            @if ($portfolio['published_date'])
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Published') }}</dt>
                                    <dd class="font-semibold text-right text-zinc-950 dark:text-white">{{ $portfolio['published_date'] }}</dd>
                                </div>
                            @endif
                        </dl>

                        @if (! empty($portfolio['tags']))
                            <div class="space-y-2">
                                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ __('Labels / Tech Stack') }}</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($portfolio['tags'] as $tag)
                                        <span class="inline-flex items-center rounded-md bg-zinc-100 dark:bg-white/10 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:text-zinc-200">
                                            {{ $tag }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="pt-2 flex flex-col gap-2.5">
                            @if ($portfolio['project_url'])
                                <a
                                    href="{{ $portfolio['project_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 transition-colors"
                                >
                                    <span>{{ __('Visit Project / Live Demo') }}</span>
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                    </svg>
                                </a>
                            @endif

                            @if ($portfolio['whatsapp_url'])
                                <a
                                    href="{{ $portfolio['whatsapp_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-emerald-500 transition-colors"
                                >
                                    <span>{{ __('Consult Similar Project via WhatsApp') }}</span>
                                </a>
                            @endif

                            <a
                                href="{{ route('tenant.portfolio.index') }}"
                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-zinc-100 dark:bg-white/5 px-4 py-2.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200 hover:bg-zinc-200/70 dark:hover:bg-white/10 transition-colors"
                            >
                                &larr; {{ __('Back to All Portfolios') }}
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </article>

    @if (! empty($relatedPortfolios))
        <section class="py-14 border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900/40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-xl sm:text-2xl font-bold text-zinc-950 dark:text-white">{{ __('Other Works') }}</h2>
                    <a href="{{ route('tenant.portfolio.index') }}" class="text-sm font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                        {{ __('View All') }} &rarr;
                    </a>
                </div>

                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($relatedPortfolios as $related)
                        <article class="group flex flex-col justify-between rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs overflow-hidden">
                            <a href="{{ $related['url'] }}" class="block relative aspect-[16/10] bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                                @if ($related['thumbnail_url'])
                                    <img src="{{ $related['thumbnail_url'] }}" alt="{{ $related['title'] }}" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" decoding="async">
                                @endif
                            </a>
                            <div class="p-4">
                                @if ($related['category_name'])
                                    <span class="text-[11px] font-semibold text-primary-600 dark:text-primary-400">{{ $related['category_name'] }}</span>
                                @endif
                                <h3 class="mt-1 text-sm font-bold text-zinc-950 dark:text-white line-clamp-2">
                                    <a href="{{ $related['url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">{{ $related['title'] }}</a>
                                </h3>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (! empty($mediaUrls))
        <dialog
            id="portfolio-lightbox"
            closedby="any"
            aria-labelledby="portfolio-lightbox-title"
            class="m-auto max-w-5xl w-[calc(100%-1.5rem)] rounded-2xl bg-zinc-950 text-white p-3 sm:p-4 ring-1 ring-white/15 shadow-2xl"
        >
            <div class="flex items-center justify-between gap-3 pb-3">
                <h1 id="portfolio-lightbox-title" class="text-sm font-semibold truncate text-zinc-200">{{ $portfolio['title'] }}</h1>
                <form method="dialog">
                    <button
                        type="submit"
                        autofocus
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-white/20 cursor-pointer"
                        aria-label="{{ __('Close') }}"
                    >
                        &times;
                    </button>
                </form>
            </div>
            <div class="relative flex items-center justify-center bg-black/60 rounded-xl overflow-hidden max-h-[78vh]">
                <img id="portfolio-lightbox-img" src="{{ $mainImage }}" alt="{{ $portfolio['title'] }}" class="max-h-[78vh] w-auto object-contain">
            </div>
        </dialog>
    @endif
@endsection

@push('scripts')
    @if (! empty($mediaUrls))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const activeImg = document.getElementById('portfolio-active-image');
                const lightbox = document.getElementById('portfolio-lightbox');
                const lightboxImg = document.getElementById('portfolio-lightbox-img');
                const openBtn = document.getElementById('portfolio-open-lightbox');
                const thumbs = document.querySelectorAll('[data-gallery-thumb]');
                const activeClasses = ['ring-primary-600', 'dark:ring-primary-400'];
                const inactiveClasses = ['ring-transparent', 'opacity-75'];

                thumbs.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const url = btn.dataset.galleryThumb;
                        if (activeImg && url) activeImg.src = url;
                        if (lightboxImg && url) lightboxImg.src = url;

                        thumbs.forEach((t) => {
                            const selected = t === btn;
                            t.classList.remove(...(selected ? inactiveClasses : activeClasses));
                            t.classList.add(...(selected ? activeClasses : inactiveClasses));
                        });
                    });
                });

                if (openBtn && lightbox && typeof lightbox.showModal === 'function') {
                    openBtn.addEventListener('click', () => {
                        if (lightboxImg && activeImg) lightboxImg.src = activeImg.src;
                        lightbox.showModal();
                    });

                    // Fallback light-dismiss pada browser yang belum mendukung atribut closedby="any"
                    if (!('closedBy' in HTMLDialogElement.prototype)) {
                        lightbox.addEventListener('click', (event) => {
                            if (event.target !== lightbox) return;
                            const rect = lightbox.getBoundingClientRect();
                            const inside = rect.top <= event.clientY
                                && event.clientY <= rect.top + rect.height
                                && rect.left <= event.clientX
                                && event.clientX <= rect.left + rect.width;
                            if (!inside) lightbox.close();
                        });
                    }
                }
            });
        </script>
    @endif
@endpush
