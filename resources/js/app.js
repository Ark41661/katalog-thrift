import './bootstrap';

/**
 * Lightweight progressive-enhancement UI interactions (zero heavy framework overhead, fast INP).
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile public navigation & dashboard sidebar drawers
    const openDrawer = (drawer) => {
        if (!drawer) return;
        drawer.classList.remove('hidden');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        const panel = drawer.querySelector('[data-drawer-panel]');
        if (panel) {
            requestAnimationFrame(() => {
                panel.classList.remove('-translate-x-full', 'translate-x-full');
            });
        }
    };

    const closeDrawer = (drawer) => {
        if (!drawer) return;
        const panel = drawer.querySelector('[data-drawer-panel]');
        const side = drawer.dataset.drawerSide || 'right';
        if (panel) {
            panel.classList.add(side === 'left' ? '-translate-x-full' : 'translate-x-full');
        }
        drawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        setTimeout(() => {
            drawer.classList.add('hidden');
        }, 180);
    };

    document.addEventListener('click', (event) => {
        const openBtn = event.target.closest('[data-drawer-open]');
        if (openBtn) {
            const targetId = openBtn.getAttribute('data-drawer-open');
            openDrawer(document.getElementById(targetId));
            return;
        }

        const closeBtn = event.target.closest('[data-drawer-close]');
        if (closeBtn) {
            const drawer = closeBtn.closest('[data-drawer]');
            closeDrawer(drawer);
            return;
        }

        const backdrop = event.target.closest('[data-drawer-backdrop]');
        if (backdrop) {
            const drawer = backdrop.closest('[data-drawer]');
            closeDrawer(drawer);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-drawer]:not(.hidden)').forEach((drawer) => {
                closeDrawer(drawer);
            });
        }
    });

    // 2. Graceful fallback for broken product/editorial images (prevents broken icon & layout jump)
    const fallbackSvg =
        'data:image/svg+xml;charset=UTF-8,' +
        encodeURIComponent(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 500" fill="none">' +
                '<rect width="400" height="500" fill="#F2EDE6"/>' +
                '<path d="M150 215h100v80H150z" stroke="#A8A29E" stroke-width="6" rx="8"/>' +
                '<circle cx="182" cy="242" r="10" fill="#A8A29E"/>' +
                '<path d="M156 287l28-28 20 18 18-16 22 26" stroke="#A8A29E" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>' +
                '<text x="200" y="330" text-anchor="middle" fill="#78716C" font-family="sans-serif" font-size="16" font-weight="600">Foto belum tersedia</text>' +
                '</svg>'
        );

    document.addEventListener(
        'error',
        (event) => {
            const img = event.target;
            if (img && img.tagName === 'IMG' && !img.dataset.fallbackApplied) {
                img.dataset.fallbackApplied = '1';
                img.src = fallbackSvg;
            }
        },
        true
    );
});
