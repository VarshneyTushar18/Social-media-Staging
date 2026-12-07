<button
    type="button"
    @class([
        'lp-nav-toggle shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-xl border',
        'border-slate-200 text-slate-700' => ! $navContrastLight,
        'border-white/35 text-white' => $navContrastLight,
    ])
    x-on:click="mobileNav = !mobileNav"
    x-bind:aria-expanded="mobileNav ? 'true' : 'false'"
    aria-label="{{ __('Menu') }}"
>
    <i class="fa-solid" x-bind:class="mobileNav ? 'fa-xmark' : 'fa-bars'"></i>
</button>