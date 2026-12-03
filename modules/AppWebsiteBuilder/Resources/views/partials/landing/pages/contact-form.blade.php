@php
    $details = \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::contactDetails($content);
    $email = $details['email'];
    $phone = $details['phone'];
    $mailtoTo = str_contains($email, '@') ? $email : '';
    $section = is_array($structuredSection ?? null) ? $structuredSection : [];
    $sectionImage = trim((string) data_get($section, 'image_url', ''));
    $sectionImageAlt = trim((string) data_get($section, 'image_alt', __('Contact')));
@endphp

<section id="contact-form" class="scroll-mt-16 border-b border-slate-100 bg-white px-4 py-10 sm:px-6 sm:py-12 md:py-16">
    <div class="mx-auto max-w-5xl">
        @if ($sectionImage !== '')
            @include('appwebsitebuilder::partials.landing.section-inline-image', [
                'imageUrl' => $sectionImage,
                'imageAlt' => $sectionImageAlt,
                'aspectClass' => 'aspect-[21/9]',
                'wrapperClass' => 'mb-8',
                'fallbackKey' => 'contact',
            ])
        @endif
    </div>
    <div class="lp-grid-2 lp-contact-split mx-auto grid max-w-5xl gap-6 sm:gap-8">
        <div class="lp-brand-card lp-contact-reach min-w-0 rounded-2xl border p-5 shadow-sm sm:p-6 md:p-8">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Ways to reach us') }}</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900 sm:text-2xl">{{ __('Get in touch') }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ __('Call or email us directly — we are happy to help.') }}</p>
            <ul class="mt-6 space-y-4">
                @if ($phone !== '')
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white" style="background: {{ $brand }};"><i class="fa-solid fa-phone" aria-hidden="true"></i></span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Mobile') }}</p>
                            <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="mt-1 block text-base font-semibold text-slate-900 hover:underline">{{ $phone }}</a>
                        </div>
                    </li>
                @endif
                @if ($email !== '')
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white" style="background: {{ $brand }};"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Email') }}</p>
                            <a href="mailto:{{ $email }}" class="mt-1 block break-all text-base font-semibold text-slate-900 hover:underline">{{ $email }}</a>
                        </div>
                    </li>
                @endif
            </ul>
        </div>
        <div class="lp-contact-form-card min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 md:p-8">
            <h2 class="text-xl font-bold text-slate-900 sm:text-2xl">{{ __('Send a message') }}</h2>
            <form id="lp-contact-inquiry-form" class="lp-contact-inquiry-form mt-5 space-y-4 sm:mt-6" action="#" method="post" data-mailto="{{ $mailtoTo }}" novalidate>
                <div>
                    <label for="lp-contact-email" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Email') }}</label>
                    <input id="lp-contact-email" name="email" type="email" required class="lp-contact-field w-full min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-base shadow-sm outline-none focus:ring-2 focus:ring-[color:var(--lp-brand)]/25 sm:text-sm" placeholder="{{ __('you@example.com') }}" />
                </div>
                <div>
                    <label for="lp-contact-phone" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Mobile number') }}</label>
                    <input id="lp-contact-phone" name="phone" type="tel" class="lp-contact-field w-full min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-base shadow-sm outline-none focus:ring-2 focus:ring-[color:var(--lp-brand)]/25 sm:text-sm" placeholder="{{ __('Your mobile number') }}" />
                </div>
                <div>
                    <label for="lp-contact-subject" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Subject') }}</label>
                    <input id="lp-contact-subject" name="subject" type="text" required class="lp-contact-field w-full min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-base shadow-sm outline-none focus:ring-2 focus:ring-[color:var(--lp-brand)]/25 sm:text-sm" placeholder="{{ __('How can we help?') }}" />
                </div>
                <div>
                    <label for="lp-contact-message" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Message') }}</label>
                    <textarea id="lp-contact-message" name="message" rows="4" required class="lp-contact-field w-full min-h-[7.5rem] resize-y rounded-xl border border-slate-300 px-4 py-2.5 text-base shadow-sm outline-none focus:ring-2 focus:ring-[color:var(--lp-brand)]/25 sm:text-sm" placeholder="{{ __('Tell us more…') }}"></textarea>
                </div>
                <button type="submit" class="lp-cta lp-contact-submit inline-flex w-full items-center justify-center rounded-full px-6 py-3.5 text-sm font-semibold shadow-sm">{{ __('Send') }}</button>
            </form>
        </div>
    </div>
</section>

@include('appwebsitebuilder::partials.landing.pages.contact-form-script')