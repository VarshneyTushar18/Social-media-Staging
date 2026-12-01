@php
    use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

    $intro = is_array($pageIntro ?? null) ? $pageIntro : [];
    $eyebrow = trim((string) ($intro['eyebrow'] ?? ''));
    $headline = trim((string) ($intro['headline'] ?? ''));
    $subheadline = trim((string) ($intro['subheadline'] ?? ''));
    $imageUrl = trim((string) ($intro['image_url'] ?? ''));
    $imageAlt = trim((string) ($intro['image_alt'] ?? $siteName));
    $pageKey = (string) ($currentPage ?? '');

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

    $bannerPagesWithImage = [
        WebsiteWizardPagePlan::PAGE_ABOUT,
        WebsiteWizardPagePlan::PAGE_BLOG,
    ];

    $bannerImageAsBackdrop = $imageUrl !== '' && in_array($pageKey, $bannerPagesWithImage, true);
@endphp

<section
    id="{{ $bannerAnchor }}"
    @class([
        'lp-brand-band scroll-mt-16 border-b px-4 py-14 text-white sm:px-6 sm:py-16 lg:py-20',
        'relative isolate overflow-hidden lp-subpage-banner--has-bg' => $bannerImageAsBackdrop,
    ])
>
    @if ($bannerImageAsBackdrop)
        <div class="lp-subpage-banner-media pointer-events-none absolute inset-0" aria-hidden="true">
            <img
                src="{{ $imageUrl }}"
                alt=""
                class="lp-subpage-banner-bg h-full w-full object-cover object-top"
                loading="eager"
                decoding="async"
                referrerpolicy="no-referrer"
                @if ($imageFallback !== '')
                    onerror="this.onerror=null;this.src=@js($imageFallback);"
                @endif
            />
            <div class="lp-subpage-banner-overlay absolute inset-0"></div>
        </div>
    @endif

    <div class="lp-subpage-intro relative z-[1] mx-auto flex max-w-5xl flex-col items-start gap-8 lg:gap-12">
        <div class="min-w-0 flex-1 space-y-4">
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
    </div>
</section>