/**
 * Conserva la posición vertical dentro de un mismo módulo del panel.
 *
 * - La página administrativa desplaza window (no un contenedor interno).
 * - La posición se guarda por ruta, no por URL completa, para que los filtros,
 *   el ordenamiento y la paginación sigan en la misma sección.
 * - Al cambiar de módulo la ruta cambia y no se hereda la posición anterior.
 * - Nunca se guardan datos sensibles: solo el desplazamiento en píxeles.
 */
(() => {
    // El panel puede responderse como /index.php/admin/... o /admin/... según
    // la reescritura del servidor. Se normaliza para que ambas formas usen la
    // misma clave de módulo.
    const normalizePath = (value) => {
        const limpio = String(value || '/').replace(/\/index\.php(?=\/|$)/, '');
        return limpio === '' ? '/' : limpio;
    };
    const path = normalizePath(window.location.pathname);
    const scrollKey = `piero:scroll:${path}`;
    const targetKey = `piero:scroll-target:${path}`;
    const tableMarkers = ['tq', 'tetapa', 'tdesde', 'thasta', 'torden', 'tdir', 'tpagina'];

    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    const savePosition = () => {
        try {
            sessionStorage.setItem(scrollKey, String(window.scrollY || window.pageYOffset || 0));
        } catch (error) {
            // Si sessionStorage no está disponible, la navegación sigue normal.
        }
    };

    const saveTarget = (selector) => {
        try {
            if (selector) {
                sessionStorage.setItem(targetKey, selector);
            } else {
                sessionStorage.removeItem(targetKey);
            }
        } catch (error) {
            // Sin sessionStorage no se conserva la sección, pero no se bloquea nada.
        }
    };

    const sameModule = (url) => url.origin === window.location.origin && normalizePath(url.pathname) === path;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        let action;
        try {
            action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        } catch (error) {
            return;
        }

        if (sameModule(action)) {
            savePosition();
            saveTarget(form.dataset.scrollTarget || null);
        }
    }, true);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        let url;
        try {
            url = new URL(link.href, window.location.href);
        } catch (error) {
            return;
        }

        if (!sameModule(url) || url.href === window.location.href) {
            return;
        }

        savePosition();
        saveTarget(link.dataset.scrollTarget
            || (link.closest('[data-table-section]') ? '[data-table-section]' : null));
    }, true);

    window.addEventListener('pagehide', savePosition);

    let userScrolled = false;
    const markScrolled = () => { userScrolled = true; };
    window.addEventListener('wheel', markScrolled, { passive: true, once: true });
    window.addEventListener('touchmove', markScrolled, { passive: true, once: true });
    window.addEventListener('keydown', (event) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(event.key)) {
            markScrolled();
        }
    }, { once: true });

    /**
     * Solo se restaura la posición al recargar la misma página, al volver con
     * el historial o al navegar dentro del mismo módulo (filtros, orden,
     * paginación). Al entrar a un módulo distinto se empieza desde arriba.
     */
    const shouldRestore = () => {
        const navigation = performance.getEntriesByType('navigation')[0];
        const tipo = navigation ? navigation.type : 'navigate';
        if (tipo === 'reload' || tipo === 'back_forward') {
            return true;
        }

        let referrerPath = '';
        try {
            referrerPath = normalizePath(new URL(document.referrer).pathname);
        } catch (error) {
            referrerPath = '';
        }

        return referrerPath !== '' && referrerPath === path;
    };

    const restorePosition = () => {
        if (userScrolled || !shouldRestore()) {
            return;
        }

        const errorAlert = document.querySelector('.alert.error');
        if (errorAlert) {
            window.scrollTo({ top: 0, behavior: 'auto' });
            return;
        }

        const params = new URLSearchParams(window.location.search);
        const hasTableState = tableMarkers.some((marker) => params.has(marker));
        let top = null;

        if (hasTableState) {
            const section = document.querySelector('[data-table-section]');
            if (section) {
                top = section.getBoundingClientRect().top + window.scrollY - 16;
            }
        }

        if (top === null) {
            try {
                const savedTarget = sessionStorage.getItem(targetKey);
                const target = savedTarget ? document.querySelector(savedTarget) : null;
                if (target) {
                    top = target.getBoundingClientRect().top + window.scrollY - 16;
                }
            } catch (error) {
                // Ignorar almacenamiento no disponible.
            }
        }

        if (top === null) {
            try {
                const saved = Number.parseInt(sessionStorage.getItem(scrollKey) || '', 10);
                if (Number.isFinite(saved)) {
                    top = saved;
                }
            } catch (error) {
                // Ignorar almacenamiento no disponible.
            }
        }

        if (top === null) {
            return;
        }

        const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        window.scrollTo({ top: Math.min(Math.max(0, top), maxScroll), behavior: 'auto' });
    };

    const scheduleRestore = () => requestAnimationFrame(restorePosition);

    document.addEventListener('DOMContentLoaded', scheduleRestore);
    window.addEventListener('load', scheduleRestore);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            scheduleRestore();
        }
    });
})();
