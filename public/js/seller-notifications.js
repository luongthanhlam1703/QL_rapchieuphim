(() => {
    const dialog = document.getElementById('seller-notifications');
    const trigger = document.querySelector('[data-seller-notifications]');
    if (!dialog || !trigger) return;
    const list = dialog.querySelector('[data-notification-list]');
    const status = dialog.querySelector('[data-notification-status]');
    let pending;
    function message(text) {
        status.hidden = !text;
        status.textContent = text;
    }
    function updateCount(count) {
        document.querySelectorAll('[data-notification-count]').forEach(node => { node.textContent = count; });
    }
    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin', cache: 'no-store', ...options,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': dialog.dataset.token },
        });
        if (response.redirected || [401, 419].includes(response.status)) throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        if (!response.ok) throw new Error('Không thể cập nhật thông báo. Vui lòng thử lại.');
        return response.json();
    }
    async function load(url) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        message('Đang tải thông báo…');
        list.setAttribute('aria-busy', 'true');
        try {
            const data = await request(url, { signal: controller.signal });
            list.innerHTML = data.html;
            updateCount(data.unread_count);
            message('');
        } catch (error) {
            if (error.name !== 'AbortError') message(error.message || 'Mất kết nối. Vui lòng thử lại.');
        } finally {
            if (pending === controller) list.removeAttribute('aria-busy');
        }
    }
    trigger.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        document.getElementById('seller-menu-backdrop').click();
        dialog.showModal();
        load(trigger.href);
    });
    dialog.querySelector('[data-close-notifications]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { pending?.abort(); trigger.focus(); });
    dialog.addEventListener('click', async event => {
        if (event.target === dialog) {
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        }
        const page = event.target.closest('[data-notification-page]');
        if (page) { load(page.dataset.notificationPage); return; }
        const button = event.target.closest('[data-read-notification]');
        if (!button || button.disabled) return;
        button.disabled = true;
        try {
            const data = await request(button.dataset.readNotification, { method: 'PATCH' });
            updateCount(data.unread_count);
            button.closest('[data-notification-id]').querySelector('[data-unread-label]')?.remove();
            button.remove();
            message('Đã đánh dấu thông báo là đã đọc.');
        } catch (error) {
            message(error.message || 'Mất kết nối. Vui lòng thử lại.');
            button.disabled = false;
        }
    });
})();
