<style>
    .agency-directory-digierp {
        --digierp-navy: #1e4d8c;
        --digierp-navy-rgb: 30, 77, 140;
        --digierp-blue: #2f6fdd;
        --digierp-blue-soft: #e8f1fb;
        --digierp-orange: #e8913a;
        --digierp-orange-soft: #fff3e6;
        --digierp-red: #c84b4b;
        --digierp-red-soft: #fdecec;
    }

    html[data-theme-resolved='dark'] .agency-directory-digierp {
        --digierp-blue-soft: rgba(47, 111, 221, 0.14);
        --digierp-orange-soft: rgba(232, 145, 58, 0.14);
        --digierp-red-soft: rgba(200, 75, 75, 0.14);
    }

    .agency-directory-digierp .agency-avatar {
        display: inline-flex;
        height: 2.35rem;
        width: 2.35rem;
        flex-shrink: 0;
        align-items: center;
        justify-content: center;
        border-radius: 9999px;
        background: var(--digierp-navy);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        color: #fff;
    }

    .agency-directory-digierp .agency-icon-action {
        display: inline-flex;
        height: 2rem;
        width: 2rem;
        align-items: center;
        justify-content: center;
        border-radius: 0.2rem;
        border: 1px solid transparent;
        font-size: 0.85rem;
    }

    .agency-directory-digierp .agency-icon-action--blue {
        border-color: rgba(var(--digierp-navy-rgb), 0.22);
        background: var(--digierp-blue-soft);
        color: var(--digierp-blue);
    }

    .agency-directory-digierp .agency-icon-action--orange {
        border-color: rgba(232, 145, 58, 0.28);
        background: var(--digierp-orange-soft);
        color: var(--digierp-orange);
    }

    .agency-directory-digierp .agency-icon-action--red {
        border-color: rgba(200, 75, 75, 0.28);
        background: var(--digierp-red-soft);
        color: var(--digierp-red);
    }

    @media (prefers-reduced-motion: reduce) {
        .agency-directory-digierp * {
            transition: none !important;
        }
    }
</style>