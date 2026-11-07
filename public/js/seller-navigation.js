(() => {
    const content = document.getElementById('seller-live-content');
    const status = document.getElementById('seller-navigation-status');
    let activeGet;
    let revision = 0;
    const isList = url => url.origin === location.origin && /^\/staff\/ban-ve\/?$/.test(url.pathname);
    function error(message) {
        status.hidden = false;
        status.setAttribute('role', 'alert');
        status.textContent = message;
    }
    async function navigate(target, { push = true, method = 'GET', body } = {}) {
        const version = ++revision;
        activeGet?.abort();
        const controller = method === 'GET' ? new AbortController() : null;
        activeGet = controller;
        content.setAttribute('aria-busy', 'true');
        status.hidden = false;
        status.setAttribute('role', 'status');
        status.textContent = 'Đang cập nhật…';
        try {
            const response = await fetch(target, {
                method, body, signal: controller?.signal, credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (version !== revision) return;
            const finalUrl = new URL(response.url || target, location.href);
            if (finalUrl.pathname === '/staff/login' || [401, 419].includes(response.status)) {
                location.assign('/staff/login?expired=1');
                return;
            }
            if (!response.ok) {
                const failure = await response.json().catch(() => ({}));
                throw new Error(failure.message || 'Không thể cập nhật dữ liệu. Vui lòng thử lại.');
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (version !== revision) return;
            const next = page.getElementById('seller-live-content');
            if (!next || !isList(finalUrl)) throw new Error('Phản hồi không hợp lệ. Vui lòng thử lại.');
            content.replaceChildren(...next.childNodes);
            if (push && finalUrl.href !== location.href) history.pushState({ seller: true }, '', finalUrl.href);
            document.querySelectorAll('.admin-navigation a').forEach(link => {
                const url = new URL(link.href);
                if (isList(url)) link.classList.toggle('active',
                    (url.searchParams.get('tab') === 'da_tao') === (finalUrl.searchParams.get('tab') === 'da_tao'));
            });
            status.hidden = true;
        } catch (failure) {
            if (failure.name !== 'AbortError' && version === revision) error(failure.message || 'Mất kết nối. Vui lòng thử lại.');
        } finally {
            if (version === revision) content.removeAttribute('aria-busy');
        }
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href);
        if (!isList(url)) return;
        event.preventDefault();
        navigate(url.href);
    });
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        if (form.matches('.seller-filter')) {
            event.preventDefault();
            const url = new URL(form.action);
            url.search = new URLSearchParams(new FormData(form)).toString();
            navigate(url.href);
        } else if (/\/staff\/ban-ve\/ve\/\d+\/huy$/.test(new URL(form.action).pathname)) {
            event.preventDefault();
            if (form.dataset.pending) return;
            form.dataset.pending = 'true';
            const submit = form.querySelector('button[type="submit"]');
            if (submit) submit.disabled = true;
            await navigate(form.action, { method: 'POST', body: new FormData(form) });
            delete form.dataset.pending;
            if (submit) submit.disabled = false;
        }
    });
    window.addEventListener('popstate', () => {
        if (isList(new URL(location.href))) navigate(location.href, { push: false });
    });
    window.SellerNavigation = { refresh: () => navigate(location.href, { push: false }), navigate };
})();
