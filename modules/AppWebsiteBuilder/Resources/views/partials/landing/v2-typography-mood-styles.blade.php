{{-- design_intent.typography_mood — sitewide hierarchy via CSS variables on .lp-landing (diversity only). --}}
<style>
    .lp-landing.lp-design-diversity-render :where(h1) {
        font-size: var(--lp-type-h1-size, clamp(2rem, 4.5vw + 0.75rem, 3.25rem));
        font-weight: var(--lp-type-h1-weight, inherit);
        letter-spacing: var(--lp-type-h1-tracking, normal);
        line-height: var(--lp-type-h1-leading, 1.12);
    }

    .lp-landing.lp-design-diversity-render :where(h2) {
        font-weight: var(--lp-type-h2-weight, inherit);
        letter-spacing: var(--lp-type-h2-tracking, normal);
    }

    .lp-landing.lp-design-diversity-render :where(p, li, .lp-contact-lead, .lp-hero-subheadline) {
        line-height: var(--lp-type-body-leading, 1.6);
        max-width: var(--lp-type-body-max, 65ch);
    }

    .lp-landing.lp-design-diversity-render .lp-site-nav .lp-nav-desktop > a:not(.lp-nav-desktop-cta) {
        letter-spacing: var(--lp-type-nav-tracking, normal);
    }

    .lp-landing.lp-design-diversity-render :where(.text-xs.font-bold.uppercase.tracking-widest, .lp-section-eyebrow) {
        letter-spacing: var(--lp-type-eyebrow-tracking, 0.14em);
    }

    .lp-landing.lp-design-diversity-render :where(.lp-cta, .lp-btn-primary) {
        letter-spacing: var(--lp-type-cta-tracking, normal);
    }

    .lp-landing.lp-design-diversity-render.lp-typography-mood-tech-mono :where(
        .text-xs.font-bold.uppercase.tracking-widest,
        .lp-section-eyebrow,
        .lp-service-editorial-index,
        .lp-highlight-stat-value
    ) {
        font-family: var(--lp-type-meta-font, ui-monospace, monospace);
        font-variant-numeric: tabular-nums;
    }

    .lp-landing.lp-design-diversity-render.lp-typography-mood-friendly-rounded :where(.lp-cta, .lp-btn-primary) {
        border-radius: 9999px;
    }

    .lp-landing.lp-design-diversity-render.lp-typography-mood-editorial-serif .lp-nav-editorial-desktop .text-xs {
        letter-spacing: var(--lp-type-eyebrow-tracking, 0.18em);
    }

    .lp-landing.lp-design-diversity-render.lp-typography-mood-condensed-bold :where(#home h1, #home h2, .lp-page-intro h1) {
        text-wrap: balance;
    }

    .lp-landing.lp-design-diversity-render.lp-typography-mood-elegant-display :where(h1, .lp-hero-headline) {
        font-weight: var(--lp-type-h1-weight, 600);
    }
</style>