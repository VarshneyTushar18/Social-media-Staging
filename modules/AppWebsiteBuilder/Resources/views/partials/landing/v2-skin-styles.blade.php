{{-- V2 skin personality only: sections, type, dividers, imagery — not cards, buttons, or hero/nav/h1 overlays. --}}
<style>
    /* Corporate: formal bands, tight uppercase eyebrows, rule dividers, framed photos. */
    .lp-landing.lp-v2.lp-skin-corporate :where(#about, #services, #content) {
        background: color-mix(in srgb, var(--lp-brand) 5%, var(--lp-bg));
    }

    .lp-landing.lp-v2.lp-skin-corporate .lp-section-eyebrow {
        letter-spacing: 0.2em;
        text-transform: uppercase;
        font-size: 0.7rem;
    }

    .lp-landing.lp-v2.lp-skin-corporate :where(#about, #services) > .mx-auto > h2::after {
        content: '';
        display: block;
        width: 3rem;
        height: 2px;
        margin-top: 0.75rem;
        background: color-mix(in srgb, var(--lp-brand) 75%, var(--lp-border));
    }

    .lp-landing.lp-v2.lp-skin-corporate :where(.lp-hero-overlap-img, .lp-section-inline-img, section#about img) {
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--lp-brand) 25%, var(--lp-border));
    }

    .lp-landing.lp-v2.lp-skin-corporate :where(#about, #services, #faq) {
        padding-block: calc(var(--lp-section-y) * 0.92);
    }

    /* Modern: plain surfaces, calm type, airy spacing — the default “clean SaaS” rhythm. */
    .lp-landing.lp-v2.lp-skin-modern :where(#about, #services, #content, #faq) {
        background: var(--lp-bg);
    }

    .lp-landing.lp-v2.lp-skin-modern .lp-section-eyebrow {
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 600;
    }

    .lp-landing.lp-v2.lp-skin-modern :where(#about, #services) {
        padding-block: calc(var(--lp-section-y) * 1.05);
    }

  /* SaaS: cool slab bands, technical eyebrows, thin gradient rules. */
    .lp-landing.lp-v2.lp-skin-saas :where(#about, #services, #content) {
        background: linear-gradient(
            180deg,
            color-mix(in srgb, var(--lp-brand) 6%, var(--lp-surface)) 0%,
            var(--lp-bg) 42%,
            var(--lp-bg) 100%
        );
    }

    .lp-landing.lp-v2.lp-skin-saas .lp-section-eyebrow {
        letter-spacing: 0.14em;
        font-variant-numeric: tabular-nums;
    }

    .lp-landing.lp-v2.lp-skin-saas :where(#services, #content) > .mx-auto > h2::after {
        content: '';
        display: block;
        width: 100%;
        max-width: 12rem;
        height: 1px;
        margin-top: 0.65rem;
        background: linear-gradient(90deg, var(--lp-brand), transparent);
    }

    .lp-landing.lp-v2.lp-skin-saas :where(.lp-hero-overlap-img, section#about img) {
        box-shadow: 0 12px 32px -20px color-mix(in srgb, var(--lp-brand) 40%, transparent);
    }

    /* Pulse: bold accent stripe, energetic eyebrows, dense spacing. */
    .lp-landing.lp-v2.lp-skin-pulse :where(#about, #services, #faq) {
        border-inline-start: 4px solid color-mix(in srgb, var(--lp-brand) 80%, var(--lp-border));
        padding-inline-start: max(0px, calc(var(--lp-section-y) * 0.15));
        background: color-mix(in srgb, var(--lp-brand-secondary) 8%, var(--lp-bg));
    }

    .lp-landing.lp-v2.lp-skin-pulse .lp-section-eyebrow {
        letter-spacing: 0.06em;
        font-weight: 700;
        font-style: italic;
    }

    .lp-landing.lp-v2.lp-skin-pulse :where(#services) > .mx-auto > h2::after {
        content: '';
        display: block;
        width: 4rem;
        height: 4px;
        margin-top: 0.5rem;
        background: var(--lp-brand);
    }

    .lp-landing.lp-v2.lp-skin-pulse :where(#about, #services, #contact) {
        padding-block: calc(var(--lp-section-y) * 0.88);
    }

    /* Glass: frosted section washes, wide light eyebrows, soft imagery. */
    .lp-landing.lp-v2.lp-skin-glass :where(#about, #services, #content) {
        background: color-mix(in srgb, var(--lp-surface) 88%, var(--lp-brand) 12%);
        backdrop-filter: blur(8px);
    }

    .lp-landing.lp-v2.lp-skin-glass .lp-section-eyebrow {
        letter-spacing: 0.18em;
        font-weight: 500;
        opacity: 0.9;
    }

    .lp-landing.lp-v2.lp-skin-glass :where(.lp-hero-overlap-img, .lp-section-inline-img) {
        box-shadow: 0 20px 50px -28px color-mix(in srgb, var(--lp-brand) 35%, transparent);
    }

    /* Marketplace: warm alternating bands, playful eyebrows. */
    .lp-landing.lp-v2.lp-skin-marketplace :where(#about, #highlights, #content) {
        background: color-mix(in srgb, var(--lp-brand) 8%, var(--lp-surface));
    }

    .lp-landing.lp-v2.lp-skin-marketplace .lp-section-eyebrow {
        letter-spacing: 0.08em;
        font-weight: 800;
    }

    /* Luxury: minimal bands, wide serene headings, hairline rules. */
    .lp-landing.lp-v2.lp-skin-luxury :where(#about, #services) {
        background: var(--lp-bg);
    }

    .lp-landing.lp-v2.lp-skin-luxury .lp-section-eyebrow {
        letter-spacing: 0.22em;
        text-transform: uppercase;
        font-weight: 400;
    }

    .lp-landing.lp-v2.lp-skin-luxury :where(#about) > .mx-auto > h2::after {
        content: '';
        display: block;
        width: 2.5rem;
        height: 1px;
        margin: 0.75rem auto 0;
        background: color-mix(in srgb, var(--lp-brand) 50%, var(--lp-border));
    }

    /* Studio: editorial gradient bands, centered label, lifted imagery. */
    .lp-landing.lp-v2.lp-skin-studio :where(#services, .lp-page-values, #contact-form) {
        background: linear-gradient(
            180deg,
            color-mix(in srgb, var(--lp-brand) 5%, var(--lp-surface)) 0%,
            var(--lp-bg) 55%
        );
    }

    .lp-landing.lp-v2.lp-skin-studio .lp-section-eyebrow {
        letter-spacing: 0.24em;
        text-transform: uppercase;
        text-align: center;
        display: block;
    }

    .lp-landing.lp-v2.lp-skin-studio :where(section#about img, .lp-generic-bleed-media img) {
        box-shadow: 0 24px 48px -28px color-mix(in srgb, var(--lp-brand-secondary) 45%, transparent);
    }

    .lp-landing.lp-v2.lp-skin-studio :where(#about, #services) {
        padding-block: calc(var(--lp-section-y) * 1.08);
    }
</style>