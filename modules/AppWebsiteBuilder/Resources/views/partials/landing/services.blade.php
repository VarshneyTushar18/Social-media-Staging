@php
    use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || ($structuredSection['items'] ?? []) !== []
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $services = array_replace(is_array($services ?? null) ? $services : [], $structuredSection);
    }
    $servicesStyle = (string) ($layout['services'] ?? 'image-cards');
    $promptServicesLayout = ($isPromptSite ?? false);
    $servicesSubpage = ($isSubpage ?? false)
        && ($currentPage ?? '') === WebsiteWizardPagePlan::PAGE_SERVICES;
    $servicesSectionImage = trim((string) data_get($services, 'image_url', ''));
    $servicesSectionImageAlt = trim((string) data_get($services, 'image_alt', data_get($services, 'headline', __('Our services'))));
    $servicesItemHasImage = collect((array) data_get($services, 'items', []))
        ->contains(fn ($item) => is_array($item) && trim((string) ($item['image_url'] ?? '')) !== '');
    $showServicesSectionImage = $servicesSectionImage !== ''
        && (
            $promptServicesLayout
            || in_array($servicesStyle, ['feature-list', 'icon-row', 'menu-rows'], true)
            || ($servicesItemHasImage === false && in_array($servicesStyle, ['image-cards', 'product-grid'], true))
        );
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

        @if ($servicesStyle === 'numbered-steps' && $promptServicesLayout)
            <ol class="mx-auto mt-8 max-w-3xl space-y-6" role="list">
                @foreach ((array) data_get($services, 'items', []) as $index => $item)
                    <li class="lp-brand-card lp-process-step flex gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:gap-6 sm:p-6">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white" style="background: {{ $brand }};">{{ $index + 1 }}</span>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">{{ data_get($item, 'description', '') }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @elseif ($servicesStyle === 'bento' && $promptServicesLayout)
            <ul class="lp-services-bento lp-cq-container mx-auto mt-8 max-w-5xl" role="list">
                @foreach ((array) data_get($services, 'items', []) as $index => $item)
                    @php
                        $itemImage = trim((string) data_get($item, 'image_url', ''));
                        $wide = $index === 0 && count((array) data_get($services, 'items', [])) >= 3;
                    @endphp
                    <li @class([
                        'lp-service-bento-tile lp-brand-card flex min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm',
                        'lp-service-bento-tile--wide' => $wide,
                    ])>
                        @if ($itemImage !== '')
                            <img src="{{ $itemImage }}" alt="" class="aspect-[16/10] w-full object-cover" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()" />
                        @endif
                        <div class="flex flex-1 flex-col p-4 sm:p-5">
                            <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ data_get($item, 'title', '') }}</h3>
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'description', '') }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @elseif ($servicesStyle === 'feature-list' && $promptServicesLayout)
            <ul class="mx-auto mt-8 max-w-4xl divide-y divide-slate-200" role="list">
                @foreach ((array) data_get($services, 'items', []) as $index => $item)
                    @php
                        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', '')));
                        $itemImage = trim((string) data_get($item, 'image_url', ''));
                        $reverse = ($index % 2) === 1;
                    @endphp
                    <li @class([
                        'lp-service-feature-row lp-cq-split grid gap-6 py-8 sm:gap-8',
                        'border-t border-slate-200 first:border-t-0' => true,
                        'lp-service-feature-row--has-media' => $itemImage !== '',
                        'lp-service-feature-row--reverse' => $reverse && $itemImage !== '',
                    ])>
                        <div class="lp-service-feature-copy min-w-0 space-y-3">
                            <div class="flex items-start gap-4">
                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-bold text-white shadow-sm" style="background: {{ $brand }};">
                                    @if ($icon !== '')
                                        <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-lg font-semibold text-slate-900 sm:text-xl">{{ data_get($item, 'title', '') }}</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">{{ data_get($item, 'description', '') }}</p>
                                </div>
                            </div>
                        </div>
                        @if ($itemImage !== '')
                            <div class="lp-service-feature-media min-w-0">
                                <img
                                    src="{{ $itemImage }}"
                                    alt=""
                                    class="aspect-[4/3] w-full rounded-2xl object-cover object-center shadow-md"
                                    loading="lazy"
                                    referrerpolicy="no-referrer"
                                    decoding="async"
                                    onerror="this.onerror=null;this.src=@js($imageFallbacks['service'] ?? '');"
                                />
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @elseif ($servicesStyle === 'icon-row' && $promptServicesLayout)
            <ul class="lp-grid-2 lp-service-icon-grid mx-auto mt-8 grid max-w-3xl gap-x-10 gap-y-5" role="list">
                @foreach ((array) data_get($services, 'items', []) as $item)
                    @php
                        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', 'star')));
                        if ($icon === '') {
                            $icon = 'star';
                        }
                    @endphp
                    <li class="lp-service-inline-row flex items-start gap-3 text-left">
                        <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm text-white" style="background: {{ $brand }};" aria-hidden="true">
                            <i class="fa-solid fa-{{ $icon }}"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'description', '') }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @elseif (in_array($servicesStyle, ['feature-list', 'icon-row'], true))
            <ul @class(['lp-grid-3', 'lp-service-square-grid', 'mx-auto', 'grid', 'gap-5', 'sm:gap-6', 'mt-8' => ! $servicesSubpage])>
                @foreach ((array) data_get($services, 'items', []) as $index => $item)
                    @php
                        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', '')));
                        if ($icon === '' && $servicesStyle === 'icon-row') {
                            $icon = 'star';
                        }
                    @endphp
                    <li class="lp-service-card lp-service-square-card lp-brand-card flex h-full min-h-0 flex-col items-center justify-start rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-6">
                        @if ($icon !== '')
                            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg text-white shadow-sm" style="background: {{ $brand }};">
                                <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                            </span>
                        @else
                            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-base font-bold text-white" style="background: {{ $brand }};">
                                {{ $index + 1 }}
                            </span>
                        @endif
                        <h3 class="mt-4 w-full text-base font-semibold leading-snug text-slate-900 sm:text-lg">
                            {{ data_get($item, 'title', '') }}
                        </h3>
                        <p class="mt-2 w-full text-sm leading-relaxed text-slate-600">
                            {{ data_get($item, 'description', '') }}
                        </p>
                    </li>
                @endforeach
            </ul>
        @elseif ($servicesStyle === 'menu-rows')
            <ul class="mx-auto mt-8 max-w-2xl space-y-0 divide-y divide-dashed divide-slate-300">
                @foreach ((array) data_get($services, 'items', []) as $item)
                    <li class="lp-service-card flex flex-wrap items-baseline justify-between gap-2 py-4">
                        <h3 class="text-lg font-semibold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                        <p class="text-sm text-slate-600">{{ data_get($item, 'description', '') }}</p>
                    </li>
                @endforeach
            </ul>
        @elseif ($servicesStyle === 'product-grid')
            <ul class="lp-grid-2 mt-8 grid gap-6">
                @foreach ((array) data_get($services, 'items', []) as $item)
                    @php $itemImage = (string) data_get($item, 'image_url', ''); @endphp
                    <li class="lp-service-card lp-brand-card overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-md">
                        @if ($itemImage !== '')
                            <img src="{{ $itemImage }}" alt="" class="aspect-[16/9] w-full object-cover object-top" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['service'] ?? '');" />
                        @endif
                        <div class="p-5">
                            <h3 class="text-lg font-bold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                            <p class="mt-2 text-sm text-slate-600">{{ data_get($item, 'description', '') }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="lp-grid-3 mx-auto mt-8 grid gap-5">
                @foreach ((array) data_get($services, 'items', []) as $item)
                    @php
                        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', 'star')));
                        if ($icon === '') {
                            $icon = 'star';
                        }
                        $itemImage = (string) data_get($item, 'image_url', '');
                    @endphp
                    <li class="lp-service-card lp-brand-card overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @if ($itemImage !== '')
                            <img src="{{ $itemImage }}" alt="" class="aspect-[16/9] w-full object-cover object-top" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['service'] ?? '');" />
                        @endif
                        <div class="space-y-2 p-4 sm:p-5">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-sm text-white" style="background: {{ $brand }};">
                                <i class="fa-solid fa-{{ $icon }}"></i>
                            </span>
                            <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ data_get($item, 'title', '') ?: __('Service') }}</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ data_get($item, 'description', '') }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>