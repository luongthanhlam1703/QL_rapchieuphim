(() => {
    const form = document.querySelector('form.booking-workspace');
    let pending = false;
    let createdReceipt;
    function showError(message) {
        let box = document.getElementById('booking-form-error');
        if (!box) {
            box = document.createElement('div');
            box.id = 'booking-form-error';
            box.className = 'error';
            box.setAttribute('role', 'alert');
            box.tabIndex = -1;
            form.prepend(box);
        }
        box.textContent = message;
        box.focus();
    }
    async function showReceipt(url) {
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' } });
        if (response.redirected && new URL(response.url).pathname === '/staff/login') {
            window.parent.location.assign('/staff/login?expired=1');
            return;
        }
        if (!response.ok) throw new Error('Đơn đã tạo nhưng chưa tải được phiếu. Bấm “Xem phiếu đã tạo” để thử lại.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const receipt = page.querySelector('main.page');
        if (!receipt?.querySelector('.order-slip')) throw new Error('Không tải được phiếu đơn hàng.');
        document.querySelector('main.page').replaceChildren(...receipt.childNodes);
        window.scrollTo(0, 0);
        window.parent.postMessage({ type: 'seller-booking-created' }, location.origin);
    }
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending) return;
        pending = true;
        const button = form.querySelector('button[type="submit"]');
        const original = button.textContent;
        button.disabled = true;
        button.textContent = createdReceipt ? 'Đang tải phiếu…' : 'Đang tạo đơn…';
        try {
            if (!createdReceipt) {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if ([401, 419].includes(response.status)) {
                    window.parent.location.assign('/staff/login?expired=1');
                    return;
                }
                const data = await response.json();
                if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Không thể tạo đơn.');
                if (!data.receipt_url) throw new Error('Không tìm thấy phiếu đơn hàng.');
                createdReceipt = data.receipt_url;
                window.parent.postMessage({ type: 'seller-order-updated' }, location.origin);
            }
            await showReceipt(createdReceipt);
        } catch (failure) {
            showError(failure.message || 'Không thể kết nối. Vui lòng kiểm tra đơn đã tạo trước khi thử lại.');
        } finally {
            pending = false;
            button.disabled = false;
            button.textContent = createdReceipt ? 'Xem phiếu đã tạo' : original;
        }
    });
})();
