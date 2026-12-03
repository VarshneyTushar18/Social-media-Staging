{{-- Prompt-only: extend layout.skin across home + subpages (uses frozen --lp-brand tokens). --}}
<style>
    /* —— Shared prompt subpage rhythm —— */
    .lp-landing.lp-theme-prompt .lp-subpage-intro h1 {
        text-wrap: balance;
    }

    .lp-landing.lp-theme-prompt .lp-cta:focus-visible {
        outline: 2px solid color-mix(in srgb, var(--lp-brand) 70%, #fff);
        outline-offset: 3px;
    }

    .lp-landing.lp-theme-prompt a:focus-visible:not(.lp-btn-primary):not(.lp-cta) {
        outline: 2px solid color-mix(in srgb, var(--lp-brand) 55%, #64748b);
        outline-offset: 2px;
        border-radius: 0.25rem;
    }

    /* —— Corporate —— */
    .lp-landing.lp-theme-prompt.lp-skin-corporate .lp-subpage-intro h1 {
        letter-spacing: -0.02em;
        text-transform: uppercase;
        font-weight: 800;
    }

    .lp-landing.lp-theme-prompt.lp-skin-corporate :is(.lp-brand-card, .lp-contact-form-card, .lp-contact-reach) {
        border-top: 3px solid var(--lp-brand);
        box-shadow: 0 18px 40px -24px rgba(15, 23, 42, 0.35);
    }

    .lp-landing.lp-theme-prompt.lp-skin-corporate .lp-cta {
        border-radius: 0.5rem;
    }

    /* —— Marketplace —— */
    .lp-landing.lp-theme-prompt.lp-skin-marketplace .lp-subpage-intro h1 {
        font-weight: 800;
        line-height: 1.08;
    }

    .lp-landing.lp-theme-prompt.lp-skin-marketplace :is(.lp-brand-card, .lp-service-card) {
        border-radius: 1.25rem;
        box-shadow: 0 16px 32px -20px color-mix(in srgb, var(--lp-brand) 28%, transparent);
    }

    .lp-landing.lp-theme-prompt.lp-skin-marketplace .lp-brand-band {
        border-radius: 0;
    }

    /* —— SaaS —— */
    .lp-landing.lp-theme-prompt.lp-skin-saas .lp-subpage-intro h1 {
        font-weight: 700;
        letter-spacing: -0.035em;
    }

    .lp-landing.lp-theme-prompt.lp-skin-saas .lp-cta {
        border-radius: 9999px;
        box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.12), 0 16px 32px -14px color-mix(in srgb, var(--lp-brand) 55%, transparent);
    }

    .lp-landing.lp-theme-prompt.lp-skin-saas .lp-brand-band {
        border-radius: 0;
    }

    /* —— Glass —— */
    .lp-landing.lp-theme-prompt.lp-skin-glass .lp-brand-card,
    .lp-landing.lp-theme-prompt.lp-skin-glass .lp-contact-form-card {
        background: color-mix(in srgb, var(--lp-brand) 3%, rgb(255 255 255 / 0.82));
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid color-mix(in srgb, var(--lp-brand) 18%, rgb(255 255 255 / 0.35));
    }

    .lp-landing.lp-theme-prompt.lp-skin-glass .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
        backdrop-filter: blur(6px) saturate(1.08);
        -webkit-backdrop-filter: blur(6px) saturate(1.08);
    }

    /* —— Luxury —— */
    .lp-landing.lp-theme-prompt.lp-skin-luxury .lp-subpage-intro h1 {
        font-weight: 300;
        letter-spacing: 0.04em;
    }

    .lp-landing.lp-theme-prompt.lp-skin-luxury .lp-cta {
        border-radius: 0;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-size: 0.7rem;
    }

    .lp-landing.lp-theme-prompt.lp-skin-luxury .lp-subpage-intro img {
        border-radius: 0.25rem;
    }

    /* —— Studio (editorial, image-forward) —— */
    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-section-eyebrow,
    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-subpage-intro .text-xs.font-bold.uppercase {
        letter-spacing: 0.2em;
        font-size: 0.7rem;
        color: var(--lp-brand);
    }

    .lp-landing.lp-theme-prompt.lp-skin-studio section#services.lp-services-section,
    .lp-landing.lp-theme-prompt.lp-skin-studio #contact-form,
    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-page-values {
        background: linear-gradient(180deg, color-mix(in srgb, var(--lp-brand) 4%, #f8fafc) 0%, #ffffff 100%);
    }

    .lp-landing.lp-theme-prompt.lp-skin-studio :is(.lp-brand-card, .lp-highlight-icon-card, .lp-service-card) {
        border-radius: 1rem;
        border: 1px solid color-mix(in srgb, var(--lp-brand) 12%, #e2e8f0);
        box-shadow: 0 22px 44px -28px rgba(15, 23, 42, 0.28);
    }

    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-subpage-intro img,
    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-generic-bleed-media img {
        box-shadow: 0 28px 48px -24px rgba(15, 23, 42, 0.35);
    }

    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-brand-band {
        border-radius: 0;
    }

    /* —— Pulse —— */
    .lp-landing.lp-theme-prompt.lp-skin-pulse .lp-subpage-intro h1 em,
    .lp-landing.lp-theme-prompt.lp-skin-pulse .lp-brand-band h2 em {
        font-style: italic;
        color: color-mix(in srgb, var(--lp-brand) 80%, #fff);
    }

    .lp-landing.lp-theme-prompt.lp-skin-pulse .lp-cta {
        border-radius: 9999px;
        font-weight: 700;
    }

    /* —— Modern (restrained, token-driven) —— */
    .lp-landing.lp-theme-prompt.lp-skin-modern #home .lp-hero-overlay,
    .lp-landing.lp-theme-prompt.lp-skin-modern .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
        background: linear-gradient(
            120deg,
            color-mix(in srgb, var(--lp-brand) 22%, #f8fafc) 0%,
            color-mix(in srgb, var(--lp-brand) 8%, #ffffff) 45%,
            transparent 78%
        );
    }

    .lp-landing.lp-theme-prompt.lp-skin-modern .lp-subpage-intro h1,
    .lp-landing.lp-theme-prompt.lp-skin-modern #home h1 {
        font-weight: 600;
        letter-spacing: -0.025em;
    }

    .lp-landing.lp-theme-prompt.lp-skin-modern .lp-section-eyebrow {
        letter-spacing: 0.14em;
        color: color-mix(in srgb, var(--lp-brand) 65%, #64748b);
    }

    .lp-landing.lp-theme-prompt.lp-skin-modern :is(.lp-brand-card, .lp-contact-form-card, .lp-highlight-check-item) {
        border-radius: 0.75rem;
        border-color: color-mix(in srgb, var(--lp-brand) 14%, #e2e8f0);
        box-shadow: 0 10px 30px -22px color-mix(in srgb, var(--lp-brand) 35%, #0f172a);
    }

    .lp-landing.lp-theme-prompt.lp-skin-modern .lp-cta {
        border-radius: 0.65rem;
        font-weight: 600;
        box-shadow: 0 8px 20px -12px color-mix(in srgb, var(--lp-brand) 45%, transparent);
    }

    .lp-landing.lp-theme-prompt.lp-skin-modern .lp-brand-band {
        border-radius: 0;
    }

    /* Subpage banner overlays: studio + modern join other skins */
    .lp-landing.lp-theme-prompt.lp-skin-studio .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 82%, rgba(15, 23, 42, 0.5)) 0%,
            color-mix(in srgb, var(--lp-brand) 42%, transparent) 40%,
            transparent 72%
        );
    }

    @container lp (max-width: 52rem) {
        .lp-landing.lp-theme-prompt .lp-subpage-banner--has-bg {
            min-height: 15rem;
        }

        .lp-landing.lp-theme-prompt .lp-subpage-banner-bg {
            object-position: center 28%;
        }
    }

    @container lp (max-width: 28rem) {
        .lp-landing.lp-theme-prompt .lp-subpage-intro h1 {
            font-size: 1.65rem;
            line-height: 1.2;
        }

        .lp-landing.lp-theme-prompt .lp-brand-card,
        .lp-landing.lp-theme-prompt .lp-contact-form-card {
            max-width: 100%;
        }
    }
</style>