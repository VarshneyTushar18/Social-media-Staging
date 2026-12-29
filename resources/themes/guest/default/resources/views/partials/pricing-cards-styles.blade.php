    .guest-pricing-scope {
        --guest-pricing-scope-bg:
            radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb, 79, 70, 229), 0.14), transparent 38%),
            radial-gradient(circle at 100% 0%, rgba(34, 211, 238, 0.08), transparent 34%),
            linear-gradient(180deg, rgba(8, 11, 22, 0.98) 0%, rgba(6, 8, 18, 0.96) 100%);
        --guest-pricing-scope-border: var(--theme-panel-border, var(--theme-border-color, rgba(148, 163, 184, 0.22)));
        --nova-card-bg: linear-gradient(180deg, rgba(14, 17, 31, 0.94) 0%, rgba(10, 13, 25, 0.86) 100%);
        --nova-card-border: rgba(255, 255, 255, 0.08);
        --nova-card-shadow: 0 24px 60px -42px rgba(0, 0, 0, 0.66);
        --nova-popover-bg: linear-gradient(180deg, rgba(13, 17, 32, 0.99) 0%, rgba(10, 12, 24, 0.98) 100%);
        --nova-popover-border: rgba(255, 255, 255, 0.1);
        --nova-popover-shadow: 0 30px 80px -40px rgba(0, 0, 0, 0.9);
        --nova-popover-soft-bg: rgba(255, 255, 255, 0.03);
        --nova-popover-soft-border: rgba(255, 255, 255, 0.07);
        --guest-pricing-scrollbar-track: rgba(255, 255, 255, 0.05);
        --guest-pricing-scrollbar-thumb-border: rgba(13, 17, 32, 0.98);
        border-color: var(--guest-pricing-scope-border) !important;
        background: var(--guest-pricing-scope-bg) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope {
        --guest-pricing-scope-bg:
            radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb, 79, 70, 229), 0.08), transparent 40%),
            radial-gradient(circle at 100% 0%, rgba(8, 145, 178, 0.06), transparent 36%),
            linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(246, 249, 253, 0.96) 100%);
        --guest-pricing-scope-border: var(--theme-panel-border, var(--theme-border-color, rgba(148, 163, 184, 0.22)));
        --nova-card-bg: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(246, 249, 253, 0.96) 100%);
        --nova-card-border: rgba(148, 163, 184, 0.2);
        --nova-card-shadow: 0 26px 70px -44px rgba(15, 23, 42, 0.16);
        --nova-popover-bg: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(244, 247, 251, 0.98) 100%);
        --nova-popover-border: rgba(148, 163, 184, 0.22);
        --nova-popover-shadow: 0 28px 70px -42px rgba(15, 23, 42, 0.18);
        --nova-popover-soft-bg: rgba(15, 23, 42, 0.04);
        --nova-popover-soft-border: rgba(148, 163, 184, 0.16);
        --guest-pricing-scrollbar-track: rgba(15, 23, 42, 0.06);
        --guest-pricing-scrollbar-thumb-border: #ffffff;
    }

    .guest-pricing-scope .nova-scrollbar,
    .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: rgba(139, 92, 246, 0.88) var(--guest-pricing-scrollbar-track);
    }

    .guest-pricing-scope .nova-scrollbar::-webkit-scrollbar,
    .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar::-webkit-scrollbar {
        width: 10px;
    }

    .guest-pricing-scope .nova-scrollbar::-webkit-scrollbar-track,
    .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar::-webkit-scrollbar-track {
        background: var(--guest-pricing-scrollbar-track);
        border-radius: 999px;
    }

    .guest-pricing-scope .nova-scrollbar::-webkit-scrollbar-thumb,
    .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, rgba(167, 139, 250, 0.98) 0%, rgba(124, 58, 237, 0.82) 100%);
        border-radius: 999px;
        border: 2px solid var(--guest-pricing-scrollbar-thumb-border);
    }

    .guest-pricing-scope .nova-scrollbar::-webkit-scrollbar-thumb:hover,
    .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(180deg, rgba(196, 181, 253, 1) 0%, rgba(139, 92, 246, 0.94) 100%);
    }

    .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar {
        --guest-pricing-scrollbar-track: rgba(255, 255, 255, 0.06);
        --guest-pricing-scrollbar-thumb-border: #0d1120;
    }

    html[data-theme-resolved='light'] .guest-pricing-feature-popover .guest-pricing-feature-popover__scroll.nova-scrollbar {
        --guest-pricing-scrollbar-track: rgba(15, 23, 42, 0.06);
        --guest-pricing-scrollbar-thumb-border: #ffffff;
    }

    .guest-pricing-scope .guest-pricing-card.nova-card-surface {
        border-color: var(--nova-card-border) !important;
        background: var(--nova-card-bg) !important;
        box-shadow: var(--nova-card-shadow) !important;
    }

    .guest-pricing-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding-top: 1.75rem;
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
        background: var(--nova-card-bg);
    }

    html[data-theme-resolved='light'] .guest-pricing-card.nova-card-surface,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card.nova-card-surface {
        background: var(--nova-card-bg) !important;
        border-color: var(--nova-card-border) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-card--spotlight,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card--spotlight {
        box-shadow:
            0 0 0 1px rgba(167, 139, 250, 0.34),
            0 28px 72px -42px rgba(99, 102, 241, 0.24),
            0 14px 36px -30px rgba(34, 211, 238, 0.14) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-card a[class*='from-violet-500'],
    html[data-theme-resolved='light'] .guest-pricing-card a.bg-emerald-500,
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card a[class*='from-violet-500'],
    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card a.bg-emerald-500 {
        color: #ffffff !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-card a[class*='border-emerald-400'] {
        color: #047857 !important;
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
        position: fixed;
        border-color: rgba(255, 255, 255, 0.12) !important;
        background-color: #0a0c18 !important;
        background-image: linear-gradient(180deg, #0d1120 0%, #0a0c18 100%) !important;
        box-shadow: 0 30px 80px -40px rgba(0, 0, 0, 0.92) !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }

    .guest-pricing-feature-popover::before {
        content: '';
        position: absolute;
        left: var(--popover-arrow-left, 24px);
        width: 12px;
        height: 12px;
        transform: translateX(-50%) rotate(45deg);
        background: inherit;
        background-color: #0d1120;
        border: 1px solid rgba(167, 139, 250, 0.22);
        pointer-events: none;
        z-index: 0;
    }

    .guest-pricing-feature-popover--below::before {
        top: -6px;
        border-bottom-color: transparent;
        border-right-color: transparent;
    }

    .guest-pricing-feature-popover--above::before {
        bottom: -6px;
        border-top-color: transparent;
        border-left-color: transparent;
    }

    .guest-pricing-feature-popover__scroll {
        position: relative;
        z-index: 1;
        scrollbar-gutter: stable;
        padding-right: 0.35rem;
    }

    .guest-pricing-popover-feature-title {
        color: #f8fafc;
        padding-bottom: 0.65rem;
        margin-bottom: 0.35rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .guest-pricing-popover-section-title {
        color: rgba(248, 250, 252, 0.45);
    }

    .guest-pricing-popover-label {
        color: rgba(248, 250, 252, 0.82);
    }

    .guest-pricing-popover-value {
        color: rgba(248, 250, 252, 0.55);
    }

    .guest-pricing-popover-check--on {
        background: rgba(52, 211, 153, 0.14);
        color: #6ee7b7;
    }

    .guest-pricing-popover-check--off {
        background: rgba(255, 255, 255, 0.06);
        color: rgba(248, 250, 252, 0.38);
    }

    html[data-theme-resolved='light'] .guest-pricing-feature-popover {
        border-color: rgba(148, 163, 184, 0.32) !important;
        background-color: #ffffff !important;
        background-image: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(248, 250, 252, 0.98) 100%) !important;
        box-shadow:
            0 4px 6px -1px rgba(15, 23, 42, 0.06),
            0 28px 70px -42px rgba(15, 23, 42, 0.22) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-feature-popover::before {
        background-color: #ffffff;
        border-color: rgba(148, 163, 184, 0.32);
    }

    html[data-theme-resolved='light'] .guest-pricing-popover-feature-title {
        color: var(--theme-header-text-color, #0f172a);
        border-bottom-color: rgba(148, 163, 184, 0.22);
    }

    html[data-theme-resolved='light'] .guest-pricing-popover-section-title {
        color: var(--theme-muted-text-color, #64748b);
    }

    html[data-theme-resolved='light'] .guest-pricing-popover-label {
        color: color-mix(in srgb, var(--theme-header-text-color, #0f172a) 88%, transparent);
    }

    html[data-theme-resolved='light'] .guest-pricing-popover-value {
        color: #475569;
    }

    html[data-theme-resolved='light'] .guest-pricing-popover-check--on {
        background: rgba(16, 185, 129, 0.14);
        color: #047857;
    }

    html[data-theme-resolved='light'] .guest-pricing-popover-check--off {
        background: rgba(15, 23, 42, 0.06);
        color: #94a3b8;
    }

    /* Portal / app shell: guest head light overrides are not loaded — scope them here */
    html[data-theme-resolved='light'] .guest-pricing-scope [class~='text-white'] {
        color: var(--theme-header-text-color, #0f172a) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-white/'] {
        color: color-mix(in srgb, var(--theme-header-text-color, #0f172a) 68%, transparent) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-violet-100'],
    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-violet-200'] {
        color: #6d28d9 !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-emerald-100'],
    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-emerald-200'] {
        color: #047857 !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-amber-100'],
    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-amber-200'] {
        color: #b45309 !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-cyan-200'],
    html[data-theme-resolved='light'] .guest-pricing-scope [class*='text-cyan-300'] {
        color: #0f766e !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='bg-white/'] {
        background-color: rgba(15, 23, 42, 0.05) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope [class*='border-white/'] {
        border-color: rgba(148, 163, 184, 0.28) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope .guest-pricing-card a[class*='border-white/'] {
        color: var(--theme-header-text-color, #0f172a) !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope button[class*='text-white/42'] {
        color: #64748b !important;
    }

    html[data-theme-resolved='light'] .guest-pricing-scope button[class*='text-cyan-200'] {
        color: #0f766e !important;
    }