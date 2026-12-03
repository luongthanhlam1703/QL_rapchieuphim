export function initTicketCancellation(root) {
    const dialog = root.querySelector('#ticket-return-dialog');
    if (dialog) {
        root.querySelector('[data-ticket-return-open]')?.addEventListener('click', () => dialog.showModal());
        dialog.querySelectorAll('[data-ticket-return-close]').forEach(button => {
            button.addEventListener('click', () => dialog.close());
        });
        if (dialog.hasAttribute('data-open-on-validation')) dialog.showModal();
    }

    const timers = [...root.querySelectorAll('[data-ticket-cancel-seconds]')].map(node => ({
        node,
        deadline: performance.now() + Number(node.dataset.ticketCancelSeconds) * 1000,
        statusUrl: node.closest('[data-ticket-cancel-status-url]')?.dataset.ticketCancelStatusUrl,
        checking: false,
    }));
    if (timers.length === 0) return () => {};
    const controller = new AbortController();

    async function checkStatus(timer) {
        timer.checking = true;
        try {
            const response = await fetch(timer.statusUrl, {
                cache: 'no-store',
                credentials: 'same-origin',
                signal: controller.signal,
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (result.trang_thai !== 'cho_huy') {
                window.location.reload();
            } else {
                timer.deadline = performance.now() + Math.max(2, result.giay_con_lai) * 1000;
            }
        } catch {
            if (!controller.signal.aborted) {
                const feedback = timer.node.closest('[data-ticket-cancel-status-url]').querySelector('[data-ticket-cancel-feedback]');
                if (feedback) feedback.textContent = 'Chưa kiểm tra được kết quả. Đang thử lại…';
                timer.deadline = performance.now() + 5000;
            }
        } finally {
            timer.checking = false;
        }
    }

    function update() {
        for (const timer of timers) {
            const seconds = Math.max(0, Math.ceil((timer.deadline - performance.now()) / 1000));
            timer.node.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
            if (!seconds && timer.statusUrl && !timer.checking) checkStatus(timer);
        }
    }

    update();
    const interval = window.setInterval(update, 250);
    return () => {
        window.clearInterval(interval);
        controller.abort();
    };
}

if (document.body.classList.contains('ticket-detail-page')) initTicketCancellation(document);
