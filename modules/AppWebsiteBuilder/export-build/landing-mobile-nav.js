/**
 * Vanilla mobile nav for exported landing HTML (prepare only — not wired yet).
 * Expects: root [data-lp-mobile-nav], toggle [data-lp-nav-toggle], panel [data-lp-nav-panel],
 * backdrop [data-lp-nav-backdrop], closers with [data-lp-nav-close].
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-lp-mobile-nav]');
    if (!root) {
        return;
    }

    var toggle = root.querySelector('[data-lp-nav-toggle]');
    var panel = root.querySelector('[data-lp-nav-panel]');
    var backdrop = root.querySelector('[data-lp-nav-backdrop]');
    if (!toggle || !panel) {
        return;
    }

    var icon = toggle.querySelector('.fa-solid');
    var open = false;

    function setOpen(next) {
        open = !!next;
        panel.hidden = !open;
        if (backdrop) {
            backdrop.hidden = !open;
        }
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (icon) {
            icon.classList.toggle('fa-bars', !open);
            icon.classList.toggle('fa-xmark', open);
        }
    }

    function close() {
        setOpen(false);
    }

    toggle.addEventListener('click', function () {
        setOpen(!open);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            close();
        }
    });

    document.addEventListener('click', function (event) {
        if (!open) {
            return;
        }
        if (panel.contains(event.target) || toggle.contains(event.target)) {
            return;
        }
        close();
    });

    root.querySelectorAll('[data-lp-nav-close]').forEach(function (el) {
        el.addEventListener('click', close);
    });

    panel.hidden = true;
    if (backdrop) {
        backdrop.hidden = true;
    }
    toggle.setAttribute('aria-expanded', 'false');
})();