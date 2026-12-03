<style>
    .lp-landing {
        width: 100%;
        max-width: 100%;
        overflow-x: clip;
        container-type: inline-size;
        container-name: lp;
    }

    .lp-landing .lp-nav-desktop {
        display: none;
    }

    .lp-landing .lp-nav-toggle {
        display: inline-flex;
    }

    @container lp (min-width: 64rem) {
        .lp-landing .lp-nav-desktop {
            display: flex;
        }

        .lp-landing .lp-nav-toggle {
            display: none;
        }
    }

    .lp-landing .lp-site-nav .lp-site-brand-logo .lp-site-logo-mark {
        height: 2.75rem;
        width: auto;
        max-height: 2.75rem;
        max-width: min(9rem, 42vw);
        object-fit: contain;
    }

    @container lp (min-width: 40rem) {
        .lp-landing .lp-site-nav .lp-site-brand-logo .lp-site-logo-mark {
            height: 3.25rem;
            max-height: 3.5rem;
            max-width: min(11rem, 28vw);
        }
    }

    .lp-landing .lp-brand-footer .lp-site-footer-logo .lp-site-logo-mark {
        height: 3rem;
        width: auto;
        max-height: 3.25rem;
        max-width: min(12rem, 55vw);
        object-fit: contain;
    }

    @container lp (min-width: 40rem) {
        .lp-landing .lp-brand-footer .lp-site-footer-logo .lp-site-logo-mark {
            height: 3.5rem;
            max-height: 3.75rem;
            max-width: min(13rem, 32vw);
        }
    }

    .lp-landing .lp-grid-2,
    .lp-landing .lp-cq-split,
    .lp-landing .lp-faq-contact-split__grid {
        grid-template-columns: minmax(0, 1fr);
    }

    @container lp (min-width: 56rem) {
        .lp-landing .lp-faq-contact-split__grid {
            grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
            align-items: start;
        }
    }

    .lp-landing .lp-faq-contact-split .lp-cq-contact-actions--split {
        flex-direction: column;
        align-items: flex-start;
        justify-content: flex-start;
    }

    .lp-landing .lp-faq-contact-split .lp-cq-contact-actions--split > .lp-cta,
    .lp-landing .lp-faq-contact-split .lp-cq-contact-actions--split > .lp-contact-chip,
    .lp-landing .lp-faq-contact-split .lp-services-cta-split .lp-cta {
        width: auto;
        max-width: 100%;
        align-self: flex-start;
    }

    .lp-landing .lp-faq-contact-split .lp-contact-gradient-panel,
    .lp-landing .lp-faq-contact-split .lp-services-cta-split,
    .lp-landing .lp-faq-contact-split .lp-home-cta-split {
        height: auto;
        box-shadow: 0 18px 40px -28px color-mix(in srgb, var(--lp-brand-secondary) 65%, #0f172a);
    }

    .lp-landing .lp-faq-contact-split .lp-faq-contact-split__cta {
        align-self: start;
    }

    .lp-landing .lp-faq-contact-split .lp-services-cta-split p {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 5;
        overflow: hidden;
    }

    .lp-landing .lp-contact-split {
        grid-template-columns: minmax(0, 1fr);
    }

    .lp-landing .lp-subpage-intro {
        flex-direction: column;
    }

    .lp-landing .lp-grid-3,
    .lp-landing .lp-highlight-grid,
    .lp-landing .lp-grid-4 {
        grid-template-columns: minmax(0, 1fr);
    }

    .lp-landing .lp-cq-contact-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .lp-landing .lp-footer-main {
        flex-direction: column;
        align-items: stretch;
    }

    .lp-landing .lp-footer-links {
        grid-template-columns: minmax(0, 1fr);
    }

    .lp-landing .lp-contact-card {
        min-width: 0;
        word-break: break-word;
    }

    .lp-landing .lp-service-square-card {
        min-width: 0;
        height: 100%;
        aspect-ratio: auto;
    }

    .lp-landing .lp-service-square-grid,
    .lp-landing .lp-highlight-grid,
    .lp-landing .lp-equal-row-cards {
        align-items: stretch;
    }

    .lp-landing .lp-equal-row-cards > li {
        height: 100%;
    }

    .lp-landing .lp-card-copy {
        min-width: 0;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .lp-landing .lp-card-copy h2,
    .lp-landing .lp-card-copy h3 {
        text-wrap: balance;
    }

    .lp-landing .lp-card-copy p {
        text-wrap: pretty;
    }

    @container lp (max-width: 35.99rem) {
        .lp-landing .lp-service-square-card {
            aspect-ratio: auto;
            min-height: 0;
        }
    }

    @container lp (min-width: 28rem) {
        .lp-landing .lp-footer-links {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @container lp (min-width: 36rem) {
        .lp-landing .lp-grid-3,
        .lp-landing .lp-highlight-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .lp-landing .lp-cq-contact-actions {
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
        }
    }

    @container lp (min-width: 40rem) {
        .lp-landing .lp-footer-main {
            flex-direction: row;
            align-items: flex-start;
            justify-content: space-between;
        }
    }

    @container lp (min-width: 40rem) {
        .lp-landing .lp-contact-split {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: start;
        }
    }

    @container lp (min-width: 48rem) {
        .lp-landing .lp-grid-2,
        .lp-landing .lp-cq-split {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: center;
        }

        .lp-landing .lp-subpage-intro {
            flex-direction: row;
            align-items: flex-start;
        }

        .lp-landing .lp-grid-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .lp-landing .lp-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @container lp (min-width: 56rem) {
        .lp-landing .lp-grid-4 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @container lp (min-width: 64rem) {
        .lp-landing .lp-grid-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .lp-landing .lp-hero-overlap-media {
            margin-bottom: -2.5rem;
        }

        .lp-landing .lp-hero-overlap-copy {
            position: relative;
            z-index: 1;
            padding-top: 3.5rem;
        }
    }

    @container lp (max-width: 47.99rem) {
        .lp-landing .lp-hero-overlap-media {
            margin-bottom: 0;
        }

        .lp-landing .lp-hero-overlap-copy {
            padding-top: 0;
        }

        .lp-landing .lp-contact-submit {
            width: 100%;
        }

        .lp-landing .lp-contact-reach .flex.items-start {
            align-items: flex-start;
        }
    }

    @container lp (max-width: 39.99rem) {
        .lp-landing #contact {
            padding-left: 1rem;
            padding-right: 1rem;
        }

        .lp-landing .lp-contact-field {
            font-size: 1rem;
        }
    }

    .lp-landing #home {
        overflow: hidden;
    }

    .lp-landing #home .lp-hero-media {
        position: absolute;
        inset: 0;
    }

    .lp-landing #home .lp-hero-bg.lp-hero-bg--editable {
        display: block;
        height: 100%;
        width: 100%;
        filter: none;
        transform: none;
    }

    .lp-landing #home .lp-hero-media:has(.lp-hero-bg--editable[style*="contain"]) {
        background-color: rgb(15 23 42);
    }

    .lp-landing #home:not(.lp-hero-has-bg) .lp-hero-overlay {
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
    }

    .lp-landing .lp-hero-overlap-copy p {
        text-wrap: pretty;
    }

    @container lp (max-width: 52rem) {
        .lp-landing #home.lp-hero-has-bg .relative.z-\[1\] :is(h1, p) {
            text-shadow: 0 1px 2px rgb(15 23 42 / 0.4), 0 6px 20px rgb(15 23 42 / 0.35);
        }

        .lp-landing #home.lp-hero-has-bg .relative.z-\[1\] .text-white\/75,
        .lp-landing #home.lp-hero-has-bg .relative.z-\[1\] .text-white\/80 {
            color: rgb(255 255 255 / 0.93) !important;
        }

        .lp-landing #home.lp-hero-has-bg .relative.z-\[1\] .text-white\/85 {
            color: rgb(255 255 255 / 0.96) !important;
        }
    }

    /* Type scales with landing column width (mobile/tablet preview frames + narrow viewports). */
    @container lp (max-width: 26rem) {
        .lp-landing h1 {
            font-size: 1.75rem !important;
            line-height: 2.125rem !important;
        }

        .lp-landing h2 {
            font-size: 1.25rem !important;
            line-height: 1.5rem !important;
        }

        .lp-landing h3 {
            font-size: 0.9375rem !important;
            line-height: 1.35rem !important;
        }

        .lp-landing .text-3xl {
            font-size: 1.375rem !important;
            line-height: 1.65rem !important;
        }

        .lp-landing .text-2xl {
            font-size: 1.25rem !important;
            line-height: 1.5rem !important;
        }

        .lp-landing .text-xl {
            font-size: 1.0625rem !important;
            line-height: 1.4rem !important;
        }

        .lp-landing .text-lg {
            font-size: 1rem !important;
            line-height: 1.5rem !important;
        }

        .lp-landing p.text-base,
        .lp-landing .text-base {
            font-size: 0.875rem !important;
            line-height: 1.375rem !important;
        }

        .lp-landing p.text-sm,
        .lp-landing .text-sm {
            font-size: 0.8125rem !important;
            line-height: 1.3rem !important;
        }

        .lp-landing .lp-cta {
            font-size: 0.8125rem !important;
            padding: 0.625rem 1.25rem !important;
        }

        .lp-landing .lp-site-nav {
            height: 3.5rem !important;
        }

        .lp-landing .lp-site-nav .text-sm,
        .lp-landing .lp-site-nav .text-base {
            font-size: 0.8125rem !important;
        }
    }

    @container lp (min-width: 26.01rem) and (max-width: 40rem) {
        .lp-landing h1 {
            font-size: 2rem !important;
            line-height: 2.375rem !important;
        }

        .lp-landing h2 {
            font-size: 1.375rem !important;
            line-height: 1.75rem !important;
        }

        .lp-landing h3 {
            font-size: 1rem !important;
            line-height: 1.45rem !important;
        }

        .lp-landing .text-3xl {
            font-size: 1.5rem !important;
            line-height: 1.85rem !important;
        }

        .lp-landing .text-2xl {
            font-size: 1.375rem !important;
            line-height: 1.75rem !important;
        }

        .lp-landing .text-xl {
            font-size: 1.125rem !important;
            line-height: 1.5rem !important;
        }

        .lp-landing .text-lg {
            font-size: 1.0625rem !important;
        }
    }

    @container lp (min-width: 40.01rem) and (max-width: 52rem) {
        .lp-landing h1 {
            font-size: 2.25rem !important;
            line-height: 2.5rem !important;
        }

        .lp-landing h2 {
            font-size: 1.625rem !important;
            line-height: 2rem !important;
        }

        .lp-landing h3 {
            font-size: 1.0625rem !important;
            line-height: 1.5rem !important;
        }
    }

    @container lp (min-width: 64rem) {
        .lp-landing .lg\:text-2xl {
            font-size: 1.5rem !important;
            line-height: 2rem !important;
        }

        .lp-landing .lg\:text-3xl {
            font-size: 1.875rem !important;
            line-height: 2.25rem !important;
        }

        .lp-landing .lp-nav-desktop {
            flex-wrap: wrap;
            justify-content: flex-end;
            row-gap: 0.35rem;
            max-width: min(52rem, 70%);
        }

        .lp-landing .lp-nav-desktop a {
            max-width: 9rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .lp-landing .lp-nav-desktop-cta {
            max-width: 11rem;
        }
    }

    /* Prompt sites: container-first layouts (no viewport sm:/lg: grid). */
    .lp-landing.lp-theme-prompt .lp-service-feature-row {
        grid-template-columns: minmax(0, 1fr);
        align-items: center;
    }

    @container lp (min-width: 40rem) {
        .lp-landing.lp-theme-prompt .lp-service-feature-row.lp-service-feature-row--has-media {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .lp-landing.lp-theme-prompt .lp-service-feature-row:not(.lp-service-feature-row--has-media) {
            grid-template-columns: minmax(0, 1fr) minmax(0, 14rem);
        }

        .lp-landing.lp-theme-prompt .lp-service-feature-row--reverse.lp-service-feature-row--has-media > .lp-service-feature-media {
            order: 2;
        }

        .lp-landing.lp-theme-prompt .lp-service-feature-row--reverse.lp-service-feature-row--has-media > .lp-service-feature-copy {
            order: 1;
        }
    }

    .lp-landing.lp-theme-prompt .lp-service-icon-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    @container lp (min-width: 36rem) {
        .lp-landing.lp-theme-prompt .lp-service-icon-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .lp-landing.lp-theme-prompt .lp-generic-sidebyside .lp-generic-media img,
    .lp-landing.lp-theme-prompt .lp-generic-sidebyside .lp-generic-bleed-media img {
        width: 100%;
        max-width: 100%;
        height: auto;
    }

    @container lp (min-width: 48rem) {
        .lp-landing.lp-theme-prompt .lp-generic-layout-media-right .lp-generic-sidebyside > .lp-generic-copy {
            order: 1;
        }

        .lp-landing.lp-theme-prompt .lp-generic-layout-media-right .lp-generic-sidebyside > .lp-generic-media {
            order: 2;
        }

        .lp-landing.lp-theme-prompt .lp-generic-layout-media-left .lp-generic-sidebyside > .lp-generic-media {
            order: 1;
        }

        .lp-landing.lp-theme-prompt .lp-generic-layout-media-left .lp-generic-sidebyside > .lp-generic-copy {
            order: 2;
        }

        .lp-landing.lp-theme-prompt .lp-generic-sidebyside .lp-generic-media {
            position: sticky;
            top: 5.5rem;
        }
    }
</style>
