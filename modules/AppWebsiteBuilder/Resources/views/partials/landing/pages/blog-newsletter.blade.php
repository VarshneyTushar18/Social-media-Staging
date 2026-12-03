<section class="lp-brand-band scroll-mt-16 border-b px-4 py-12 text-white sm:px-6 sm:py-14">
    <div class="mx-auto max-w-xl text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-white/60">{{ __('Newsletter') }}</p>
        <h2 class="mt-2 text-xl font-bold sm:text-2xl">{{ __('Stay in the loop') }}</h2>
        <p class="mt-2 text-sm text-white/75">{{ __('Get updates and articles in your inbox.') }}</p>
        <form class="mt-6 flex flex-col gap-3 sm:flex-row" action="#" onsubmit="event.preventDefault(); alert(@json(__('Thanks for subscribing!')));">
            <input type="email" required placeholder="{{ __('Email address') }}" class="min-w-0 flex-1 rounded-full border-0 px-4 py-2.5 text-sm text-slate-900" />
            <button type="submit" class="rounded-full px-5 py-2.5 text-sm font-semibold text-white" style="background: {{ $brand }};">{{ __('Subscribe') }}</button>
        </form>
    </div>
</section>