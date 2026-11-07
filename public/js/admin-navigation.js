import { createAccountNavigator } from './account-navigation.js';

export function initializeNavigation({ sidebar, close, mainId = 'admin-content', isInternalUrl, stylesAfterShell = false, onRenderPage }) {
    const main = document.getElementById(mainId);
    const heading = document.querySelector('.admin-heading');
    const status = document.querySelector('.admin-navigation-status');
    const errorBox = document.querySelector('.admin-navigation-error');
    const root = new URL('.', sidebar.querySelector('.admin-navigation a').href);
    const isAdminUrl = isInternalUrl || (url => url.origin === location.origin && url.pathname.startsWith(root.pathname));
    let pageScope = new AbortController();
    let currentUrl = location.href;
    let dirty = false;
    window.CineVietAdmin = { pageSignal: pageScope.signal };

    const runScripts = template => {
        if (!template) return;
        for (const source of template.content.querySelectorAll('script')) {
            const script = document.createElement('script');
            for (const attribute of source.attributes) script.setAttribute(attribute.name, attribute.value);
            // Each page has its own scope, so repeated visits cannot redeclare its variables.
            script.textContent = `(() => {\n${source.textContent}\n})();`;
            script.dataset.adminPageScript = '';
            document.body.append(script);
            if (!source.src) script.remove();
        }
    };

    const navigate = createAccountNavigator({
        async fetchPage(url, signal) {
            const response = await fetch(url, {
                signal, credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const finalUrl = new URL(response.url || url, location.href);
            if (response.redirected && !isAdminUrl(finalUrl)) {
                location.assign(finalUrl.href);
                throw Object.assign(new Error('Authentication redirect'), { redirecting: true });
            }
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const documentPage = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!documentPage.getElementById(mainId) || !documentPage.querySelector('.admin-heading')
                || !documentPage.getElementById('admin-page-scripts')) {
                throw new Error('Invalid admin page');
            }
            return { documentPage, url: finalUrl.href };
        },
        renderPage({ documentPage }) {
            pageScope.abort();
            pageScope = new AbortController();
            window.CineVietAdmin.pageSignal = pageScope.signal;
            document.querySelectorAll('[data-admin-page-script]').forEach(script => script.remove());
            document.head.querySelectorAll('style, link[rel="stylesheet"]:not([data-admin-shell-asset])').forEach(style => style.remove());
            const theme = stylesAfterShell ? null : document.head.querySelector('link[data-admin-shell-asset]:last-of-type');
            documentPage.head.querySelectorAll('style, link[rel="stylesheet"]:not([data-admin-shell-asset])').forEach(style => {
                document.head.insertBefore(document.importNode(style, true), theme);
            });
            main.replaceChildren(...Array.from(documentPage.getElementById(mainId).childNodes, node => document.importNode(node, true)));
            heading.replaceChildren(...Array.from(documentPage.querySelector('.admin-heading').childNodes, node => document.importNode(node, true)));
            document.title = documentPage.title;
            const nextLinks = [...documentPage.querySelectorAll('.sidebar a')];
            sidebar.querySelectorAll('a').forEach(link => {
                const next = nextLinks.find(candidate => candidate.href === link.href);
                const active = Boolean(next?.classList.contains('active'));
                link.classList.toggle('active', active);
                if (active) {
                    link.setAttribute('aria-current', 'page');
                    let parent = link.parentElement;
                    while (parent && parent !== sidebar) {
                        if (parent.tagName === 'DETAILS') parent.open = true;
                        parent = parent.parentElement;
                    }
                } else link.removeAttribute('aria-current');
            });
            onRenderPage?.(documentPage);
            const scripts = documentPage.getElementById('admin-page-scripts');
            document.getElementById('admin-page-scripts').replaceWith(document.importNode(scripts, true));
            dirty = false;
            runScripts(document.getElementById('admin-page-scripts'));
            main.classList.remove('admin-content-enter');
            void main.offsetWidth;
            main.classList.add('admin-content-enter');
        },
        commitPage({ url }, options) {
            if (!options.popstate && url !== location.href) history.pushState({}, '', url);
            currentUrl = url;
            close();
            const hash = new URL(url).hash;
            const anchor = hash ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
            if (anchor) anchor.scrollIntoView();
            else window.scrollTo({ top: 0, behavior: 'instant' });
            main.focus({ preventScroll: true });
            status.textContent = 'Đã tải ' + document.title.split(' · ')[0];
        },
        setLoading(loading) {
            document.body.classList.toggle('admin-is-loading', loading);
            main.setAttribute('aria-busy', String(loading));
            if (loading) {
                errorBox.hidden = true;
                status.textContent = 'Đang tải nội dung…';
            }
        },
        reportError(error, url, options) {
            status.textContent = '';
            errorBox.replaceChildren(document.createTextNode('Chưa tải được nội dung. '));
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Thử lại';
            retry.addEventListener('click', () => navigate(url, options));
            const direct = document.createElement('a');
            direct.href = url;
            direct.dataset.adminNative = '';
            direct.textContent = 'Mở trang trực tiếp';
            errorBox.append(retry, direct);
            errorBox.hidden = false;
        },
    });

    const canLeave = () => !dirty || window.confirm('Bạn có thay đổi chưa lưu. Chuyển sang mục khác?');
    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.target || link.hasAttribute('download') || link.hasAttribute('data-admin-native')) return;
        const url = new URL(link.href, location.href);
        if (!isAdminUrl(url) || (url.hash && url.pathname === location.pathname && url.search === location.search)) return;
        event.preventDefault();
        if (canLeave()) navigate(url.href);
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method.toLowerCase() !== 'get' || form.target || !main.contains(form)) return;
        const url = new URL(form.action, location.href);
        if (!isAdminUrl(url)) return;
        event.preventDefault();
        const values = new FormData(form);
        if (event.submitter?.name) values.append(event.submitter.name, event.submitter.value);
        url.search = new URLSearchParams(values).toString();
        navigate(url.href);
    });
    main.addEventListener('input', event => {
        const form = event.target.closest('form');
        if (form && form.method.toLowerCase() !== 'get') dirty = true;
    });
    window.addEventListener('popstate', () => {
        if (!isAdminUrl(new URL(location.href))) return location.reload();
        if (canLeave()) navigate(location.href, { popstate: true });
        else history.pushState({}, '', currentUrl);
    });
    runScripts(document.getElementById('admin-page-scripts'));
}

(() => {
    if (typeof document === 'undefined') return;
    const toggle = document.querySelector('.admin-menu-toggle');
    const backdrop = document.querySelector('.sidebar-backdrop');
    const sidebar = document.getElementById('admin-sidebar');
    if (!toggle || !backdrop || !sidebar) return;
    const close = () => {
        document.body.classList.remove('admin-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
        backdrop.hidden = true;
    };
    toggle.addEventListener('click', () => {
        if (toggle.getAttribute('aria-expanded') === 'true') return close();
        document.body.classList.add('admin-menu-open');
        toggle.setAttribute('aria-expanded', 'true');
        backdrop.hidden = false;
        sidebar.querySelector('a')?.focus();
    });
    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            close();
            toggle.focus();
        }
    });
    window.matchMedia('(min-width: 901px)').addEventListener('change', event => {
        if (event.matches) close();
    });
    sidebar.querySelectorAll('a').forEach(link => {
        if (link.classList.contains('active')) link.setAttribute('aria-current', 'page');
    });
    initializeNavigation({ sidebar, close });
})();
