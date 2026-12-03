import { createAccountNavigator, isAccountUrl } from './account-navigation.js';
import { initAccountProfile } from './account-profile.js';
import { initAccountBankLink } from './account-bank-link.js';
import { initTicketCancellation } from './ticket-cancellation.js';

const shell = document.getElementById('account-shell');
if (shell) {
    const panel = document.getElementById('account-panel');
    const status = document.getElementById('account-navigation-status');
    const errorBox = document.getElementById('account-navigation-error');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const accountPaths = [...document.querySelectorAll('.account-nav .account-tab')].map(link => new URL(link.href).pathname);
    const isAccountDestination = url => isAccountUrl(url, location.origin, accountPaths);
    let disposeProfile = initProfilePanel();
    let panelAnimation;

    function initProfilePanel() {
        const disposeAvatar = initAccountProfile();
        const disposeBankLink = initAccountBankLink(panel);
        const disposeTicketCancellation = initTicketCancellation(panel);
        return () => {
            disposeTicketCancellation();
            disposeBankLink();
            disposeAvatar();
        };
    }

    function updateActiveTab(url) {
        document.querySelectorAll('.account-nav .account-tab, .account-menu-panel > a').forEach(link => {
            const active = new URL(link.href).pathname === url.pathname;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
        const active = document.querySelector('.account-nav .account-tab.active');
        const nav = active?.closest('nav');
        if (nav && nav.scrollWidth > nav.clientWidth) {
            nav.scrollTo({ left: Math.max(0, active.offsetLeft - nav.offsetLeft - 16), behavior: reduceMotion.matches ? 'instant' : 'smooth' });
        }
    }

    function revealHash(url) {
        if (!url.hash) return;
        const target = document.getElementById(url.hash.slice(1));
        if (!target || !panel.contains(target)) return;
        target.classList.add('is-visible');
        target.scrollIntoView({ block: 'start', behavior: reduceMotion.matches ? 'instant' : 'smooth' });
    }

    const navigate = createAccountNavigator({
        async fetchPage(url, signal) {
            const response = await fetch(url, {
                signal, credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const destination = new URL(response.url || url.href);
            if (!isAccountDestination(destination)) {
                // Expired sessions continue through the normal login flow.
                location.assign(destination.href);
                throw Object.assign(new Error('Session redirect'), { redirecting: true });
            }
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextPanel = page.getElementById('account-panel');
            if (!nextPanel) throw new Error('Missing account content');
            destination.hash = url.hash;
            return { panel: nextPanel, title: page.title, url: destination };
        },
        renderPage(page) {
            page.previousScroll = window.scrollY;
            disposeProfile();
            panelAnimation?.cancel();
            panel.replaceChildren(...page.panel.childNodes);
            disposeProfile = initProfilePanel();
        },
        commitPage(page, options) {
            if (!options.popstate) {
                history.replaceState({ ...history.state, accountScroll: page.previousScroll }, '', location.href);
                history.pushState({ accountScroll: window.scrollY }, '', page.url);
            }
            document.title = page.title;
            updateActiveTab(page.url);
            panel.focus({ preventScroll: true });
            if (options.popstate) window.scrollTo({ top: options.scrollY || 0, behavior: 'instant' });
            revealHash(page.url);
            status.textContent = `Đã mở ${document.querySelector('.account-nav .account-tab.active')?.textContent.trim() || 'nội dung tài khoản'}.`;
            if (!reduceMotion.matches && panel.animate) {
                panelAnimation = panel.animate([
                    { opacity: .3, transform: 'translateY(5px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ], { duration: 160, easing: 'ease-out' });
            }
        },
        setLoading(loading, url) {
            shell.classList.toggle('is-loading', loading);
            panel.setAttribute('aria-busy', String(loading));
            document.querySelectorAll('.account-nav .account-tab').forEach(link => {
                link.classList.toggle('is-pending', loading && new URL(link.href).pathname === url.pathname);
            });
            if (loading) {
                panel.style.minHeight = `${panel.getBoundingClientRect().height}px`;
                errorBox.hidden = true;
                status.textContent = 'Đang tải nội dung…';
            } else {
                panel.style.minHeight = '';
            }
        },
        reportError(error, url, options) {
            // Leave the current panel and URL intact when the network fails.
            errorBox.replaceChildren(document.createTextNode('Chưa tải được nội dung. '));
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Thử lại';
            retry.addEventListener('click', () => navigate(url, options), { once: true });
            const fallback = document.createElement('a');
            fallback.href = url.href;
            fallback.textContent = 'Mở trang trực tiếp';
            fallback.dataset.nativeNavigation = 'true';
            errorBox.append(retry, document.createTextNode(' · '), fallback);
            errorBox.hidden = false;
            status.textContent = 'Không thể tải nội dung. Tab hiện tại vẫn được giữ.';
        },
    });

    function openAccountUrl(url, options = {}) {
        if (!options.popstate && !shell.classList.contains('is-loading') && url.pathname === location.pathname && url.search === location.search) {
            if (url.hash !== location.hash) history.pushState({ accountScroll: window.scrollY }, '', url);
            revealHash(url);
            return;
        }
        navigate(url, options);
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.target || link.hasAttribute('download') || link.dataset.nativeNavigation) return;
        const url = new URL(link.href, location.href);
        if (!isAccountDestination(url)) return;
        event.preventDefault();
        openAccountUrl(url);
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!panel.contains(form) || form.method.toLowerCase() !== 'get') return;
        const url = new URL(form.action, location.href);
        if (!isAccountDestination(url)) return;
        event.preventDefault();
        url.search = new URLSearchParams(new FormData(form)).toString();
        openAccountUrl(url);
    });

    window.addEventListener('popstate', event => {
        const url = new URL(location.href);
        if (isAccountDestination(url)) openAccountUrl(url, { popstate: true, scrollY: event.state?.accountScroll });
    });
    history.replaceState({ ...history.state, accountScroll: window.scrollY }, '', location.href);
    updateActiveTab(new URL(location.href));
    revealHash(new URL(location.href));
}
