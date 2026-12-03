{{-- Phase 3 scroll fade — visible by default until JS adds lp-motion-ready. No hero / above-fold. --}}
<style>
    @media (prefers-reduced-motion: no-preference) {
        .lp-landing.lp-v2.lp-motion-ready .lp-motion-item {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 0.45s ease, transform 0.45s ease;
        }

        .lp-landing.lp-v2.lp-motion-ready .lp-motion-item.lp-motion-visible {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
<script>
    (function () {
        var root = document.querySelector('.lp-landing.lp-v2');
        if (!root) {
            return;
        }

        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) {
            root.classList.add('lp-motion-ready');

            return;
        }

        var belowFoldSections = root.querySelectorAll('main section:not(#home), .lp-subpage-body section');
        if (belowFoldSections.length === 0) {
            root.classList.add('lp-motion-ready');

            return;
        }

        var selectors = [
            '.lp-brand-card',
            '.lp-service-card',
            '.lp-highlight-icon-card',
            '.lp-highlight-stat-card',
            '.lp-highlight-check-item',
            '.lp-highlight-big-number',
            '.lp-service-bento-tile',
            '.lp-process-step',
            '.lp-team-card',
            '.lp-contact-form-card',
        ];

        root.classList.add('lp-motion-ready');

        var items = [];
        belowFoldSections.forEach(function (section) {
            selectors.forEach(function (sel) {
                section.querySelectorAll(sel).forEach(function (el) {
                    if (! el.classList.contains('lp-motion-item')) {
                        el.classList.add('lp-motion-item');
                        items.push(el);
                    }
                });
            });
        });

        if (items.length === 0 || typeof IntersectionObserver === 'undefined') {
            items.forEach(function (el) {
                el.classList.add('lp-motion-visible');
            });

            return;
        }

        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('lp-motion-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { root: null, rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
        );

        items.forEach(function (el) {
            observer.observe(el);
        });
    })();
</script>