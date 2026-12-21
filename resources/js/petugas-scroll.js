if (document.body.classList.contains('staff-portal')) {
    const storageKey = 'petugas-detail-scroll';
    const pageKey = (url) => {
        const query = new URLSearchParams(url.search);
        query.delete('detail');
        query.sort();
        return url.origin + url.pathname + '?' + query.toString();
    };

    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
        sessionStorage.removeItem(storageKey);
        if (saved && saved.url === location.href && Date.now() - saved.time < 30000) {
            const restore = () => {
                window.scrollTo({ left: saved.x, top: saved.y, behavior: 'instant' });
                const calendar = document.querySelector('.staff-calendar-scroll');
                if (calendar) {
                    calendar.scrollLeft = saved.calendarX;
                }
            };
            restore();
            let interacted = false;
            ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach((event) => {
                window.addEventListener(event, () => { interacted = true; }, { once: true, passive: true });
            });
            const settle = () => {
                if (!interacted) {
                    restore();
                }
            };
            if (document.readyState !== 'complete') {
                window.addEventListener('load', settle, { once: true });
            }
            document.fonts?.ready.then(settle);
        }
    } catch {
        // Navigation remains available when browser storage is disabled.
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) {
            return;
        }
        const target = new URL(link.href);
        const current = new URL(location.href);
        if (pageKey(target) !== pageKey(current) || target.searchParams.get('detail') === current.searchParams.get('detail')) {
            return;
        }
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                url: target.href,
                time: Date.now(),
                x: window.scrollX,
                y: window.scrollY,
                calendarX: document.querySelector('.staff-calendar-scroll')?.scrollLeft ?? 0,
            }));
        } catch {
            // Keep the original link usable without session storage.
        }
    });
}
