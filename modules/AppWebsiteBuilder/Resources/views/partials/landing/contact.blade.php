@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;

    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || ($structuredSection['body'] ?? '') !== ''
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $contact = array_replace(is_array($contact ?? null) ? $contact : [], $structuredSection);
    }
    $promptContactLayout = (bool) ($isPromptSite ?? false);
    $contactStyle = $promptContactLayout
        ? WebsiteCompositionRender::effectiveContactLayout(is_array($layout ?? null) ? $layout : [])
        : (string) ($layout['contact'] ?? 'gradient');
    $contactHeadline = (string) data_get($contact, 'headline', '');
    $contactBody = (string) data_get($contact, 'body', '');
    $contactImage = (string) data_get($contact, 'image_url', '');
    $sectionLayout = (string) ($sectionLayout ?? 'standalone');
    $isSplitColumn = $sectionLayout === 'split-column';

    if ($contactHeadline === '') {
        $contactHeadline = __('Get in touch');
    }

    if ($contactBody === '') {
        $contactBody = __('We would love to hear from you. Reach out anytime.');
    }

    $contactCtaHref = $contactPageHref ?? '#contact';

    $contactLayoutPartial = match ($contactStyle) {
        'light-split' => 'light-split',
        'minimal-bar' => 'minimal-bar',
        'split-immersive' => 'split-immersive',
        'editorial-contact' => 'editorial-contact',
        default => 'gradient',
    };
@endphp

@if (! $isSplitColumn)
<section id="contact" @class([
    'scroll-mt-16 border-y px-4 py-12 sm:px-6 sm:py-16',
    'lp-contact-section' => ($sectionBackgroundClasses ?? '') === '',
    'lp-contact-layout-'.$contactStyle => $promptContactLayout,
    $sectionBackgroundClasses ?? '',
])>
@endif
    @include('appwebsitebuilder::partials.landing.contact.layouts.'.$contactLayoutPartial)
@if (! $isSplitColumn)
</section>
@endif