@php
    $posts = \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::blogPosts($content);
    $post = $posts[1] ?? $posts[0] ?? null;
@endphp

@if ($post !== null)
    <section class="scroll-mt-16 border-b border-slate-100 bg-white px-4 py-12 sm:px-6 sm:py-16">
        <article class="mx-auto max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('From the blog') }}</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $post['title'] }}</h2>
            <p class="mt-2 text-xs text-slate-500">{{ $post['date'] ?? '' }} · {{ $post['category'] ?? '' }}</p>
            <div class="prose prose-slate mt-6 max-w-none text-sm leading-relaxed text-slate-600">
                <p class="whitespace-pre-line">{{ $post['body'] ?? $post['excerpt'] ?? '' }}</p>
            </div>
        </article>
    </section>
@endif