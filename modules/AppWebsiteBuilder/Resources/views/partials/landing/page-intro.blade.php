@php
    use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

    $intro = is_array($pageIntro ?? null) ? $pageIntro : [];
    $eyebrow = trim((string) ($intro['eyebrow'] ?? ''));
    $headline = trim((string) ($intro['headline'] ?? ''));
    $subheadline = trim((string) ($intro['subheadline'] ?? ''));
    $imageUrl = trim((string) ($intro['image_url'] ?? ''));
    $pageKey = (string) ($currentPage ?? '');
    $introStyle = (string) ($layout['page_intro'] ?? 'standard');

    $bannerAnchor = match ($pageKey) {
        WebsiteWizardPagePlan::PAGE_ABOUT => 'story',
        WebsiteWizardPagePlan::PAGE_SERVICES => 'services-banner',
        WebsiteWizardPagePlan::PAGE_BLOG => 'blog-banner',
        WebsiteWizardPagePlan::PAGE_CONTACT => 'contact-banner',
        default => 'page-banner',
    };

    $imageFallback = match ($pageKey) {
        WebsiteWizardPagePlan::PAGE_ABOUT => $imageFallbacks['about'] ?? '',
        WebsiteWizardPagePlan::PAGE_SERVICES => $imageFallbacks['services'] ?? $imageFallbacks['about'] ?? '',
        WebsiteWizardPagePlan::PAGE_CONTACT => $imageFallbacks['contact'] ?? '',
        default => '',
    };

    $useImageBackdrop = $imageUrl !== '' && in_array($introStyle, ['standard', 'banner', 'split'], true);
    if ($introStyle === 'banner' && $imageUrl === '' && $pageKey === WebsiteWizardPagePlan::PAGE_ABOUT) {
        $useImageBackdrop = false;
    }
@endphp

<section
    id="{{ $bannerAnchor }}"
    @class([
        'scroll-mt-16 border-b px-4 py-14 sm:px-6 sm:py-16 lg:py-20',
        'lp-brand-band text-white' => in_array($introStyle, ['standard', 'banner', 'split'], true),
        'lp-brand-section bg-white text-slate-900' => $introStyle === 'centered',
        'relative isolate overflow-hidden lp-subpage-banner--has-bg' => $useImageBackdrop,
    ])
>
    @if ($useImageBackdrop)
        <div class="lp-subpage-banner-media pointer-events-none absolute inset-0" aria-hidden="true">
            <img
                src="{{ $imageUrl }}"
                alt=""
                class="lp-subpage-banner-bg h-full w-full object-cover object-top"
                loading="eager"
                fetchpriority="high"
                decoding="async"
                referrerpolicy="no-referrer"
                @if ($imageFallback !== '')
                    onerror="this.onerror=null;this.src=@js($imageFallback);"
                @endif
            />
            <div class="lp-subpage-banner-overlay absolute inset-0"></div>
        </div>
    @endif

    @if ($introStyle === 'split' && $imageUrl !== '')
        <div class="lp-subpage-intro lp-cq-split relative z-[1] mx-auto grid max-w-5xl items-center gap-8 lg:gap-12">
            <div class="min-w-0 space-y-4">
                @if ($eyebrow !== '')
                    <p class="text-xs font-bold uppercase tracking-widest text-white/60">{{ $eyebrow }}</p>
                @endif
                @if ($headline !== '')
                    <h1 class="text-3xl font-bold leading-tight sm:text-4xl lg:text-[2.35rem]">{{ $headline }}</h1>
                @endif
                @if ($subheadline !== '')
                    <p class="max-w-xl text-sm leading-relaxed text-white/80 sm:text-base whitespace-pre-line">{{ $subheadline }}</p>
                @endif
            </div>
            <img
                src="{{ $imageUrl }}"
                alt=""
                class="aspect-[4/3] w-full rounded-2xl object-cover object-center shadow-xl"
                loading="eager"
                fetchpriority="high"
                decoding="async"
                referrerpolicy="no-referrer"
                @if ($imageFallback !== '')
                    onerror="this.onerror=null;this.src=@js($imageFallback);"
                @endif
            />
        </div>
    @else
        <div @class([
            'lp-subpage-intro relative z-[1] mx-auto max-w-5xl',
            'flex flex-col items-start gap-8 lg:gap-12' => $introStyle !== 'centered',
            'space-y-4 text-center' => $introStyle === 'centered',
        ])>
            <div @class(['min-w-0 space-y-4', 'mx-auto max-w-3xl' => $introStyle === 'centered'])>
                @if ($eyebrow !== '')
                    <p @class([
                        'text-xs font-bold uppercase tracking-widest',
                        'text-white/60' => in_array($introStyle, ['standard', 'banner', 'split'], true),
                        'lp-section-eyebrow text-slate-500' => $introStyle === 'centered',
                    ])>{{ $eyebrow }}</p>
                @endif
                @if ($headline !== '')
                    <h1 @class([
                        'text-3xl font-bold leading-tight sm:text-4xl lg:text-[2.35rem]',
                        'text-slate-900' => $introStyle === 'centered',
                    ])>{{ $headline }}</h1>
                @endif
                @if ($subheadline !== '')
                    <p @class([
                        'text-sm leading-relaxed sm:text-base whitespace-pre-line',
                        'max-w-xl text-white/80' => in_array($introStyle, ['standard', 'banner'], true),
                        'mx-auto max-w-2xl text-slate-600' => $introStyle === 'centered',
                    ])>{{ $subheadline }}</p>
                @endif
            </div>
        </div>
    @endif
</section>