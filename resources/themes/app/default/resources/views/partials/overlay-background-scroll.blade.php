<style>
    html.ui-modal-open .app-sidebar-scroll,
    html.ui-modal-open .app-shell-main,
    html.ui-modal-open .app-theme-content,
    html.ui-modal-open main {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    [data-ui-modal-scroll] {
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
</style>
<script>
    (function () {
        const state = {
            count: 0,
            scrollY: 0,
            wheelHandler: null,
        };

        const scrollRoot = () => document.documentElement;

        const scrollableWithin = (element, deltaY) => {
            if (!element || element.scrollHeight <= element.clientHeight + 1) {
                return false;
            }

            const atTop = element.scrollTop <= 0;
            const atBottom = element.scrollTop + element.clientHeight >= element.scrollHeight - 1;

            if (deltaY < 0) {
                return !atTop;
            }

            if (deltaY > 0) {
                return !atBottom;
            }

            return false;
        };

        const modalScrollSurface = (target) => {
            if (!target || typeof target.closest !== 'function') {
                return null;
            }

            return target.closest('[data-ui-modal-scroll]');
        };

        const applyLock = () => {
            const root = scrollRoot();
            state.scrollY = root.scrollTop || window.scrollY || window.pageYOffset || 0;

            root.classList.add('ui-modal-open');
            root.style.overflow = 'hidden';
            root.style.overscrollBehavior = 'none';
            document.body.style.overflow = 'hidden';

            state.wheelHandler = (event) => {
                if (!root.classList.contains('ui-modal-open')) {
                    return;
                }

                const surface = modalScrollSurface(event.target);

                if (surface && scrollableWithin(surface, event.deltaY)) {
                    return;
                }

                event.preventDefault();
            };

            window.addEventListener('wheel', state.wheelHandler, { passive: false, capture: true });
        };

        const releaseLock = () => {
            const root = scrollRoot();

            root.classList.remove('ui-modal-open');
            root.style.overflow = '';
            root.style.overscrollBehavior = '';
            document.body.style.overflow = '';

            if (state.wheelHandler) {
                window.removeEventListener('wheel', state.wheelHandler, { capture: true });
                state.wheelHandler = null;
            }

            root.scrollTop = state.scrollY;
            window.scrollTo(0, state.scrollY);
        };

        window.uiOverlayBackgroundScroll = {
            sync(isOpen) {
                if (isOpen) {
                    state.count += 1;

                    if (state.count === 1) {
                        applyLock();
                    }

                    return;
                }

                state.count = Math.max(0, state.count - 1);

                if (state.count === 0) {
                    releaseLock();
                }
            },
        };

        window.addEventListener('livewire:navigate', () => {
            state.count = 0;
            releaseLock();
        });
    })();
</script>