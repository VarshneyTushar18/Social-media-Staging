@php
    $splitCta = (string) ($splitCta ?? 'contact');
@endphp

<section @class([
    'lp-faq-contact-split scroll-mt-16 border-b px-4 py-10 sm:px-6 sm:py-12 lg:py-14',
    $sectionBackgroundClasses ?? '',
    'border-slate-100 bg-white' => ($sectionBackgroundClasses ?? '') === '',
])>
    <div class="lp-faq-contact-split__grid mx-auto grid max-w-6xl gap-8 lg:items-start lg:gap-10">
        <div id="contact" class="lp-faq-contact-split__cta min-w-0 scroll-mt-16">
            @if ($splitCta === 'services-cta')
                @include('appwebsitebuilder::partials.landing.pages.services-cta', ['sectionLayout' => 'split-column'])
            @else
                @include('appwebsitebuilder::partials.landing.contact', ['sectionLayout' => 'split-column'])
            @endif
        </div>
        <div id="faq" class="min-w-0 scroll-mt-16">
            @include('appwebsitebuilder::partials.landing.faq', ['sectionLayout' => 'split-column'])
        </div>
    </div>
</section>