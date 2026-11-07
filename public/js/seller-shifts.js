(() => {
    const dialog = document.getElementById('seller-shifts');
    if (!dialog) return;
    const content = dialog.querySelector('[data-shift-content]');
    const status = dialog.querySelector('[data-shift-message]');
    let currentUrl = dialog.dataset.url;
    let opener;
    let pendingGet;
    let saving = false;
    const isShiftUrl = url => url.origin === location.origin && /^\/staff\/ca-cua-toi\/?$/.test(url.pathname);
    function message(text, error = false) {
        status.hidden = !text;
        status.textContent = text;
        status.setAttribute('role', error ? 'alert' : 'status');
    }
    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin', cache: 'no-store', ...options,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': dialog.dataset.token },
        });
        if (response.redirected || [401, 419].includes(response.status)) throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        const data = await response.json();
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Không thể cập nhật lịch ca.');
        return data;
    }
    async function load(url, notice = '') {
        pendingGet?.abort();
        const controller = new AbortController();
        pendingGet = controller;
        content.setAttribute('aria-busy', 'true');
        message('Đang tải lịch ca…');
        try {
            const data = await request(url, { signal: controller.signal });
            currentUrl = url;
            content.innerHTML = data.html;
            document.getElementById('seller-shift-status').innerHTML = data.shift_status;
            document.querySelector('.seller-live').textContent = data.on_shift ? 'Đang trong ca' : 'Ngoài giờ ca';
            message(notice);
        } catch (error) {
            if (error.name !== 'AbortError') message(error.message || 'Mất kết nối. Vui lòng thử lại.', true);
        } finally {
            if (pendingGet === controller) content.removeAttribute('aria-busy');
        }
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href);
        if (!isShiftUrl(url)) return;
        event.preventDefault();
        if (saving) return;
        if (!dialog.open) {
            opener = link;
            document.getElementById('seller-menu-backdrop').click();
            dialog.showModal();
        }
        load(url.href);
    });
    dialog.querySelector('[data-close-shifts]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { pendingGet?.abort(); opener?.focus(); });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
    dialog.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        event.preventDefault();
        if (saving || content.getAttribute('aria-busy') === 'true') return;
        if (form.method.toLowerCase() === 'get') {
            const url = new URL(form.action);
            url.search = new URLSearchParams(new FormData(form)).toString();
            await load(url.href);
            return;
        }
        saving = true;
        const buttons = [...content.querySelectorAll('button')];
        buttons.forEach(button => { button.disabled = true; });
        message('Đang lưu…');
        try {
            const data = await request(form.action, { method: 'POST', body: new FormData(form) });
            await load(currentUrl, data.message);
        } catch (error) {
            message(error.message || 'Mất kết nối. Vui lòng thử lại.', true);
        } finally {
            saving = false;
            buttons.forEach(button => { button.disabled = false; });
        }
    });
})();
