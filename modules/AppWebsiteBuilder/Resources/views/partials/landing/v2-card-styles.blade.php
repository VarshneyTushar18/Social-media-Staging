{{-- Design v2 cards only. Loaded after v2-base; beats brand-pattern via .lp-v2.lp-theme-prompt specificity + !important where noted. --}}
<style>
    .lp-landing.lp-v2.lp-theme-prompt :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ) {
        border-radius: var(--lp-radius) !important;
        border-color: var(--lp-border);
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-bordered :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ) {
        border-color: var(--lp-border) !important;
        box-shadow: var(--lp-shadow);
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-bordered :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ):hover {
        box-shadow: var(--lp-shadow);
        transform: none;
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-flat :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ) {
        background: var(--lp-surface) !important;
        border-color: var(--lp-border) !important;
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-flat :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ),
    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-flat :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ):hover {
        box-shadow: none !important;
        transform: none !important;
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-elevated :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        .lp-contact-card,
        details.lp-brand-card
    ) {
        box-shadow: var(--lp-shadow) !important;
        border-color: var(--lp-border) !important;
    }

    @media (prefers-reduced-motion: no-preference) {
        .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-elevated :is(
            .lp-service-card,
            .lp-service-square-card,
            .lp-highlight-icon-card,
            .lp-highlight-stat-card,
            .lp-highlight-check-item,
            .lp-brand-card,
            .lp-contact-form-card,
            .lp-contact-card,
            details.lp-brand-card
        ):hover {
            box-shadow: var(--lp-shadow-lg) !important;
            transform: translateY(-2px);
        }
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-glass :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-highlight-check-item,
        .lp-brand-card,
        .lp-contact-form-card,
        details.lp-brand-card
    ) {
        background: color-mix(in srgb, var(--lp-brand) 10%, var(--lp-surface)) !important;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-color: color-mix(in srgb, var(--lp-border) 70%, var(--lp-brand)) !important;
        box-shadow: var(--lp-shadow) !important;
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-card_style-glass details.lp-brand-card[open] {
        background: color-mix(in srgb, var(--lp-brand) 12%, var(--lp-surface)) !important;
        border-color: color-mix(in srgb, var(--lp-border) 55%, var(--lp-brand)) !important;
    }

    .lp-landing.lp-v2.lp-theme-prompt.lp-surface-dark.lp-card_style-glass :is(
        .lp-service-card,
        .lp-service-square-card,
        .lp-highlight-icon-card,
        .lp-highlight-stat-card,
        .lp-brand-card,
        .lp-contact-form-card,
        details.lp-brand-card
    ) {
        background: color-mix(in srgb, var(--lp-brand) 14%, var(--lp-surface)) !important;
        border-color: color-mix(in srgb, var(--lp-border) 80%, var(--lp-brand)) !important;
    }
</style>