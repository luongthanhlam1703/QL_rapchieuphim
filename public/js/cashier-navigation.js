(() => {
    const isService = document.body.classList.contains('service-shell');
    const contentId = isService ? 'service-live-content' : 'cashier-live-content';
    const content = document.getElementById(contentId);
    const status = document.getElementById('seller-navigation-status');
    if (!content || !status) return;
    let activeGet, revision = 0, posting = false, polling = false;
    const supported = url => url.origin === location.origin && (isService
        ? /^\/staff\/dich-vu(?:\/tra-cuu)?\/?$/.test(url.pathname)
        : /^\/staff\/thu-ngan(?:\/(?:\d+|hoan-tien|bao-phong))?\/?$/.test(url.pathname));
    const message = (text, error = false) => {
        status.hidden = false;
        status.textContent = text;
        status.setAttribute('role', error ? 'alert' : 'status');
    };
    function refundTotal() {
        const total = [...content.querySelectorAll('.cashier-refund-form input[data-refund-amount]:checked:not(:disabled)')]
            .reduce((sum, input) => sum + Number(input.dataset.refundAmount), 0);
        const node = content.querySelector('[data-refund-total]');
        if (node) node.textContent = new Intl.NumberFormat('vi-VN').format(total);
    }
    document.addEventListener('change', event => { if (event.target.matches('[data-refund-amount]')) refundTotal(); });
    function ready() {
        refundTotal();
        document.dispatchEvent(new CustomEvent('cashier:updated'));
        document.querySelector('.admin-heading-title h1').textContent = document.title.split(' · ')[0];
        document.querySelectorAll('.admin-navigation a').forEach(link => {
            const url = new URL(link.href);
            if (supported(url)) link.classList.toggle('active', isService
                ? url.pathname === location.pathname
                : (['/hoan-tien', '/bao-phong'].some(path => url.pathname.endsWith(path) || location.pathname.endsWith(path))
                    ? url.pathname === location.pathname : true));
        });
        if (isService) document.getElementById('seller-notifications')?.close?.();
        document.body.classList.remove('seller-menu-open');
        document.getElementById('seller-menu-toggle').setAttribute('aria-expanded', 'false');
        document.getElementById('seller-menu-backdrop').hidden = true;
        const ticket = content.querySelector('[data-auto-print="true"]');
        if (ticket) {
            ticket.dataset.autoPrint = 'false';
            requestAnimationFrame(() => requestAnimationFrame(() => window.print()));
        }
    }
    async function navigate(target, { push = true, method = 'GET', body } = {}) {
        if (posting) return;
        const version = ++revision;
        activeGet?.abort();
        activeGet = method === 'GET' ? new AbortController() : null;
        posting = method !== 'GET';
        content.setAttribute('aria-busy', 'true');
        message('Đang cập nhật dữ liệu…');
        try {
            const response = await fetch(target, {
                method, body, signal: activeGet?.signal, credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (version !== revision) return;
            const url = new URL(response.url || target, location.href);
            if (url.pathname === '/staff/login' || response.status === 401) {
                location.assign('/staff/login?expired=1');
                return;
            }
            if (!response.ok || !supported(url)) throw new Error('Không cập nhật được. Hãy tải lại trang để kiểm tra trạng thái đơn.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (version !== revision) return;
            const next = page.getElementById(contentId);
            if (!next) throw new Error('Không đọc được nội dung. Hãy tải lại trang.');
            document.dispatchEvent(new CustomEvent('cashier:leaving'));
            content.replaceChildren(...next.childNodes);
            document.title = page.title;
            if (push) history.pushState({ cashier: true }, '', url.href);
            else if (url.href !== location.href) history.replaceState({ cashier: true }, '', url.href);
            status.hidden = true;
            ready();
        } catch (error) {
            if (error.name !== 'AbortError' && version === revision) {
                message(method === 'GET' ? (error.message || 'Mất kết nối. Vui lòng thử lại.') :
                    'Chưa nhận được kết quả xử lý. Hãy tải lại trang kiểm tra trạng thái đơn trước khi thao tác lại.', true);
            }
        } finally {
            if (version === revision) content.removeAttribute('aria-busy');
            posting = false;
        }
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (event.defaultPrevented || !link || link.target || link.hasAttribute('download') || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (!supported(url) || url.hash || (!content.contains(link) && !link.closest('.sidebar') && !(isService && link.hasAttribute('data-service-order')))) return;
        event.preventDefault();
        navigate(url.href);
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !content.contains(form)) return;
        const url = new URL(form.action, location.href);
        const method = form.method.toUpperCase();
        if (!(supported(url) || (method === 'POST' && url.origin === location.origin && (isService
            ? /^\/staff\/dich-vu\/\d+\/giao$/.test(url.pathname)
            : /^\/staff\/thu-ngan\/(?:\d+\/(?:xac-nhan|huy|hoan-tien)|hoan-tien\/\d+\/(?:nhan|hoan-tat|tu-choi))$/.test(url.pathname))))) return;
        event.preventDefault();
        const body = new FormData(form);
        if (method === 'GET') {
            url.search = new URLSearchParams(body).toString();
            navigate(url.href);
        } else navigate(url.href, { method, body });
    });
    document.addEventListener('cashier:navigate', event => {
        const url = new URL(event.detail.url, location.href);
        if (supported(url)) navigate(url.href);
    });
    window.addEventListener('popstate', () => {
        if (posting) { location.reload(); return; }
        if (supported(new URL(location.href))) navigate(location.href, { push: false });
        else location.reload();
    });
    setInterval(async () => {
        if (document.hidden || posting || polling || content.hasAttribute('aria-busy')) return;
        if (isService) {
            if (!content.querySelector('[data-service-poll="true"]') || content.querySelector('input:focus, select:focus')) return;
        } else if (!content.querySelector('[data-cashier-poll="true"]') || content.querySelector('#cashier-search')?.value.trim()) return;
        polling = true;
        const version = revision;
        try {
            const response = await fetch(location.href, { cache: 'no-store', headers: { Accept: 'text/html', 'X-Staff-Background': '1' } });
            if (!response.ok || version !== revision) return;
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (version !== revision) return;
            if (isService) {
                const count = page.querySelector('[data-notification-count]')?.textContent;
                if (count != null) document.querySelectorAll('[data-notification-count]').forEach(node => { node.textContent = count; });
            }
            for (const id of ['service-new-orders', 'service-queue', 'service-personal-stats', 'cashier-orders', 'cashier-created-count', 'cashier-collected-count', 'cashier-pending-count', 'cashier-refund-count', 'cashier-refund-amount', 'cashier-refund-tab-count', 'cashier-refund-alert']) {
                const current = content.querySelector(`#${id}`), fresh = page.getElementById(id);
                if (current && fresh) current.replaceWith(fresh);
            }
        } catch { /* Keep the current list on transient failures. */ }
        finally { polling = false; }
    }, 10000);
    ready();
})();
