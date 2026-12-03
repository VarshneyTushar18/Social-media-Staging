{{-- Phase 3 layout helpers — v2 tokens only, scoped to .lp-landing.lp-v2 --}}
<style>
    .lp-landing.lp-v2 .lp-services-bento {
        display: grid;
        gap: 1rem;
        grid-template-columns: 1fr;
    }

    @container (min-width: 28rem) {
        .lp-landing.lp-v2 .lp-services-bento {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @container (min-width: 48rem) {
        .lp-landing.lp-v2 .lp-services-bento {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .lp-landing.lp-v2 .lp-services-bento .lp-service-bento-tile--wide {
            grid-column: span 2;
        }
    }

    .lp-landing.lp-v2 .lp-highlight-big-number {
        border: 1px solid var(--lp-border);
        background: var(--lp-surface);
        border-radius: var(--lp-radius);
    }

    .lp-landing.lp-v2 .lp-highlight-big-number .lp-highlight-metric {
        font-size: clamp(2.25rem, 5vw, 3.5rem);
        font-weight: 800;
        color: var(--lp-brand);
        line-height: 1.05;
    }

    .lp-landing.lp-v2 .lp-process-timeline {
        position: relative;
        padding-left: 1.25rem;
        border-left: 2px solid color-mix(in srgb, var(--lp-brand) 40%, var(--lp-border));
    }

    .lp-landing.lp-v2 .lp-process-timeline .lp-process-step {
        position: relative;
        padding-bottom: 1.5rem;
    }

    .lp-landing.lp-v2 .lp-process-timeline .lp-process-step::before {
        content: '';
        position: absolute;
        left: calc(-1.25rem - 5px);
        top: 0.35rem;
        width: 10px;
        height: 10px;
        border-radius: 9999px;
        background: var(--lp-brand);
    }

    .lp-landing.lp-v2 .lp-team-card--hover {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    @media (prefers-reduced-motion: no-preference) {
        .lp-landing.lp-v2 .lp-team-card--hover:hover {
            transform: translateY(-3px);
            box-shadow: var(--lp-shadow-lg);
        }
    }

    .lp-landing.lp-v2 .lp-services-cta-split-image {
        display: grid;
        gap: 0;
        min-height: 17rem;
        overflow: hidden;
        border-radius: 1.5rem;
    }

  @container (min-width: 40rem) {
        .lp-landing.lp-v2 .lp-services-cta-split-image {
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
        }
    }
</style>