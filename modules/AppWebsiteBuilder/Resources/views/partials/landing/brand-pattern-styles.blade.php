<style>
    .lp-landing .lp-brand-gradient-fill {
        background: linear-gradient(
            135deg,
            color-mix(in srgb, var(--lp-brand) 28%, var(--lp-brand-secondary)) 0%,
            var(--lp-brand-secondary) 52%,
            color-mix(in srgb, var(--lp-brand) 15%, #0f172a) 100%
        );
    }

    .lp-landing .lp-brand-band {
        background: linear-gradient(
            135deg,
            color-mix(in srgb, var(--lp-brand) 28%, var(--lp-brand-secondary)) 0%,
            var(--lp-brand-secondary) 52%,
            color-mix(in srgb, var(--lp-brand) 15%, #0f172a) 100%
        );
        color: #fff;
        border-color: color-mix(in srgb, var(--lp-brand) 22%, rgb(148 163 184 / 0.35));
    }

    .lp-landing .lp-contact-gradient-panel {
        color: #fff;
    }

    .lp-landing .lp-contact-gradient-panel h2 {
        color: #fff;
    }

    .lp-landing .lp-contact-gradient-panel .lp-contact-lead {
        color: rgb(255 255 255 / 0.88);
    }

    .lp-landing .lp-contact-gradient-panel .lp-contact-chip {
        background-color: rgb(255 255 255 / 0.12);
        border: 1px solid rgb(255 255 255 / 0.22);
        color: #fff;
    }

    /* FAQ split — contact CTA: show photo + warm scrim (image and copy both visible). */
    .lp-landing .lp-home-cta-split__scrim {
        background: linear-gradient(
            120deg,
            color-mix(in srgb, var(--lp-brand-secondary) 62%, rgba(15, 23, 42, 0.32)) 0%,
            color-mix(in srgb, var(--lp-brand) 36%, rgba(15, 23, 42, 0.2)) 48%,
            color-mix(in srgb, var(--lp-brand-secondary) 18%, transparent) 78%
        );
        backdrop-filter: blur(2px) saturate(1.05);
        -webkit-backdrop-filter: blur(2px) saturate(1.05);
    }

    .lp-landing .lp-home-cta-split:not(:has(.lp-home-cta-split__photo)) .lp-brand-gradient-fill {
        opacity: 1;
    }

    .lp-landing .lp-home-cta-split:not(:has(.lp-home-cta-split__photo)) .lp-home-cta-split__scrim {
        background: linear-gradient(
            145deg,
            color-mix(in srgb, var(--lp-brand-secondary) 78%, rgba(15, 23, 42, 0.45)) 0%,
            color-mix(in srgb, var(--lp-brand) 45%, rgba(15, 23, 42, 0.3)) 100%
        );
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
    }

    .lp-landing .lp-faq-contact-split .lp-home-cta-split .lp-contact-lead,
    .lp-landing .lp-faq-contact-split .lp-home-cta-split h2 {
        text-shadow: 0 1px 2px rgb(15 23 42 / 0.35), 0 4px 14px rgb(15 23 42 / 0.28);
    }

    .lp-landing .lp-brand-footer {
        background: linear-gradient(
            135deg,
            color-mix(in srgb, var(--lp-brand) 28%, var(--lp-brand-secondary)) 0%,
            var(--lp-brand-secondary) 52%,
            color-mix(in srgb, var(--lp-brand) 15%, #0f172a) 100%
        );
        border-color: color-mix(in srgb, var(--lp-brand) 22%, rgb(255 255 255 / 0.12));
        color: #fff;
    }

    .lp-landing .lp-brand-footer a {
        transition: color 0.15s ease, opacity 0.15s ease;
    }

    .lp-landing .lp-brand-footer a:hover {
        color: color-mix(in srgb, var(--lp-brand) 55%, #fff);
    }

    .lp-landing .lp-brand-footer .lp-footer-social a {
        color: color-mix(in srgb, var(--lp-brand) 40%, #fff);
    }

    .lp-landing .lp-brand-footer .lp-footer-social a:hover {
        color: color-mix(in srgb, var(--lp-brand) 78%, #fff);
    }

    .lp-landing .lp-brand-footer .lp-footer-social span {
        color: rgb(255 255 255 / 0.35);
    }

    .lp-landing .lp-brand-section {
        background-color: color-mix(in srgb, var(--lp-brand) 5%, #f8fafc);
        border-color: color-mix(in srgb, var(--lp-brand) 14%, #e2e8f0);
    }

    .lp-landing .lp-contact-section {
        background-color: color-mix(in srgb, var(--lp-brand) 5%, #f8fafc);
        border-color: color-mix(in srgb, var(--lp-brand) 14%, #e2e8f0);
    }

    .lp-landing .lp-brand-card {
        border-color: color-mix(in srgb, var(--lp-brand) 16%, #e2e8f0);
        background-color: color-mix(in srgb, var(--lp-brand) 7%, #fff);
    }

    /* AI prompt sites: branded cards (border, fill, shadow) aligned to site palette */
    .lp-landing.lp-theme-prompt :is(
        .lp-service-card.border,
        .lp-service-square-card,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-highlight-stat-card
    ) {
        border-color: color-mix(in srgb, var(--lp-brand) 26%, #e2e8f0) !important;
        background: linear-gradient(
            168deg,
            color-mix(in srgb, var(--lp-brand) 9%, #ffffff) 0%,
            color-mix(in srgb, var(--lp-brand-secondary) 6%, #ffffff) 42%,
            #ffffff 100%
        ) !important;
        box-shadow:
            0 1px 2px color-mix(in srgb, var(--lp-brand) 10%, rgb(15 23 42 / 0.04)),
            0 10px 28px -14px color-mix(in srgb, var(--lp-brand) 32%, transparent);
        transition: border-color 0.2s ease, box-shadow 0.22s ease, transform 0.22s ease;
    }

    .lp-landing.lp-theme-prompt :is(
        .lp-service-card.border,
        .lp-service-square-card,
        .lp-brand-card,
        .lp-contact-form-card
    ):hover {
        border-color: color-mix(in srgb, var(--lp-brand) 48%, #cbd5e1) !important;
        box-shadow:
            0 4px 8px -4px color-mix(in srgb, var(--lp-brand) 18%, rgb(15 23 42 / 0.08)),
            0 18px 36px -18px color-mix(in srgb, var(--lp-brand) 40%, transparent);
        transform: translateY(-2px);
    }

    .lp-landing.lp-theme-prompt :is(
        .lp-service-square-card,
        .lp-brand-card,
        .lp-contact-form-card
    ) {
        position: relative;
        overflow: hidden;
    }

    .lp-landing.lp-theme-prompt :is(
        .lp-service-square-card,
        .lp-brand-card,
        .lp-contact-form-card
    )::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 3px;
        background: linear-gradient(
            90deg,
            var(--lp-brand) 0%,
            color-mix(in srgb, var(--lp-brand-secondary) 85%, var(--lp-brand)) 100%
        );
        opacity: 0.92;
        pointer-events: none;
    }

    .lp-landing.lp-theme-prompt .lp-service-card.border:not(.lp-service-square-card)::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: linear-gradient(180deg, var(--lp-brand), var(--lp-brand-secondary));
        opacity: 0.9;
        pointer-events: none;
    }

    .lp-landing.lp-theme-prompt .lp-service-card.border:not(.lp-service-square-card) {
        position: relative;
        overflow: hidden;
    }

    .lp-landing.lp-theme-prompt .lp-section-eyebrow {
        color: color-mix(in srgb, var(--lp-brand) 72%, #475569) !important;
        letter-spacing: 0.12em;
    }

    .lp-landing.lp-theme-prompt #content .text-xs.font-bold.uppercase.tracking-widest.text-slate-500 {
        color: color-mix(in srgb, var(--lp-brand) 70%, #64748b) !important;
    }

    .lp-landing.lp-theme-prompt.lp-card_style-flat :is(
        .lp-service-card.border,
        .lp-service-square-card,
        .lp-brand-card,
        .lp-contact-form-card
    ) {
        box-shadow: none !important;
        transform: none !important;
    }

    .lp-landing.lp-theme-prompt.lp-card_style-flat :is(
        .lp-service-card.border,
        .lp-service-square-card,
        .lp-brand-card
    ):hover {
        box-shadow: none !important;
        transform: none !important;
        border-color: color-mix(in srgb, var(--lp-brand) 38%, #e2e8f0) !important;
    }

    .lp-landing.lp-theme-prompt.lp-card_style-elevated :is(
        .lp-service-card.border,
        .lp-service-square-card,
        .lp-brand-card,
        .lp-contact-form-card
    ) {
        box-shadow:
            0 2px 4px color-mix(in srgb, var(--lp-brand) 12%, rgb(15 23 42 / 0.06)),
            0 20px 40px -16px color-mix(in srgb, var(--lp-brand) 38%, rgb(15 23 42 / 0.2)) !important;
    }

    .lp-landing.lp-theme-prompt.lp-card_style-glass:not(.lp-surface-dark) :is(
        .lp-service-card.border,
        .lp-service-square-card,
        .lp-brand-card
    ) {
        background: linear-gradient(
            145deg,
            color-mix(in srgb, var(--lp-brand) 12%, rgb(255 255 255 / 0.92)) 0%,
            rgb(255 255 255 / 0.78) 100%
        ) !important;
        backdrop-filter: blur(10px);
        border-color: color-mix(in srgb, var(--lp-brand) 30%, rgb(255 255 255 / 0.65)) !important;
    }

    .lp-landing.lp-theme-prompt details.lp-brand-card[open] {
        background: linear-gradient(
            168deg,
            color-mix(in srgb, var(--lp-brand) 11%, #ffffff) 0%,
            #ffffff 100%
        ) !important;
        border-color: color-mix(in srgb, var(--lp-brand) 36%, #e2e8f0) !important;
    }

    .lp-landing .lp-brand-accent {
        color: var(--lp-brand);
    }

    .lp-landing.lp-theme-prompt .lp-cta,
    .lp-landing.lp-theme-prompt .lp-btn-primary,
    .lp-landing.lp-theme-prompt .lp-contact-submit {
        background: var(--lp-btn-primary);
        color: var(--lp-btn-primary-text);
    }

    .lp-landing.lp-theme-prompt .lp-cta:hover,
    .lp-landing.lp-theme-prompt .lp-btn-primary:hover,
    .lp-landing.lp-theme-prompt .lp-contact-submit:hover {
        background: var(--lp-btn-hover);
        color: var(--lp-btn-primary-text);
    }

    .lp-landing.lp-theme-prompt .lp-cta:focus-visible,
    .lp-landing.lp-theme-prompt .lp-btn-primary:focus-visible,
    .lp-landing.lp-theme-prompt .lp-contact-submit:focus-visible {
        outline: 2px solid var(--lp-accent);
        outline-offset: 2px;
    }

    .lp-landing .lp-brand-icon-fill {
        background: var(--lp-btn-primary, var(--lp-brand));
        color: var(--lp-btn-primary-text, #ffffff);
    }

    .lp-landing.lp-theme-prompt .lp-generic-section {
        background-color: var(--lp-bg);
        border-color: var(--lp-border);
    }

    .lp-landing.lp-theme-prompt .lp-generic-section .lp-generic-heading {
        color: var(--lp-heading);
    }

    .lp-landing.lp-theme-prompt .lp-generic-section .lp-generic-body {
        color: var(--lp-text);
    }

    .lp-landing.lp-theme-prompt .lp-generic-section a:not(.lp-btn-primary):not(.lp-cta) {
        color: var(--lp-link);
    }

    .lp-landing.lp-theme-prompt .lp-generic-section a:not(.lp-btn-primary):not(.lp-cta):hover {
        color: var(--lp-link-hover);
    }

    /* AI sites: neutral nav chrome (readable on every page theme); CTA keeps brand color */
    .lp-landing .lp-site-nav--standard {
        margin: 0 !important;
        border-radius: 0 !important;
        background-color: rgb(255 255 255 / 0.98) !important;
        border-bottom: 1px solid #e2e8f0 !important;
        color: #0f172a !important;
        box-shadow: 0 1px 3px rgb(15 23 42 / 0.06);
    }

    .lp-landing .lp-site-nav--standard .lp-site-brand-name {
        color: #0f172a !important;
    }

    .lp-landing .lp-site-nav .lp-site-brand-logo {
        display: flex;
        align-items: center;
        line-height: 0;
    }

    .lp-landing .lp-brand-footer .lp-site-footer-logo {
        line-height: 0;
    }

    .lp-landing .lp-site-nav--standard .lp-nav-desktop > a:not(.lp-nav-desktop-cta) {
        color: #475569 !important;
    }

    .lp-landing .lp-site-nav--standard .lp-nav-desktop > a:not(.lp-nav-desktop-cta):hover {
        color: #0f172a !important;
    }

    .lp-landing .lp-site-nav--standard .lp-nav-toggle {
        border-color: #e2e8f0 !important;
        color: #334155 !important;
    }

    .lp-landing .lp-site-nav--standard .lp-nav-desktop-cta {
        color: #fff !important;
    }

    .lp-landing #home:not(.lp-hero-has-bg) {
        background: linear-gradient(
            145deg,
            var(--lp-brand),
            color-mix(in srgb, var(--lp-brand-secondary) 85%, #0f172a)
        );
    }

    .lp-landing #home:not(.lp-hero-has-bg) .lp-hero-overlay--brand.lp-hero-overlay--default {
        background: linear-gradient(
            to bottom,
            color-mix(in srgb, var(--lp-brand-secondary) 94%, #000),
            color-mix(in srgb, var(--lp-brand) 35%, var(--lp-brand-secondary))
        );
    }

    .lp-landing #home:not(.lp-hero-has-bg) .lp-hero-overlay--brand.lp-hero-overlay--banner {
        background: linear-gradient(
            to right,
            color-mix(in srgb, var(--lp-brand-secondary) 95%, #000),
            color-mix(in srgb, var(--lp-brand) 40%, var(--lp-brand-secondary))
        );
    }

    /* Photo hero: brand tint + light blur behind overlay (image stays visible on the right). */
    .lp-landing #home.lp-hero-has-bg .lp-hero-overlay {
        backdrop-filter: blur(5px) saturate(1.08);
        -webkit-backdrop-filter: blur(5px) saturate(1.08);
    }

    .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--default {
        background: linear-gradient(
            to bottom,
            color-mix(in srgb, var(--lp-brand-secondary) 64%, rgba(15, 23, 42, 0.35)) 0%,
            color-mix(in srgb, var(--lp-brand) 28%, transparent) 48%,
            color-mix(in srgb, var(--lp-brand-secondary) 22%, transparent) 100%
        );
    }

    .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--banner {
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 86%, rgba(15, 23, 42, 0.5)) 0%,
            color-mix(in srgb, var(--lp-brand) 50%, transparent) 34%,
            color-mix(in srgb, var(--lp-brand) 14%, transparent) 54%,
            transparent 74%
        );
    }

    .lp-landing.lp-skin-corporate #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-marketplace #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-saas #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-glass #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-luxury #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-pulse #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-studio #home.lp-hero-has-bg .lp-hero-overlay,
    .lp-landing.lp-skin-modern #home.lp-hero-has-bg .lp-hero-overlay {
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 84%, rgba(15, 23, 42, 0.48)) 0%,
            color-mix(in srgb, var(--lp-brand) 38%, transparent) 38%,
            transparent 66%
        );
    }

    .lp-landing .lp-nav-mobile-backdrop {
        background-color: color-mix(in srgb, var(--lp-brand-secondary) 55%, transparent);
    }

    .lp-landing .lp-subpage-intro h1 {
        color: inherit;
    }

    .lp-landing .lp-subpage-banner--has-bg {
        min-height: 17.5rem;
    }

    @container lp (min-width: 36rem) {
        .lp-landing .lp-subpage-banner--has-bg {
            min-height: 20rem;
        }
    }

    @container lp (min-width: 56rem) {
        .lp-landing .lp-subpage-banner--has-bg {
            min-height: 23rem;
        }

        .lp-landing .lp-subpage-banner--has-bg .lp-subpage-intro {
            min-height: 14rem;
            justify-content: center;
        }
    }

    .lp-landing .lp-subpage-banner-media {
        min-height: 100%;
    }

    .lp-landing .lp-subpage-banner-bg {
        min-height: 100%;
        object-position: center 32%;
    }

    @container lp (min-width: 56rem) {
        .lp-landing .lp-subpage-banner-bg {
            object-position: 72% 42%;
        }
    }

    .lp-landing .lp-subpage-banner-img {
        object-position: center top;
    }

    /* Photo subpage banner (About, Blog): same idea as home hero — lighter scrim + less blur. */
    .lp-landing .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
        backdrop-filter: blur(3px) saturate(1.06);
        -webkit-backdrop-filter: blur(3px) saturate(1.06);
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 86%, rgba(15, 23, 42, 0.5)) 0%,
            color-mix(in srgb, var(--lp-brand) 50%, transparent) 34%,
            color-mix(in srgb, var(--lp-brand) 14%, transparent) 54%,
            transparent 74%
        );
    }

    .lp-landing.lp-skin-corporate .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-marketplace .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-saas .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-glass .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-luxury .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-pulse .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-studio .lp-subpage-banner--has-bg .lp-subpage-banner-overlay,
    .lp-landing.lp-skin-modern .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
        background: linear-gradient(
            100deg,
            color-mix(in srgb, var(--lp-brand-secondary) 84%, rgba(15, 23, 42, 0.48)) 0%,
            color-mix(in srgb, var(--lp-brand) 38%, transparent) 38%,
            transparent 66%
        );
    }

    @media (min-width: 1024px) {
        .lp-landing:not(.lp-embed-card) .lp-subpage-banner--has-bg {
            min-height: 24rem;
        }

        .lp-landing:not(.lp-embed-card) .lp-subpage-banner-bg {
            object-position: 70% 40%;
        }
    }

    /* Narrow columns (mobile/tablet): light blur + left scrim (photo stays visible; text-shadow helps copy). */
    @container lp (max-width: 52rem) {
        .lp-landing #home.lp-hero-has-bg .lp-hero-overlay {
            backdrop-filter: blur(3px) saturate(1.05);
            -webkit-backdrop-filter: blur(3px) saturate(1.05);
        }

        .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--banner,
        .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--default,
        .lp-landing.lp-skin-corporate #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-marketplace #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-saas #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-glass #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-luxury #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-pulse #home.lp-hero-has-bg .lp-hero-overlay {
            background: linear-gradient(
                100deg,
                color-mix(in srgb, var(--lp-brand-secondary) 78%, rgba(15, 23, 42, 0.48)) 0%,
                color-mix(in srgb, var(--lp-brand) 50%, rgba(15, 23, 42, 0.32)) 36%,
                color-mix(in srgb, var(--lp-brand) 22%, transparent) 58%,
                color-mix(in srgb, var(--lp-brand) 8%, transparent) 76%,
                transparent 92%
            );
        }

        .lp-landing .lp-subpage-banner--has-bg .lp-subpage-banner-overlay {
            backdrop-filter: blur(2px) saturate(1.04);
            -webkit-backdrop-filter: blur(2px) saturate(1.04);
            background: linear-gradient(
                100deg,
                color-mix(in srgb, var(--lp-brand-secondary) 76%, rgba(15, 23, 42, 0.46)) 0%,
                color-mix(in srgb, var(--lp-brand) 46%, rgba(15, 23, 42, 0.3)) 38%,
                color-mix(in srgb, var(--lp-brand) 16%, transparent) 62%,
                transparent 88%
            );
        }
    }

    @container lp (max-width: 28rem) {
        .lp-landing #home.lp-hero-has-bg .lp-hero-overlay {
            backdrop-filter: blur(2px) saturate(1.04);
            -webkit-backdrop-filter: blur(2px) saturate(1.04);
        }

        .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--banner,
        .lp-landing #home.lp-hero-has-bg .lp-hero-overlay--brand.lp-hero-overlay--default,
        .lp-landing.lp-skin-corporate #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-marketplace #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-saas #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-glass #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-luxury #home.lp-hero-has-bg .lp-hero-overlay,
        .lp-landing.lp-skin-pulse #home.lp-hero-has-bg .lp-hero-overlay {
            background: linear-gradient(
                100deg,
                color-mix(in srgb, var(--lp-brand-secondary) 82%, rgba(15, 23, 42, 0.52)) 0%,
                color-mix(in srgb, var(--lp-brand) 54%, rgba(15, 23, 42, 0.36)) 40%,
                color-mix(in srgb, var(--lp-brand) 26%, transparent) 62%,
                color-mix(in srgb, var(--lp-brand) 10%, transparent) 80%,
                transparent 94%
            );
        }
    }

    /* Full-width hero and subpage photo banners: no rounded card corners. */
    .lp-landing #home,
    .lp-landing #home :is(.lp-hero-media, .lp-hero-bg, .lp-hero-overlay),
    .lp-landing .lp-subpage-banner--has-bg,
    .lp-landing .lp-subpage-banner--has-bg :is(.lp-subpage-banner-media, .lp-subpage-banner-bg, .lp-subpage-banner-overlay),
    .lp-landing :is(.lp-contact-gradient-panel, .lp-home-cta-split, .lp-services-cta-split) {
        border-radius: 0 !important;
    }
</style>