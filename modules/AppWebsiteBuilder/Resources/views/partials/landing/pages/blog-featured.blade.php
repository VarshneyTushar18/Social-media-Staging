@php
    $posts = \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::blogPosts($content);
    $featured = $posts[0] ?? null;
@endphp

@if ($featured !== null)
    <section class="scroll-mt-16 border-b border-slate-100 bg-white px-4 py-12 sm:px-6 sm:py-16">
        <div class="mx-auto max-w-5xl">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Featured post') }}</p>
            <article class="lp-brand-card mt-4 overflow-hidden rounded-2xl border shadow-sm">
                <div class="p-6 sm:p-8">
                    <span class="text-xs font-semibold uppercase tracking-wide" style="color: {{ $brand }};">{{ $featured['category'] ?? __('Article') }}</span>
                    <h2 class="mt-2 text-xl font-bold text-slate-900 sm:text-2xl">{{ $featured['title'] }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $featured['excerpt'] ?? '' }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $featured['date'] ?? '' }}</p>
                </div>
            </article>
        </div>
    </section>
@endif