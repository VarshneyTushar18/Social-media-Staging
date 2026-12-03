{{-- Builder / embed preview only — simulates device widths when host viewport is wide. Not included on published sites. --}}
<style>
    .preview-device-frame[data-device="mobile"] .lp-nav-desktop,
    .preview-device-frame[data-device="tablet"] .lp-nav-desktop {
        display: none !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-nav-toggle,
    .preview-device-frame[data-device="tablet"] .lp-nav-toggle {
        display: inline-flex !important;
    }

    .preview-device-frame[data-device="desktop"] .lp-nav-mobile-panel,
    .preview-device-frame[data-device="desktop"] .lp-nav-mobile-backdrop,
    .preview-device-frame[data-device="laptop"] .lp-nav-mobile-panel,
    .preview-device-frame[data-device="laptop"] .lp-nav-mobile-backdrop {
        display: none !important;
    }

    .preview-device-frame[data-device="desktop"] .lp-nav-toggle,
    .preview-device-frame[data-device="laptop"] .lp-nav-toggle {
        display: none !important;
    }

    .preview-device-frame[data-device="desktop"] .lp-nav-desktop,
    .preview-device-frame[data-device="laptop"] .lp-nav-desktop {
        display: flex !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-grid-2,
    .preview-device-frame[data-device="mobile"] .lp-grid-3,
    .preview-device-frame[data-device="mobile"] .lp-grid-4,
    .preview-device-frame[data-device="mobile"] .lp-highlight-grid,
    .preview-device-frame[data-device="mobile"] .lp-cq-split,
    .preview-device-frame[data-device="mobile"] .lp-contact-split,
    .preview-device-frame[data-device="mobile"] .lp-service-feature-row,
    .preview-device-frame[data-device="mobile"] .lp-service-icon-grid,
    .preview-device-frame[data-device="mobile"] .lp-generic-sidebyside {
        grid-template-columns: minmax(0, 1fr) !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-contact-split,
    .preview-device-frame[data-device="tablet"] .lp-grid-2 {
        grid-template-columns: minmax(0, 1fr) !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-grid-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-subpage-intro,
    .preview-device-frame[data-device="tablet"] .lp-subpage-intro {
        flex-direction: column !important;
        align-items: stretch !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-footer-main {
        flex-direction: column !important;
        align-items: stretch !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-cq-contact-actions {
        flex-direction: column !important;
        align-items: stretch !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-hero-aside {
        display: none !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-hero-overlap-media,
    .preview-device-frame[data-device="tablet"] .lp-hero-overlap-media {
        margin-bottom: 0 !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-hero-overlap-copy,
    .preview-device-frame[data-device="tablet"] .lp-hero-overlap-copy {
        padding-top: 0 !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-hero-overlap-img,
    .preview-device-frame[data-device="tablet"] .lp-hero-overlap-img {
        aspect-ratio: 4 / 3 !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-landing #home.lp-hero-style-banner .lp-hero-bg:not([data-custom-fit]),
    .preview-device-frame[data-device="mobile"] .lp-landing #home.lp-hero-has-bg .lp-hero-bg:not([data-custom-fit]) {
        object-position: center 6% !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing #home.lp-hero-has-bg .lp-hero-bg:not([data-custom-fit]) {
        object-position: 58% 12% !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing #home.lp-hero-has-bg .lp-hero-overlay {
        backdrop-filter: blur(3px) saturate(1.05);
        -webkit-backdrop-filter: blur(3px) saturate(1.05);
    }

    .preview-device-frame[data-device="mobile"] .lp-landing #home.lp-hero-has-bg .lp-hero-overlay {
        backdrop-filter: blur(2px) saturate(1.04);
        -webkit-backdrop-filter: blur(2px) saturate(1.04);
    }

    .preview-device-frame[data-device="tablet"] .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--banner,
    .preview-device-frame[data-device="tablet"] .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--default,
    .preview-device-frame[data-device="tablet"] .lp-landing.lp-skin-corporate #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="tablet"] .lp-landing.lp-skin-marketplace #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="tablet"] .lp-landing.lp-skin-saas #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="tablet"] .lp-landing.lp-skin-glass #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="tablet"] .lp-landing.lp-skin-luxury #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="tablet"] .lp-landing.lp-skin-pulse #home.lp-hero-has-bg .lp-hero-overlay {
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 78%, rgba(15, 23, 42, 0.48)) 0%,
            color-mix(in srgb, var(--lp-brand) 50%, rgba(15, 23, 42, 0.32)) 36%,
            color-mix(in srgb, var(--lp-brand) 22%, transparent) 58%,
            color-mix(in srgb, var(--lp-brand) 8%, transparent) 76%,
            transparent 92%
        ) !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--banner,
    .preview-device-frame[data-device="mobile"] .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--default,
    .preview-device-frame[data-device="mobile"] .lp-landing.lp-skin-corporate #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="mobile"] .lp-landing.lp-skin-marketplace #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="mobile"] .lp-landing.lp-skin-saas #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="mobile"] .lp-landing.lp-skin-glass #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="mobile"] .lp-landing.lp-skin-luxury #home.lp-hero-has-bg .lp-hero-overlay,
    .preview-device-frame[data-device="mobile"] .lp-landing.lp-skin-pulse #home.lp-hero-has-bg .lp-hero-overlay {
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 82%, rgba(15, 23, 42, 0.52)) 0%,
            color-mix(in srgb, var(--lp-brand) 54%, rgba(15, 23, 42, 0.36)) 40%,
            color-mix(in srgb, var(--lp-brand) 26%, transparent) 62%,
            color-mix(in srgb, var(--lp-brand) 10%, transparent) 80%,
            transparent 94%
        ) !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing #home.lp-hero-has-bg .relative.z-\[1\] :is(h1, p),
    .preview-device-frame[data-device="mobile"] .lp-landing #home.lp-hero-has-bg .relative.z-\[1\] :is(h1, p) {
        text-shadow: 0 1px 2px rgb(15 23 42 / 0.42), 0 6px 20px rgb(15 23 42 / 0.36);
    }

    .preview-device-frame[data-device="tablet"] .lp-landing .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .preview-device-frame[data-device="mobile"] .lp-landing .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
        backdrop-filter: blur(2px) saturate(1.04);
        -webkit-backdrop-filter: blur(2px) saturate(1.04);
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 76%, rgba(15, 23, 42, 0.46)) 0%,
            color-mix(in srgb, var(--lp-brand) 46%, rgba(15, 23, 42, 0.3)) 38%,
            color-mix(in srgb, var(--lp-brand) 16%, transparent) 62%,
            transparent 88%
        ) !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing .lp-subpage-banner--has-bg .lp-subpage-intro :is(h1, p),
    .preview-device-frame[data-device="mobile"] .lp-landing .lp-subpage-banner--has-bg .lp-subpage-intro :is(h1, p) {
        text-shadow: 0 1px 2px rgb(15 23 42 / 0.38), 0 4px 14px rgb(15 23 42 / 0.32);
    }

    .preview-device-frame[data-device="mobile"] .lp-landing h1 {
        font-size: 1.75rem !important;
        line-height: 2.125rem !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-landing h2 {
        font-size: 1.25rem !important;
        line-height: 1.5rem !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-landing :is(.text-3xl, .text-4xl, .text-5xl, .text-6xl) {
        font-size: 1.375rem !important;
        line-height: 1.65rem !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-landing .lp-nav-bar {
        height: 3.5rem !important;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
        gap: 0.5rem !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing h1 {
        font-size: 2rem !important;
        line-height: 2.375rem !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing :is(.text-3xl, .text-4xl) {
        font-size: 1.5rem !important;
        line-height: 1.85rem !important;
    }

    .preview-device-frame[data-device="tablet"] .lp-landing :is(.text-5xl, .text-6xl) {
        font-size: 1.75rem !important;
        line-height: 2.125rem !important;
    }

    .preview-device-frame[data-device="mobile"] .lp-landing.lp-theme-prompt .lp-service-feature-row--reverse.lp-service-feature-row--has-media > .lp-service-feature-media {
        order: 0 !important;
    }
</style>