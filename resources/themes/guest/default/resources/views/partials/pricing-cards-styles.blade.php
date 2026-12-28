    .guest-pricing-scope {
        --nova-popover-bg: linear-gradient(180deg, rgba(13, 17, 32, 0.99) 0%, rgba(10, 12, 24, 0.98) 100%);
        --nova-popover-border: rgba(255, 255, 255, 0.1);
        --nova-popover-shadow: 0 30px 80px -40px rgba(0, 0, 0, 0.9);
        --nova-popover-soft-bg: rgba(255, 255, 255, 0.03);
        --nova-popover-soft-border: rgba(255, 255, 255, 0.07);
    }

    html[data-theme-resolved='light'] .guest-pricing-scope {
        --nova-popover-bg: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(244, 247, 251, 0.98) 100%);
        --nova-popover-border: rgba(148, 163, 184, 0.22);
        --nova-popover-shadow: 0 28px 70px -42px rgba(15, 23, 42, 0.18);
        --nova-popover-soft-bg: rgba(15, 23, 42, 0.04);
        --nova-popover-soft-border: rgba(148, 163, 184, 0.16);
    }

    .guest-pricing-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding-top: 1.35rem;
    }

    @media (min-width: 1024px) {
        .guest-pricing-row {
            gap: 1.25rem;
        }
    }

    .guest-pricing-card {
        flex: 0 1 100%;
        width: min(100%, 22.171rem);
        max-width: 22.171rem;
    }

    @media (min-width: 640px) {
        .guest-pricing-card {
            flex: 0 1 calc(50% - 0.5rem);
            width: calc(50% - 0.5rem);
            max-width: 22.171rem;
        }
    }

    @media (min-width: 1024px) {
        .guest-pricing-card {
            flex: 0 1 18.849rem;
            width: 18.849rem;
            max-width: 19.951rem;
        }

        .guest-pricing-card--spotlight {
            flex: 0 1 19.951rem;
            width: 19.951rem;
            max-width: 21.064rem;
        }
    }

    .guest-pricing-card--spotlight {
        border-color: transparent !important;
        box-shadow:
            0 0 0 1px rgba(255, 255, 255, 0.09),
            0 32px 88px -40px rgba(99, 102, 241, 0.62),
            0 18px 48px -34px rgba(34, 211, 238, 0.28) !important;
    }

    .guest-pricing-card__frame {
        position: absolute;
        inset: -1px;
        border-radius: 1.85rem;
        padding: 1px;
        background: linear-gradient(140deg, rgba(167, 139, 250, 0.95), rgba(34, 211, 238, 0.75), rgba(236, 72, 153, 0.82));
        pointer-events: none;
    }

    .guest-pricing-card__frame::after {
        content: '';
        display: block;
        width: 100%;
        height: 100%;
        border-radius: 1.78rem;
        background: linear-gradient(180deg, rgba(15, 18, 34, 0.98) 0%, rgba(9, 11, 22, 0.96) 100%);
    }

    .guest-pricing-card__badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        border-radius: 9999px;
        padding: 0.4rem 0.9rem;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.2em;
        text-transform: uppercase;
        color: #f8fafc;
        background: linear-gradient(90deg, #7c3aed, #06b6d4 52%, #a855f7);
        box-shadow:
            0 10px 28px -14px rgba(124, 58, 237, 0.95),
            inset 0 1px 0 rgba(255, 255, 255, 0.22);
        white-space: nowrap;
    }

    html[data-theme-resolved='light'] .guest-pricing-card__frame::after,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card__frame::after {
        background: linear-gradient(180deg, rgba(15, 18, 34, 0.98) 0%, rgba(9, 11, 22, 0.96) 100%);
    }

    html[data-theme-resolved='light'] .guest-pricing-card.nova-card-surface,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card.nova-card-surface {
        background: linear-gradient(180deg, rgba(14, 17, 31, 0.96) 0%, rgba(10, 13, 25, 0.94) 100%) !important;
        border-color: rgba(255, 255, 255, 0.12) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-card--spotlight,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card--spotlight {
        box-shadow:
            0 0 0 1px rgba(167, 139, 250, 0.34),
            0 28px 72px -42px rgba(99, 102, 241, 0.24),
            0 14px 36px -30px rgba(34, 211, 238, 0.14) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-card--spotlight [class*='from-violet-500'],
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card--spotlight [class*='from-violet-500'] {
        color: #ffffff !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-separator-line,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-separator-line {
        background: rgba(148, 163, 184, 0.34) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-card [class*='shadow-[0_24px_60px'],
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card [class*='shadow-[0_24px_60px'] {
        box-shadow: var(--nova-card-shadow, 0 24px 60px -42px rgba(15, 23, 42, 0.12)) !important;
    }

    .guest-pricing-scope .nova-popover-surface {
        border-color: var(--nova-popover-border) !important;
        background: var(--nova-popover-bg) !important;
        box-shadow: var(--nova-popover-shadow) !important;
    }

    .guest-pricing-scope .nova-popover-soft {
        border-color: var(--nova-popover-soft-border) !important;
        background: var(--nova-popover-soft-bg) !important;
    }

    /* Teleported to <body>; must not depend on .guest-pricing-scope ancestor */
    .guest-pricing-feature-popover {
        border-color: rgba(255, 255, 255, 0.12) !important;
        background-color: #0a0c18 !important;
        background-image: linear-gradient(180deg, #0d1120 0%, #0a0c18 100%) !important;
        box-shadow: 0 30px 80px -40px rgba(0, 0, 0, 0.92) !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-feature-popover {
        border-color: rgba(148, 163, 184, 0.24) !important;
        background-color: #0d1120 !important;
        background-image: linear-gradient(180deg, #111527 0%, #0a0c18 100%) !important;
        box-shadow: 0 28px 70px -42px rgba(15, 23, 42, 0.45) !important;
    }