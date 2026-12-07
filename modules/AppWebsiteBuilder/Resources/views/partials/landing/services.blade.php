@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;
    use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || ($structuredSection['items'] ?? []) !== []
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $services = array_replace(is_array($services ?? null) ? $services : [], $structuredSection);
    }
    $promptServicesLayout = (bool) ($isPromptSite ?? false);
    $designPhase3Services = (bool) ($designPhase3 ?? false);
    $servicesStyle = $promptServicesLayout
        ? WebsiteCompositionRender::effectiveServicesLayout(
            is_array($layout ?? null) ? $layout : [],
            $designPhase3Services,
        )
        : (string) ($layout['services'] ?? 'image-cards');
    $servicesSubpage = ($isSubpage ?? false)
        && ($currentPage ?? '') === WebsiteWizardPagePlan::PAGE_SERVICES;
    $servicesSectionImage = trim((string) data_get($services, 'image_url', ''));
    $servicesSectionImageAlt = trim((string) data_get($services, 'image_alt', data_get($services, 'headline', __('Our services'))));
    $servicesItemHasImage = collect((array) data_get($services, 'items', []))
        ->contains(fn ($item) => is_array($item) && trim((string) ($item['image_url'] ?? '')) !== '');
    $showServicesSectionImage = $servicesSectionImage !== ''
        && (
            $promptServicesLayout
            || in_array($servicesStyle, ['feature-list', 'icon-row', 'menu-rows', 'zigzag-rows', 'editorial-rows'], true)
            || ($servicesItemHasImage === false && in_array($servicesStyle, ['image-cards', 'product-grid'], true))
        );

    $servicesLayoutPartial = match (true) {
        $servicesStyle === 'numbered-steps' && $promptServicesLayout => 'numbered-steps',
        $servicesStyle === 'bento' && $promptServicesLayout => 'bento',
        $servicesStyle === 'feature-list' && $promptServicesLayout => 'feature-list-prompt',
        $servicesStyle === 'icon-row' && $promptServicesLayout => 'icon-row-prompt',
        $servicesStyle === 'zigzag-rows' && $promptServicesLayout => 'zigzag-rows',
        $servicesStyle === 'editorial-rows' && $promptServicesLayout => 'editorial-rows',
        in_array($servicesStyle, ['feature-list', 'icon-row'], true) && ! $promptServicesLayout => 'legacy-square-grid',
        $servicesStyle === 'menu-rows' => 'menu-rows',
        $servicesStyle === 'product-grid' => 'product-grid',
        default => 'image-cards',
    };
@endphp

<section id="services" @class([
    'lp-services-section scroll-mt-16 px-4 py-12 sm:px-6 sm:py-16',
    'lp-services-layout-'.$servicesStyle => $promptServicesLayout,
    'lp-cq-container' => $promptServicesLayout && $servicesStyle === 'bento',
    $sectionBackgroundClasses ?? '',
])>
    <div class="mx-auto max-w-5xl">
        @unless ($servicesSubpage)
            <p class="lp-section-eyebrow text-xs font-bold uppercase tracking-widest text-slate-500 @if($servicesStyle !== 'menu-rows') text-center @endif">
                {{ __('Services we provide') }}
            </p>
            <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl @if($servicesStyle !== 'menu-rows') text-center @endif">
                {{ data_get($services, 'headline', __('Our services')) }}
            </h2>
        @endunless

        @if ($showServicesSectionImage)
            @include('appwebsitebuilder::partials.landing.section-inline-image', [
                'imageUrl' => $servicesSectionImage,
                'imageAlt' => $servicesSectionImageAlt,
                'aspectClass' => 'aspect-[21/9]',
                'wrapperClass' => 'mt-8',
                'fallbackKey' => 'service',
            ])
        @endif

        @include('appwebsitebuilder::partials.landing.services.layouts.'.$servicesLayoutPartial)
    </div>
</section>