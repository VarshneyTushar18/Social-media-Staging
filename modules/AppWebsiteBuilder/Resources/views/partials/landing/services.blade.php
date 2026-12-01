@php
    use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

    $servicesStyle = (string) ($layout['services'] ?? 'image-cards');
    $servicesSubpage = ($isSubpage ?? false)
        && ($currentPage ?? '') === WebsiteWizardPagePlan::PAGE_SERVICES;
@endphp

<section id="services" class="lp-services-section scroll-mt-16 px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl">
        @unless ($servicesSubpage)
            <p class="lp-section-eyebrow text-xs font-bold uppercase tracking-widest text-slate-500 @if($servicesStyle !== 'menu-rows') text-center @endif">
                {{ __('Services we provide') }}
            </p>
            <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl @if($servicesStyle !== 'menu-rows') text-center @endif">
                {{ data_get($services, 'headline', __('Our services')) }}
            </h2>
        @endunless

        @if (in_array($servicesStyle, ['feature-list', 'icon-row'], true))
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
