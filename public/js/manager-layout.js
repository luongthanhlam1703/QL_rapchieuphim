import { initializeNavigation } from './admin-navigation.js';

export function isManagerUrl(url, origin, rootPath, notificationsPath) {
    const root = rootPath.replace(/\/$/, '');
    return url.origin === origin && (url.pathname === root || url.pathname.startsWith(root + '/')
        || url.pathname === notificationsPath);
}

(() => {
    if (typeof document === 'undefined') return;
    const toggle = document.getElementById('manager-menu-toggle');
    const backdrop = document.getElementById('manager-backdrop');
    const sidebar = document.getElementById('manager-sidebar');
    if (!toggle || !backdrop || !sidebar) return;
    function setOpen(open) {
        document.body.classList.toggle('admin-menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Đóng menu quản lý' : 'Mở menu quản lý');
        backdrop.hidden = !open;
        if (open) sidebar.querySelector('a')?.focus();
    }
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    backdrop.addEventListener('click', () => { setOpen(false); toggle.focus(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
    matchMedia('(min-width: 901px)').addEventListener('change', event => {
        if (event.matches) setOpen(false);
    });
    const main = document.getElementById('manager-content');
    const rootPath = new URL(main.dataset.navigationRoot).pathname;
    const notificationsPath = new URL(main.dataset.notificationsRoot).pathname;
    initializeNavigation({
        sidebar,
        mainId: 'manager-content',
        stylesAfterShell: true,
        close: () => setOpen(false),
        isInternalUrl: url => isManagerUrl(url, location.origin, rootPath, notificationsPath),
        onRenderPage(page) {
            // Update counts without rebuilding the sidebar or account controls.
            sidebar.querySelectorAll('a').forEach(link => {
                const next = [...page.querySelectorAll('#manager-sidebar a')].find(candidate => candidate.href === link.href);
                link.querySelector('.manager-nav-count')?.remove();
                const count = next?.querySelector('.manager-nav-count');
                if (count) link.append(document.importNode(count, true));
            });
            const current = document.querySelector('.manager-notification');
            const next = page.querySelector('.manager-notification');
            if (current && next) {
                current.replaceChildren(...Array.from(next.childNodes, node => document.importNode(node, true)));
                current.setAttribute('aria-label', next.getAttribute('aria-label'));
            }
        },
    });
})();
