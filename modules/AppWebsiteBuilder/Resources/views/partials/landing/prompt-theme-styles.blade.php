<style>
    /* Light page surfaces: pale nav when not using AI standard bar. */
    .lp-landing.lp-surface-light .lp-site-nav:not(.lp-site-nav--standard),
    .lp-landing.lp-surface-warm .lp-site-nav:not(.lp-site-nav--standard),
    .lp-landing.lp-surface-cool .lp-site-nav:not(.lp-site-nav--standard) {
        color: #0f172a;
    }

    .lp-landing.lp-surface-light .lp-site-nav:not(.lp-site-nav--standard):not(.lp-site-nav--minimal),
    .lp-landing.lp-surface-warm .lp-site-nav:not(.lp-site-nav--standard):not(.lp-site-nav--minimal),
    .lp-landing.lp-surface-cool .lp-site-nav:not(.lp-site-nav--standard):not(.lp-site-nav--minimal) {
        background-color: rgb(255 255 255 / 0.95) !important;
        border-bottom-color: rgb(226 232 240 / 0.9) !important;
    }

    .lp-landing.lp-surface-light .lp-site-nav:not(.lp-site-nav--standard) .lp-site-brand-name,
    .lp-landing.lp-surface-warm .lp-site-nav:not(.lp-site-nav--standard) .lp-site-brand-name,
    .lp-landing.lp-surface-cool .lp-site-nav:not(.lp-site-nav--standard) .lp-site-brand-name {
        color: #0f172a !important;
    }

    .lp-landing.lp-surface-light .lp-site-nav:not(.lp-site-nav--standard) .lp-nav-desktop > a:not([style*="background"]):not(.lp-nav-desktop-cta),
    .lp-landing.lp-surface-warm .lp-site-nav:not(.lp-site-nav--standard) .lp-nav-desktop > a:not([style*="background"]):not(.lp-nav-desktop-cta),
    .lp-landing.lp-surface-cool .lp-site-nav:not(.lp-site-nav--standard) .lp-nav-desktop > a:not([style*="background"]):not(.lp-nav-desktop-cta) {
        color: #475569 !important;
    }

    .lp-landing.lp-surface-light .lp-site-nav:not(.lp-site-nav--standard) .lp-nav-desktop > a:not([style*="background"]):not(.lp-nav-desktop-cta):hover,
    .lp-landing.lp-surface-warm .lp-site-nav:not(.lp-site-nav--standard) .lp-nav-desktop > a:not([style*="background"]):not(.lp-nav-desktop-cta):hover,
    .lp-landing.lp-surface-cool .lp-site-nav:not(.lp-site-nav--standard) .lp-nav-desktop > a:not([style*="background"]):not(.lp-nav-desktop-cta):hover {
        color: #0f172a !important;
    }

    .lp-landing.lp-surface-light .lp-site-nav.lp-site-nav--dark:not(.lp-site-nav--standard),
    .lp-landing.lp-surface-warm .lp-site-nav.lp-site-nav--dark:not(.lp-site-nav--standard),
    .lp-landing.lp-surface-cool .lp-site-nav.lp-site-nav--dark:not(.lp-site-nav--standard) {
        background-color: rgb(255 255 255 / 0.95) !important;
        border-bottom-color: rgb(226 232 240 / 0.9) !important;
        color: #0f172a !important;
    }

    .lp-landing.lp-surface-light .lp-site-nav.lp-site-nav--dark:not(.lp-site-nav--standard) .lp-nav-toggle,
    .lp-landing.lp-surface-warm .lp-site-nav.lp-site-nav--dark:not(.lp-site-nav--standard) .lp-nav-toggle,
    .lp-landing.lp-surface-cool .lp-site-nav.lp-site-nav--dark:not(.lp-site-nav--standard) .lp-nav-toggle {
        border-color: #e2e8f0 !important;
        color: #334155 !important;
    }

    /* Page chrome only — do not repaint #about / #services / #content as full-width dark slabs (conflicts with blades + skin). */
    .lp-landing.lp-surface-dark {
        background-color: #0f172a;
        color: #e2e8f0;
    }

    .lp-landing.lp-surface-dark .lp-brand-footer {
        background: linear-gradient(
            180deg,
            color-mix(in srgb, var(--lp-brand-secondary) 35%, #0f172a) 0%,
            color-mix(in srgb, var(--lp-brand) 20%, #020617) 100%
        );
        border-color: color-mix(in srgb, var(--lp-brand) 25%, rgb(51 65 85));
    }

    /* Light content blocks on dark-surface prompt sites — preserve markup Tailwind + skin (no pale-on-white). */
    .lp-landing.lp-surface-dark :is(
        .lp-brand-section,
        section#services.lp-services-section,
        section.bg-white,
        #faq,
        #contact-form
    ) {
        color: #334155;
    }

    .lp-landing.lp-surface-dark :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-brand-card
    ) {
        background-color: #fff;
        border-color: #e2e8f0;
        color: #334155;
    }

    .lp-landing.lp-surface-dark :is(
        .lp-brand-section,
        section#services.lp-services-section,
        section.bg-white,
        #faq,
        #contact-form,
        .lp-service-card,
        .lp-service-square-card,
        .lp-brand-card
    ) :is(h1, h2, h3, h4, .text-slate-900) {
        color: #0f172a;
    }

    .lp-landing.lp-surface-dark :is(
        .lp-brand-section,
        section#services.lp-services-section,
        section.bg-white,
        #faq,
        #contact-form,
        .lp-service-card,
        .lp-service-square-card,
        .lp-brand-card
    ) :is(p, li, .text-slate-500, .text-slate-600, .text-slate-700) {
        color: #475569;
    }

    .lp-landing.lp-surface-dark section#services.lp-services-section {
        background-color: color-mix(in srgb, var(--lp-brand) 4%, #fff);
    }

    /* Contact block sits on a light band — not the dark page shell (#0f172a). */
    .lp-landing.lp-surface-dark #contact.lp-contact-section {
        background-color: color-mix(in srgb, var(--lp-brand) 5%, #f8fafc);
        border-color: color-mix(in srgb, var(--lp-brand) 14%, #e2e8f0);
        color: #334155;
    }

    /* Brand bands / contact CTA — always light-on-brand (never light-theme paragraph overrides). */
    .lp-landing.lp-surface-dark .lp-brand-band,
    .lp-landing.lp-surface-dark .lp-contact-gradient-panel,
    .lp-landing.lp-surface-warm .lp-brand-band,
    .lp-landing.lp-surface-warm .lp-contact-gradient-panel,
    .lp-landing.lp-surface-cool .lp-brand-band,
    .lp-landing.lp-surface-cool .lp-contact-gradient-panel {
        color: #fff;
    }

    .lp-landing.lp-surface-dark .lp-brand-band :is(h1, h2, h3, p),
    .lp-landing.lp-surface-dark .lp-contact-gradient-panel :is(h2, p),
    .lp-landing.lp-surface-dark .lp-contact-gradient-panel .lp-contact-chip {
        color: #fff;
    }

    .lp-landing.lp-surface-dark .lp-contact-gradient-panel .lp-contact-lead {
        color: rgb(255 255 255 / 0.88);
    }

    .lp-landing.lp-surface-warm {
        background-color: #fffbeb;
        color: #422006;
    }

    .lp-landing.lp-surface-warm #about,
    .lp-landing.lp-surface-warm #content,
    .lp-landing.lp-surface-warm .lp-brand-section {
        background-color: color-mix(in srgb, var(--lp-brand) 6%, #fffbeb);
        border-color: color-mix(in srgb, var(--lp-brand) 20%, #fcd34d);
    }

    .lp-landing.lp-surface-warm .lp-brand-card {
        background-color: color-mix(in srgb, var(--lp-brand) 9%, #fff);
        border-color: color-mix(in srgb, var(--lp-brand) 18%, #fde68a);
    }

    .lp-landing.lp-surface-warm .lp-brand-footer {
        background: linear-gradient(
            135deg,
            color-mix(in srgb, var(--lp-brand) 34%, #422006) 0%,
            color-mix(in srgb, var(--lp-brand-secondary) 68%, #292524) 55%,
            color-mix(in srgb, var(--lp-brand) 22%, #1c1917) 100%
        );
        border-color: color-mix(in srgb, var(--lp-brand) 28%, rgb(253 230 138 / 0.35));
    }

    .lp-landing.lp-surface-cool {
        background-color: #f0f9ff;
        color: #0c4a6e;
    }

    .lp-landing.lp-surface-cool #about,
    .lp-landing.lp-surface-cool #content,
    .lp-landing.lp-surface-cool .lp-brand-section {
        background-color: color-mix(in srgb, var(--lp-brand) 5%, #f0f9ff);
        border-color: color-mix(in srgb, var(--lp-brand) 16%, #7dd3fc);
    }

    .lp-landing.lp-surface-cool .lp-brand-card {
        background-color: color-mix(in srgb, var(--lp-brand) 7%, #fff);
        border-color: color-mix(in srgb, var(--lp-brand) 15%, #bae6fd);
    }

    .lp-landing.lp-surface-cool .lp-brand-footer {
        background: linear-gradient(
            135deg,
            color-mix(in srgb, var(--lp-brand) 30%, #0c4a6e) 0%,
            color-mix(in srgb, var(--lp-brand-secondary) 72%, #164e63) 55%,
            color-mix(in srgb, var(--lp-brand) 18%, #0f172a) 100%
        );
        border-color: color-mix(in srgb, var(--lp-brand) 22%, rgb(125 211 252 / 0.35));
    }

    .lp-landing.lp-section_rhythm-compact #about,
    .lp-landing.lp-section_rhythm-compact #services,
    .lp-landing.lp-section_rhythm-compact #content,
    .lp-landing.lp-section_rhythm-compact #contact {
        padding-top: 2.5rem;
        padding-bottom: 2.5rem;
    }

    .lp-landing.lp-section_rhythm-airy #about,
    .lp-landing.lp-section_rhythm-airy #services,
    .lp-landing.lp-section_rhythm-airy #content,
    .lp-landing.lp-section_rhythm-airy #contact {
        padding-top: 4rem;
        padding-bottom: 4rem;
    }

    .lp-landing.lp-heading_weight-black h1,
    .lp-landing.lp-heading_weight-black h2 {
        font-weight: 900;
        letter-spacing: -0.025em;
    }

    .lp-landing.lp-heading_weight-bold h1,
    .lp-landing.lp-heading_weight-bold h2 {
        font-weight: 800;
    }

    .lp-landing.lp-card_style-flat #services .lp-service-card,
    .lp-landing.lp-card_style-flat #services .lp-service-square-card,
    .lp-landing.lp-card_style-flat #content .lp-service-square-card {
        box-shadow: none;
    }

    .lp-landing.lp-card_style-elevated #services .lp-service-card,
    .lp-landing.lp-card_style-elevated #services .lp-service-square-card,
    .lp-landing.lp-card_style-elevated #content .lp-service-square-card {
        box-shadow: 0 20px 40px -12px rgb(0 0 0 / 0.2);
    }

    .lp-landing.lp-card_style-glass.lp-surface-dark #services li:not(.lp-service-card):not(.lp-service-square-card),
    .lp-landing.lp-card_style-glass.lp-surface-dark #content li:not(.lp-service-card):not(.lp-service-square-card) {
        background-color: rgb(255 255 255 / 0.08);
        backdrop-filter: blur(12px);
        border-color: rgb(255 255 255 / 0.15);
        color: #e2e8f0;
    }

    .lp-landing.lp-card_style-glass.lp-surface-dark #services li:not(.lp-service-card):not(.lp-service-square-card) h3,
    .lp-landing.lp-card_style-glass.lp-surface-dark #content li:not(.lp-service-card):not(.lp-service-square-card) h3 {
        color: #f1f5f9;
    }

    .lp-landing .lp-cta {
        border-radius: 9999px;
    }

    .lp-landing.lp-cta_style-rounded .lp-cta {
        border-radius: 0.75rem;
    }

    .lp-landing.lp-cta_style-square .lp-cta {
        border-radius: 0.25rem;
    }

    .lp-landing.lp-cta_style-pill .lp-cta {
        border-radius: 9999px;
    }
</style>