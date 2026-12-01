@php
    $posts = \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::blogPosts($content);
    $archive = count($posts) > 3 ? array_slice($posts, 3) : [];
@endphp

@if ($archive !== [])
    <section class="lp-brand-section scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-16">
        <div class="mx-auto max-w-5xl">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Archive') }}</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('More to read') }}</h2>
            <ul class="mt-8 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
                @foreach ($archive as $post)
                    <li class="flex flex-col gap-2 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:gap-6 sm:px-6">
                        <div class="min-w-0">
                            @if (($post['category'] ?? '') !== '')
                                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $post['category'] }}</span>
                            @endif
                            <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $post['title'] }}</h3>
                            @if (($post['excerpt'] ?? '') !== '')
                                <p class="mt-2 text-sm text-slate-600">{{ $post['excerpt'] }}</p>
                            @endif
                        </div>
                        <p class="shrink-0 text-xs text-slate-500 sm:pt-1">{{ $post['date'] ?? '' }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif