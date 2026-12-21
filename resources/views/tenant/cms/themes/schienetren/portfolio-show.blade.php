@extends('tenant.cms.layouts.schienetren')

@section('title', $portfolio['title'] . ' — ' . ($store['brand_name'] ?? 'Schienetren'))
@section('meta_description', \Illuminate\Support\Str::limit($portfolio['summary'] ?: ($store['description'] ?? ''), 160))

@section('content')
    @php
        $mediaUrls = $portfolio['all_media_urls'] ?? [];
        $mainImage = $mediaUrls[0] ?? null;
    @endphp

    <article class="py-8 sm:py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-bold" style="color: var(--lp-muted);" aria-label="Breadcrumb">
                <a href="{{ route('tenant.home') }}" class="hover:underline">{{ __('Home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('tenant.portfolio.index') }}" class="hover:underline">{{ __('Portfolio') }}</a>
                @if ($portfolio['category_name'])
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('tenant.portfolio.index', ['category' => $portfolio['category_slug']]) }}" class="hover:underline">
                        {{ $portfolio['category_name'] }}
                    </a>
                @endif
            </nav>

            <header class="max-w-3xl space-y-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($portfolio['category_name'])
                        <a href="{{ route('tenant.portfolio.index', ['category' => $portfolio['category_slug']]) }}" class="lp-section-pill">
                            {{ $portfolio['category_name'] }}
                        </a>
                    @endif
                    @if ($portfolio['published_date'])
                        <time datetime="{{ $portfolio['published_iso'] }}" class="text-xs font-bold" style="color: var(--lp-muted);">
                            {{ $portfolio['published_date'] }}
                        </time>
                    @endif
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                    {{ $portfolio['title'] }}
                </h1>

                @if ($portfolio['summary'] !== '')
                    <p class="text-base sm:text-lg leading-relaxed" style="color: var(--lp-muted);">
                        {{ $portfolio['summary'] }}
                    </p>
                @endif
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8 space-y-6">
                    @if ($mainImage)
                        <div class="space-y-3">
                            <div class="lp-card relative overflow-hidden aspect-[16/10]" style="background-color: var(--lp-surface-muted);">
                                <img
                                    id="sch-portfolio-active-image"
                                    src="{{ $mainImage }}"
                                    alt="{{ $portfolio['title'] }}"
                                    fetchpriority="high"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                                <button
                                    type="button"
                                    id="sch-portfolio-open-lightbox"
                                    class="lp-btn-accent absolute bottom-3.5 right-3.5 inline-flex min-h-10 items-center gap-1.5 rounded-full px-4 text-xs font-extrabold cursor-pointer"
                                    aria-label="{{ __('View larger image') }}"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" />
                                    </svg>
                                    <span>{{ __('Zoom') }}</span>
                                </button>
                            </div>

                            @if (count($mediaUrls) > 1)
                                <div class="grid grid-cols-4 sm:grid-cols-6 gap-2.5" role="list" aria-label="{{ __('Gallery Photos') }}">
                                    @foreach ($mediaUrls as $idx => $mediaUrl)
                                        <button
                                            type="button"
                                            data-sch-gallery-thumb="{{ $mediaUrl }}"
                                            class="lp-card relative aspect-[16/10] overflow-hidden cursor-pointer transition-opacity {{ $idx === 0 ? 'ring-2 ring-[#B0FF14]' : 'opacity-70 hover:opacity-100' }}"
                                            aria-label="{{ __('Photo :number', ['number' => $idx + 1]) }}"
                                        >
                                            <img src="{{ $mediaUrl }}" alt="{{ $portfolio['title'] }} ({{ $idx + 1 }})" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="lp-card p-6 sm:p-8">
                        <div class="lp-prose text-sm sm:text-base">
                            {!! $portfolio['content_html'] !!}
                        </div>
                    </div>
                </div>

                <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
                    <div class="lp-card p-6 space-y-5">
                        <h2 class="text-lg font-extrabold tracking-tight">{{ __('Project Details') }}</h2>

                        <dl class="divide-y text-sm" style="border-color: var(--lp-border-soft);">
                            @if ($portfolio['client_name'])
                                <div class="py-3 flex items-start justify-between gap-4" style="border-color: var(--lp-border-soft);">
                                    <dt class="font-medium" style="color: var(--lp-muted);">{{ __('Client / Device') }}</dt>
                                    <dd class="font-extrabold text-right">{{ $portfolio['client_name'] }}</dd>
                                </div>
                            @endif

                            @if ($portfolio['category_name'])
                                <div class="py-3 flex items-start justify-between gap-4" style="border-color: var(--lp-border-soft);">
                                    <dt class="font-medium" style="color: var(--lp-muted);">{{ __('Category') }}</dt>
                                    <dd class="font-extrabold text-right">{{ $portfolio['category_name'] }}</dd>
                                </div>
                            @endif

                            @if ($portfolio['published_date'])
                                <div class="py-3 flex items-start justify-between gap-4" style="border-color: var(--lp-border-soft);">
                                    <dt class="font-medium" style="color: var(--lp-muted);">{{ __('Published') }}</dt>
                                    <dd class="font-extrabold text-right">{{ $portfolio['published_date'] }}</dd>
                                </div>
                            @endif
                        </dl>

                        @if (! empty($portfolio['tags']))
                            <div class="space-y-2">
                                <p class="text-xs font-extrabold uppercase tracking-wider" style="color: var(--lp-muted);">
                                    {{ __('Labels / Tech Stack') }}
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($portfolio['tags'] as $tag)
                                        <span class="rounded-full px-3 py-1 text-xs font-bold border" style="border-color: var(--lp-border-soft); background-color: var(--lp-surface-muted);">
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
                                    class="lp-btn-accent w-full inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-extrabold"
                                >
                                    <span>{{ __('Visit Project / Live Demo') }}</span>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M7 17 17 7M7 7h10v10" />
                                    </svg>
                                </a>
                            @endif

                            @if ($portfolio['whatsapp_url'])
                                <a
                                    href="{{ $portfolio['whatsapp_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="{{ $portfolio['project_url'] ? 'lp-btn-outline' : 'lp-btn-accent' }} w-full inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-extrabold"
                                >
                                    <span>{{ __('Consult Similar Project via WhatsApp') }}</span>
                                </a>
                            @endif

                            <a
                                href="{{ route('tenant.portfolio.index') }}"
                                class="lp-btn-outline w-full inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl px-4 text-xs font-bold"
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
        <section class="py-12 border-t" style="border-color: var(--lp-border-soft); background-color: var(--lp-bg-subtle);">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('Other Works') }}</h2>
                    <a href="{{ route('tenant.portfolio.index') }}" class="text-sm font-extrabold hover:underline" style="color: var(--lp-accent-ink);">
                        {{ __('View All') }} &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($relatedPortfolios as $related)
                        <article class="lp-card lp-card-interactive overflow-hidden flex flex-col justify-between">
                            <a href="{{ $related['url'] }}" class="block relative aspect-[16/10] overflow-hidden border-b" style="border-color: var(--lp-border-soft); background-color: var(--lp-surface-muted);">
                                @if ($related['thumbnail_url'])
                                    <img src="{{ $related['thumbnail_url'] }}" alt="{{ $related['title'] }}" class="h-full w-full object-cover transition-transform duration-300 hover:scale-105" loading="lazy" decoding="async">
                                @endif
                            </a>
                            <div class="p-4 space-y-1">
                                @if ($related['category_name'])
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider" style="color: var(--lp-accent-ink);">
                                        {{ $related['category_name'] }}
                                    </span>
                                @endif
                                <h3 class="text-sm sm:text-base font-extrabold line-clamp-2">
                                    <a href="{{ $related['url'] }}" class="hover:underline">{{ $related['title'] }}</a>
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
            id="sch-portfolio-lightbox"
            closedby="any"
            aria-labelledby="sch-portfolio-lightbox-title"
            class="m-auto max-w-5xl w-[calc(100%-1.5rem)] rounded-3xl bg-[#090C07] text-white p-3.5 sm:p-5 border-2 border-[#B0FF14]/45 shadow-2xl"
        >
            <div class="flex items-center justify-between gap-3 pb-3">
                <h1 id="sch-portfolio-lightbox-title" class="text-sm font-extrabold truncate text-zinc-100">{{ $portfolio['title'] }}</h1>
                <form method="dialog">
                    <button
                        type="submit"
                        autofocus
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#B0FF14] text-[#090C07] font-extrabold border border-[#0A0A0A] cursor-pointer"
                        aria-label="{{ __('Close') }}"
                    >
                        &times;
                    </button>
                </form>
            </div>
            <div class="relative flex items-center justify-center bg-black/70 rounded-2xl overflow-hidden max-h-[78vh]">
                <img id="sch-portfolio-lightbox-img" src="{{ $mainImage }}" alt="{{ $portfolio['title'] }}" class="max-h-[78vh] w-auto object-contain">
            </div>
        </dialog>
    @endif
@endsection

@push('scripts')
    @if (! empty($mediaUrls))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var activeImg = document.getElementById('sch-portfolio-active-image');
                var lightbox = document.getElementById('sch-portfolio-lightbox');
                var lightboxImg = document.getElementById('sch-portfolio-lightbox-img');
                var openBtn = document.getElementById('sch-portfolio-open-lightbox');
                var thumbs = document.querySelectorAll('[data-sch-gallery-thumb]');

                thumbs.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var url = btn.getAttribute('data-sch-gallery-thumb');
                        if (activeImg && url) activeImg.src = url;
                        if (lightboxImg && url) lightboxImg.src = url;

                        thumbs.forEach(function (t) {
                            var selected = t === btn;
                            t.classList.toggle('ring-2', selected);
                            t.classList.toggle('ring-[#B0FF14]', selected);
                            t.classList.toggle('opacity-70', !selected);
                        });
                    });
                });

                if (openBtn && lightbox && typeof lightbox.showModal === 'function') {
                    openBtn.addEventListener('click', function () {
                        if (lightboxImg && activeImg) lightboxImg.src = activeImg.src;
                        lightbox.showModal();
                    });

                    // Fallback light-dismiss pada browser yang belum mendukung atribut closedby="any"
                    if (!('closedBy' in HTMLDialogElement.prototype)) {
                        lightbox.addEventListener('click', function (event) {
                            if (event.target !== lightbox) return;
                            var rect = lightbox.getBoundingClientRect();
                            var inside = rect.top <= event.clientY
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
