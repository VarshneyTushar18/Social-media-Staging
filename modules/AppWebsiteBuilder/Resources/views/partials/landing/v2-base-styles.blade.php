{{-- Design v2 base layer only. Scoped under .lp-v2; skin partials keep hero/nav/h1/CTA shape. --}}
<style>
    .lp-landing.lp-v2 {
        font-family: var(--lp-font-body, system-ui, sans-serif);
        color: var(--lp-text, inherit);
    }

    .lp-landing.lp-v2 :where(h1, h2, h3, h4, .lp-section-eyebrow) {
        font-family: var(--lp-font-heading, system-ui, sans-serif);
        color: var(--lp-heading, inherit);
        text-wrap: balance;
    }

    .lp-landing.lp-v2 h1 {
        font-size: clamp(2rem, 4.5vw + 0.75rem, 3.25rem);
        line-height: 1.12;
    }

    .lp-landing.lp-v2 #home h1.lp-hero-headline--compact {
        font-size: clamp(1.65rem, 3.2vw + 0.5rem, 2.5rem);
        line-height: 1.15;
    }

    .lp-landing.lp-v2 h2 {
        font-size: clamp(1.5rem, 2.5vw + 0.5rem, 2.125rem);
        line-height: 1.2;
    }

    .lp-landing.lp-v2 :where(p, li, .lp-contact-lead) {
        font-size: clamp(1rem, 0.25vw + 0.95rem, 1.0625rem);
        line-height: 1.6;
        max-width: 65ch;
    }

    .lp-landing.lp-v2.lp-heading_weight-bold :where(h1, h2) {
        font-weight: 800;
    }

    .lp-landing.lp-v2.lp-heading_weight-black :where(h1, h2) {
        font-weight: 900;
    }

    .lp-landing.lp-v2 :where(#about, #services, #content, #faq, #contact, #contact-form, .lp-brand-section, .lp-generic-section) {
        padding-block: var(--lp-section-y, clamp(2.5rem, 5vw, 4rem));
    }

    .lp-landing.lp-v2 :where(.mx-auto.max-w-5xl, .max-w-5xl.mx-auto) {
        max-width: min(var(--lp-container, 72rem), 100%);
    }

    .lp-landing.lp-v2 :where(.lp-cta, .lp-btn-primary, .lp-contact-submit) {
        font-family: var(--lp-font-body, system-ui, sans-serif);
        background: var(--lp-btn-primary);
        color: var(--lp-btn-primary-text);
        min-height: 2.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    @media (prefers-reduced-motion: no-preference) {
        .lp-landing.lp-v2 :where(.lp-cta, .lp-btn-primary, .lp-contact-submit) {
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .lp-landing.lp-v2 :where(.lp-cta, .lp-btn-primary, .lp-contact-submit):hover {
            background: var(--lp-btn-hover);
            transform: translateY(-1px);
        }

        .lp-landing.lp-v2 :where(.lp-cta, .lp-btn-primary, .lp-contact-submit):active {
            background: var(--lp-btn-active);
            transform: translateY(0);
        }
    }

    .lp-landing.lp-v2 :where(.lp-cta, .lp-btn-primary, .lp-contact-submit):focus-visible {
        outline: 2px solid var(--lp-brand);
        outline-offset: 2px;
    }

    .lp-landing.lp-v2 :where(.lp-cta, .lp-btn-primary, .lp-contact-submit):disabled {
        opacity: 0.55;
        cursor: not-allowed;
        transform: none;
    }

    .lp-landing.lp-v2 .lp-contact-field {
        border-radius: var(--lp-radius, 0.75rem);
        border-color: var(--lp-border, #cbd5e1);
        color: var(--lp-text, inherit);
        background-color: var(--lp-bg, #fff);
    }

    .lp-landing.lp-v2 .lp-contact-field:focus {
        outline: none;
        border-color: var(--lp-brand);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--lp-brand) 28%, transparent);
    }

    .lp-landing.lp-v2 .lp-contact-field:invalid:not(:placeholder-shown) {
        border-color: color-mix(in srgb, var(--lp-brand) 55%, #f87171);
    }

    .lp-landing.lp-v2 :where(img[loading], .lp-hero-bg, .lp-hero-overlap-img, .lp-section-inline-img) {
        border-radius: var(--lp-radius-lg, 1rem);
        object-fit: cover;
    }

    .lp-landing.lp-v2 .lp-grid-2,
    .lp-landing.lp-v2 .lp-grid-3,
    .lp-landing.lp-v2 .lp-grid-4,
    .lp-landing.lp-v2 .lp-highlight-grid,
    .lp-landing.lp-v2 .lp-service-square-grid {
        gap: clamp(1rem, 2vw, 1.5rem);
    }

    /* Hero readability on photos — text shadow only (does not replace skin overlays). */
    .lp-landing.lp-v2 #home.lp-hero-has-bg :where(h1, .text-lg, .text-xl, p) {
        text-shadow: 0 1px 2px color-mix(in srgb, var(--lp-brand-secondary) 65%, rgb(15 23 42 / 0.65)),
            0 8px 24px color-mix(in srgb, var(--lp-brand-secondary) 45%, rgb(15 23 42 / 0.35));
    }

    .lp-landing.lp-v2 .lp-site-nav {
        position: sticky;
        top: 0;
    }

    .lp-landing.lp-v2 .lp-nav-toggle,
    .lp-landing.lp-v2 .lp-nav-mobile-panel a {
        min-height: 2.75rem;
        min-width: 2.75rem;
    }

    .lp-landing.lp-v2.lp-surface-dark :where(.lp-brand-card, .lp-service-card, .lp-contact-form-card) {
        background-color: var(--lp-surface, #1e293b);
        color: var(--lp-text, #cbd5e1);
        border-color: var(--lp-border, #334155);
    }

    .lp-landing.lp-v2.lp-surface-dark :where(h1, h2, h3, p, li) {
        color: var(--lp-text, #e2e8f0);
    }

    .lp-landing.lp-v2.lp-surface-dark :where(h1, h2, h3) {
        color: var(--lp-heading, #f8fafc);
    }
</style>