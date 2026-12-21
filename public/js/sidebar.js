document.querySelectorAll('.sb').forEach((sidebar) => {
    const toggle = sidebar.querySelector('.sidebar-toggle');
    const supportsHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    const responsiveLayout = window.matchMedia('(max-width: 1279px)');

    if (!toggle) {
        return;
    }

    const setExpanded = (expanded) => {
        sidebar.classList.toggle('is-expanded', expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Tutup menu' : 'Buka menu');
    };

    toggle.addEventListener('click', () => {
        setExpanded(!sidebar.classList.contains('is-expanded'));
    });

    sidebar.addEventListener('pointerenter', () => {
        if (supportsHover.matches && responsiveLayout.matches) {
            setExpanded(true);
        }
    });

    sidebar.addEventListener('pointerleave', () => {
        if (supportsHover.matches && responsiveLayout.matches) {
            setExpanded(false);
        }
    });

    sidebar.addEventListener('focusin', () => setExpanded(true));

    sidebar.addEventListener('focusout', () => {
        window.requestAnimationFrame(() => {
            if (!sidebar.contains(document.activeElement)) {
                setExpanded(false);
            }
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (responsiveLayout.matches && !sidebar.contains(event.target) && !supportsHover.matches) {
            setExpanded(false);
        }
    });
});
