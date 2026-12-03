{{-- Prompt-only section surface bands (uses frozen --lp-brand tokens, not palette drift). --}}
<style>
    .lp-landing.lp-theme-prompt .lp-section-bg-default {
        background-color: var(--lp-bg, #fff);
        border-color: color-mix(in srgb, var(--lp-brand) 12%, #e2e8f0);
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-muted {
        background-color: color-mix(in srgb, var(--lp-brand) 5%, #f8fafc);
        border-color: color-mix(in srgb, var(--lp-brand) 14%, #e2e8f0);
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-brand {
        background: linear-gradient(
            180deg,
            color-mix(in srgb, var(--lp-brand) 10%, #fff) 0%,
            color-mix(in srgb, var(--lp-brand) 4%, #f8fafc) 100%
        );
        border-color: color-mix(in srgb, var(--lp-brand) 18%, #e2e8f0);
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-dark {
        background-color: #0f172a;
        border-color: #334155;
        color: #e2e8f0;
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-transparent {
        background-color: transparent;
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-invert :is(
        .text-slate-900,
        .text-slate-800,
        h1, h2, h3
    ) {
        color: #f8fafc;
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-invert :is(
        .text-slate-600,
        .text-slate-700,
        .text-slate-500,
        p, li
    ) {
        color: #cbd5e1;
    }

    .lp-landing.lp-theme-prompt .lp-section-bg-invert .lp-section-eyebrow {
        color: color-mix(in srgb, var(--lp-brand) 65%, #e2e8f0);
    }

    .lp-landing.lp-theme-prompt .lp-generic-layout-full-bleed .lp-generic-bleed-media {
        margin-left: calc(50% - 50vw);
        margin-right: calc(50% - 50vw);
        width: 100vw;
        max-width: 100vw;
    }

    .lp-landing.lp-theme-prompt .lp-generic-layout-full-bleed .lp-generic-bleed-media img {
        border-radius: 0;
    }
</style>