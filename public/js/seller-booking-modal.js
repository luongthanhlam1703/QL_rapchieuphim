(() => {
    const modal = document.getElementById('seller-booking-modal');
    const frame = document.getElementById('seller-booking-frame');
    const loading = modal.querySelector('.seller-booking-loading');
    let opener;
    const syncTheme = () => {
        try { frame.contentWindow.CineVietTheme?.apply(document.documentElement.dataset.adminTheme); }
        catch (_) { /* The frame may still be navigating. Its load handler retries. */ }
    };
    window.addEventListener('admin-theme-change', syncTheme);

    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-booking-modal],a[data-booking-receipt]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        opener = link;
        document.getElementById('seller-booking-title').textContent = link.hasAttribute('data-booking-receipt') ? 'Phiếu thanh toán tại quầy' : 'Chọn ghế & tạo đơn';
        loading.hidden = false;
        frame.hidden = true;
        const url = new URL(link.href);
        url.searchParams.set('modal', '1');
        frame.src = url.href;
        if (!modal.open) modal.showModal();
        document.body.classList.add('seller-booking-open');
    });

    const close = () => modal.close();
    modal.querySelector('[data-close-booking]').addEventListener('click', close);
    // Keep in-progress bookings open on Escape and backdrop clicks.
    modal.addEventListener('cancel', event => event.preventDefault());
    modal.addEventListener('close', () => {
        frame.src = 'about:blank';
        document.body.classList.remove('seller-booking-open');
        opener?.focus({ preventScroll: true });
    });
    window.addEventListener('message', event => {
        if (event.origin !== location.origin || event.source !== frame.contentWindow) return;
        if (event.data?.type === 'seller-order-updated') window.SellerNavigation?.refresh();
        if (event.data?.type === 'seller-booking-created') document.getElementById('seller-booking-title').textContent = 'Phiếu thanh toán tại quầy';
    });
    frame.addEventListener('load', () => {
        if (!modal.open) return;
        try {
            const url = new URL(frame.contentWindow.location.href);
            if (url.protocol === 'about:') return;
            if (url.origin !== location.origin) return;
            if (url.pathname === '/staff/ban-ve') {
                // A closed screening returns to the list with a server message.
                loading.textContent = 'Suất chiếu không còn mở bán. Bấm × để chọn suất khác.';
                window.SellerNavigation?.refresh();
                return;
            }
            if (!/^\/staff\/ban-ve\/(\d+\/chon-ghe|ve\/\d+)$/.test(url.pathname)) {
                // Show the order receipt or the internal login in the main window.
                if (url.pathname === '/staff/login') url.searchParams.set('expired', '1');
                location.assign(url.href);
                return;
            }
            loading.hidden = true;
            frame.hidden = false;
            syncTheme();
        } catch (_) {
            loading.textContent = 'Không tải được sơ đồ ghế. Đóng bảng và chọn lại suất chiếu.';
        }
    });
})();
