<div @class([
    'lp-contact-light-split mx-auto max-w-5xl rounded-3xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8',
    'lp-contact-split-card w-full max-w-none' => $isSplitColumn,
    'lp-grid-2 grid gap-6' => $contactImage !== '',
    'lp-cq-split space-y-6' => $contactImage === '',
])>
    <div class="min-w-0 space-y-4">
        <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $contactHeadline }}</h2>
        <p class="text-sm leading-relaxed text-slate-600 sm:text-base">{{ $contactBody }}</p>
        <div class="min-w-0 space-y-3">
            @if (filled(data_get($contact, 'email_placeholder')))
                <div class="lp-contact-card flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700">
                    <i class="fa-solid fa-envelope mt-0.5 shrink-0 text-[color:var(--lp-brand,var(--lp-accent,#5b4dff))]"></i>
                    {{ data_get($contact, 'email_placeholder') }}
                </div>
            @endif
            @if (filled(data_get($contact, 'phone_placeholder')))
                <div class="lp-contact-card flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700">
                    <i class="fa-solid fa-phone mt-0.5 shrink-0 text-[color:var(--lp-brand,var(--lp-accent,#5b4dff))]"></i>
                    {{ data_get($contact, 'phone_placeholder') }}
                </div>
            @endif
        </div>
    </div>
    @if ($contactImage !== '')
        <img
            src="{{ $contactImage }}"
            alt=""
            class="aspect-[4/3] w-full rounded-2xl object-cover object-center shadow-md"
            loading="lazy"
            referrerpolicy="no-referrer"
            decoding="async"
            onerror="this.remove()"
        />
    @endif
</div>