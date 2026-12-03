@php
    $section = is_array($structuredSection ?? null) && ($structuredSection['type'] ?? '') !== ''
        ? $structuredSection
        : (is_array($about ?? null) ? $about : []);

    $body = trim((string) data_get($section, 'body', ''));
    $tagline = trim((string) ($tagline ?? data_get($content, 'tagline', '')));
    $chunks = $body !== '' ? preg_split('/\n\s*\n/', $body, 2) : [];
    $mission = trim((string) ($chunks[0] ?? $tagline));
    $vision = trim((string) ($chunks[1] ?? __('Growing with our customers for the long term.')));
    $sectionImage = trim((string) data_get($section, 'image_url', ''));
    $sectionImageAlt = trim((string) data_get($section, 'image_alt', __('Mission and vision')));
@endphp

<section class="scroll-mt-16 border-b border-slate-100 bg-white px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl space-y-6 sm:space-y-8">
        @if ($sectionImage !== '')
            @include('appwebsitebuilder::partials.landing.section-inline-image', [
                'imageUrl' => $sectionImage,
                'imageAlt' => $sectionImageAlt,
                'aspectClass' => 'aspect-[21/9]',
                'wrapperClass' => '',
                'fallbackKey' => 'about',
            ])
        @endif

        <div class="lp-grid-2 grid items-stretch gap-5 sm:gap-6">
            <div class="lp-brand-card lp-card-copy flex h-full min-h-0 flex-col rounded-2xl border p-5 shadow-sm sm:p-6 md:p-8">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Mission') }}</p>
                <h2 class="mt-2 text-lg font-bold leading-snug text-slate-900 md:text-xl lg:text-2xl">{{ __('What we stand for') }}</h2>
                <p class="mt-3 flex-1 text-sm leading-relaxed text-slate-600">{{ $mission !== '' ? $mission : __('Deliver thoughtful work that helps people every day.') }}</p>
            </div>
            <div class="lp-brand-card lp-card-copy flex h-full min-h-0 flex-col rounded-2xl border p-5 shadow-sm sm:p-6 md:p-8">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Vision') }}</p>
                <h2 class="mt-2 text-lg font-bold leading-snug text-slate-900 md:text-xl lg:text-2xl">{{ __('Where we are headed') }}</h2>
                <p class="mt-3 flex-1 text-sm leading-relaxed text-slate-600">{{ $vision }}</p>
            </div>
        </div>
    </div>
</section>