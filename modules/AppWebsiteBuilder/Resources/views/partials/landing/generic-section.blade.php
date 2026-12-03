@php
    $section = is_array($structuredSection ?? null) ? $structuredSection : [];
    $headline = trim((string) data_get($section, 'headline', ''));
    $subheadline = trim((string) data_get($section, 'subheadline', data_get($section, 'body', '')));
    $body = trim((string) data_get($section, 'body', ''));
    $cta = trim((string) data_get($section, 'cta_text', ''));
    $label = trim((string) data_get($section, 'section_name', ''));
    if ($label === '') {
        $label = trim((string) data_get($section, 'generic_kind', data_get($section, 'type', __('Section'))));
    }
    $sectionImage = trim((string) data_get($section, 'image_url', ''));
    $sectionImageAlt = trim((string) data_get($section, 'image_alt', $headline !== '' ? $headline : $label));

    $genericStyle = 'media-left';
    if ($isPromptSite ?? false) {
        $fromLayout = strtolower(trim((string) data_get($layout ?? [], 'generic_section', '')));
        $allowed = ['stack', 'media-left', 'media-right', 'full-bleed'];
        if ($fromLayout !== '' && in_array($fromLayout, $allowed, true)) {
            $genericStyle = $fromLayout;
        }
    }

    $hasImage = $sectionImage !== '';
    $useSideBySide = $hasImage && in_array($genericStyle, ['media-left', 'media-right'], true);
    $isFullBleed = $hasImage && $genericStyle === 'full-bleed';
    $imageFirstInStack = $genericStyle === 'stack' && $hasImage;
@endphp

<section @class([
    'lp-generic-section scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-16',
    'lp-generic-layout-'.$genericStyle => ($isPromptSite ?? false),
    'lp-generic-layout-media-left' => ($isPromptSite ?? false) && $genericStyle === 'media-left',
    'lp-generic-layout-media-right' => ($isPromptSite ?? false) && $genericStyle === 'media-right',
    'lp-brand-section' => ! ($isPromptSite ?? false),
    'border-slate-100 bg-white' => ! ($isPromptSite ?? false),
    $sectionBackgroundClasses ?? '',
]) @if(filled($section['type'] ?? null)) id="{{ $section['type'] }}" @endif>
    <div @class([
        'mx-auto max-w-5xl',
        'lp-grid-2 lp-generic-sidebyside grid items-start gap-8' => $useSideBySide && ($isPromptSite ?? false),
        'lp-grid-2 grid items-start gap-8 lg:gap-10' => $useSideBySide && ! ($isPromptSite ?? false),
        'space-y-8' => ! $useSideBySide,
    ])>
        @if ($isFullBleed)
            <div class="lp-generic-bleed-media w-full overflow-hidden">
                @include('appwebsitebuilder::partials.landing.section-inline-image', [
                    'imageUrl' => $sectionImage,
                    'imageAlt' => $sectionImageAlt,
                    'aspectClass' => 'aspect-[21/9] sm:aspect-[2.4/1]',
                    'wrapperClass' => '',
                    'imgClass' => 'h-full w-full object-cover object-center',
                    'fallbackKey' => 'about',
                ])
            </div>
        @endif

        @if ($imageFirstInStack)
            <div class="w-full max-w-3xl">
                @include('appwebsitebuilder::partials.landing.section-inline-image', [
                    'imageUrl' => $sectionImage,
                    'imageAlt' => $sectionImageAlt,
                    'aspectClass' => 'aspect-[16/10]',
                    'wrapperClass' => '',
                    'imgClass' => 'h-full w-full rounded-2xl shadow-lg object-cover object-center',
                    'fallbackKey' => 'about',
                ])
            </div>
        @endif

        @if ($useSideBySide)
            @if ($isPromptSite ?? false)
                <div class="lp-generic-copy min-w-0 space-y-4">
            @else
                @php
                    $copyOrder = $genericStyle === 'media-right' ? 'lg:order-1' : 'lg:order-2';
                @endphp
                <div @class(['min-w-0 space-y-4', $copyOrder])>
            @endif
        @else
            <div class="min-w-0 space-y-4">
        @endif
        @if ($label !== '')
            <p @class([
                'text-xs font-bold uppercase tracking-widest',
                'lp-section-eyebrow' => ($isPromptSite ?? false),
                'text-slate-500' => ! ($isPromptSite ?? false),
            ])>{{ $label }}</p>
        @endif
        @if ($headline !== '')
            <h2 @class([
                'text-2xl font-bold tracking-tight sm:text-3xl',
                'lp-generic-heading' => ($isPromptSite ?? false),
                'text-slate-900' => ! ($isPromptSite ?? false),
            ])>{{ $headline }}</h2>
        @endif
        @if ($subheadline !== '' && $subheadline !== $body)
            <p @class([
                'max-w-3xl text-sm leading-relaxed sm:text-base',
                'lp-generic-body' => ($isPromptSite ?? false),
                'text-slate-600' => ! ($isPromptSite ?? false),
            ])>{{ $subheadline }}</p>
        @endif
        @if ($body !== '' && $body !== $subheadline)
            <p @class([
                'max-w-3xl text-sm leading-relaxed sm:text-base',
                'lp-generic-body' => ($isPromptSite ?? false),
                'text-slate-600' => ! ($isPromptSite ?? false),
            ])>{{ $body }}</p>
        @endif
        @if ($cta !== '')
            <div class="pt-2">
                <a
                    href="#contact"
                    class="lp-cta lp-btn-primary inline-flex items-center justify-center px-5 py-2.5 text-sm font-semibold shadow-sm"
                >{{ $cta }}</a>
            </div>
        @endif
        </div>

        @if ($useSideBySide)
            @if ($isPromptSite ?? false)
                <div class="lp-generic-media min-w-0">
            @else
                @php
                    $mediaOrder = $genericStyle === 'media-right' ? 'lg:order-2' : 'lg:order-1';
                @endphp
                <div @class(['min-w-0', $mediaOrder])>
            @endif
                @include('appwebsitebuilder::partials.landing.section-inline-image', [
                    'imageUrl' => $sectionImage,
                    'imageAlt' => $sectionImageAlt,
                    'aspectClass' => ($isPromptSite ?? false) ? 'aspect-[4/3]' : 'aspect-[4/3] sm:aspect-[3/4] lg:aspect-[4/3]',
                    'wrapperClass' => ($isPromptSite ?? false) ? '' : 'lg:sticky lg:top-24',
                    'imgClass' => 'h-full w-full rounded-2xl shadow-lg object-cover object-center',
                    'fallbackKey' => 'about',
                ])
            </div>
        @elseif ($hasImage && $genericStyle === 'stack' && ! $imageFirstInStack)
            <div class="w-full max-w-3xl">
                @include('appwebsitebuilder::partials.landing.section-inline-image', [
                    'imageUrl' => $sectionImage,
                    'imageAlt' => $sectionImageAlt,
                    'aspectClass' => 'aspect-[16/10]',
                    'wrapperClass' => '',
                    'imgClass' => 'h-full w-full rounded-2xl shadow-lg object-cover object-center',
                    'fallbackKey' => 'about',
                ])
            </div>
        @endif
    </div>
</section>