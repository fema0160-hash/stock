
(() => {
    const body = document.body;
    const toggle = document.getElementById('erp-sidebar-toggle');
    const sidebar = document.getElementById('erp-sidebar');
    const backdrop = document.getElementById('erp-sidebar-backdrop');

    if (toggle && sidebar) {
        const storageKey = 'erpStockSidebarState';
        let saved = 'open';

        try {
            saved = localStorage.getItem(storageKey) || 'open';
        } catch (_) {}

        body.classList.toggle('erp-sidebar-hidden', saved === 'closed');
        body.classList.toggle('erp-sidebar-visible', saved !== 'closed');

        const setOpen = (open) => {
            body.classList.toggle('erp-sidebar-visible', open);
            body.classList.toggle('erp-sidebar-hidden', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Masquer le menu' : 'Afficher le menu');

            try {
                localStorage.setItem(storageKey, open ? 'open' : 'closed');
            } catch (_) {}
        };

        toggle.addEventListener('click', () => {
            setOpen(!body.classList.contains('erp-sidebar-visible'));
        });

        backdrop?.addEventListener('click', () => setOpen(false));

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && body.classList.contains('erp-sidebar-visible')) {
                setOpen(false);
            }
        });
    }

    const settingsToggle = document.getElementById('erp-sidebar-settings-toggle');
    const settingsSubmenu = document.getElementById('erp-sidebar-settings-submenu');

    if (settingsToggle && settingsSubmenu) {
        settingsToggle.addEventListener('click', () => {
            const isOpen = settingsToggle.getAttribute('aria-expanded') === 'true';
            settingsToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            settingsSubmenu.hidden = isOpen;
        });
    }
})();
