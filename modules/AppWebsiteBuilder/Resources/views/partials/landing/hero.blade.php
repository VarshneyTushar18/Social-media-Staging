@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;

    $heroStyle = isset($heroComposition)
        ? (string) $heroComposition
        : WebsiteCompositionRender::effectiveHeroStructure(
            is_array($content ?? null) ? $content : [],
            is_array($layout ?? null) ? $layout : [],
        );

    $heroSkin = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($visualSkin ?? ($layout['skin'] ?? 'modern'))));
    $heroUsesDefaultOverlay = $heroSkin === '' || $heroSkin === 'modern';

    $heroBodyPartial = match ($heroStyle) {
        'banner' => 'banner',
        'center' => 'center',
        'overlap' => 'overlap',
        'fullscreen-overlay' => 'fullscreen-overlay',
        'split-asymmetric' => 'split-asymmetric',
        'split' => 'split',
        default => 'split',
    };
@endphp

<section id="home" @class([
    'relative isolate overflow-hidden lp-brand-band text-white',
    'lp-hero-has-bg',
    'lp-hero-fullscreen' => $heroStyle === 'fullscreen-overlay',
    'lp-hero-asymmetric-shell' => $heroStyle === 'split-asymmetric',
    'lp-hero-style-' . $heroStyle => $heroBackgroundImage !== '' || $heroStyle === 'fullscreen-overlay',
])>
    @include('appwebsitebuilder::partials.landing.heroes._media')

    @include('appwebsitebuilder::partials.landing.heroes.'.$heroBodyPartial)
</section>