@once
    <style>
        .nova-reveal {
            opacity: 0;
            transform: translate3d(0, 28px, 0) scale(0.985);
            transition:
                opacity 700ms cubic-bezier(0.22, 1, 0.36, 1),
                transform 700ms cubic-bezier(0.22, 1, 0.36, 1),
                filter 700ms cubic-bezier(0.22, 1, 0.36, 1);
            transition-delay: var(--nova-delay, 0ms);
            filter: blur(10px);
            will-change: opacity, transform, filter;
        }

        .nova-reveal.is-visible {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
            filter: blur(0);
        }

        .nova-stagger-1 { --nova-delay: 80ms; }
        .nova-stagger-2 { --nova-delay: 160ms; }
        .nova-stagger-3 { --nova-delay: 240ms; }
        .nova-stagger-4 { --nova-delay: 320ms; }
        .nova-stagger-5 { --nova-delay: 400ms; }
        .nova-stagger-6 { --nova-delay: 480ms; }

        @media (prefers-reduced-motion: reduce) {
            .nova-reveal {
                opacity: 1;
                transform: none;
                filter: none;
                transition: none;
            }
        }
    </style>
    <script>
        (() => {
            const revealSelector = '[data-reveal]';
            let observer;

            const activate = (entry) => {
                entry.target.classList.add('nova-reveal', 'is-visible');
            };

            const initReveal = () => {
                const nodes = document.querySelectorAll(revealSelector);
                if (!nodes.length) {
                    return;
                }

                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
                    nodes.forEach((node) => node.classList.add('nova-reveal', 'is-visible'));
                    return;
                }

                observer?.disconnect();
                observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) {
                            return;
                        }

                        activate(entry);
                        observer.unobserve(entry.target);
                    });
                }, {
                    threshold: 0.14,
                    rootMargin: '0px 0px -8% 0px',
                });

                nodes.forEach((node) => {
                    node.classList.add('nova-reveal');
                    observer.observe(node);
                });

                requestAnimationFrame(() => {
                    nodes.forEach((node) => {
                        const rect = node.getBoundingClientRect();
                        if (rect.top < window.innerHeight * 0.92 && rect.bottom > 0) {
                            node.classList.add('is-visible');
                            observer?.unobserve(node);
                        }
                    });
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReveal);
            } else {
                initReveal();
            }

            document.addEventListener('livewire:navigated', initReveal);
        })();
    </script>
@endonce