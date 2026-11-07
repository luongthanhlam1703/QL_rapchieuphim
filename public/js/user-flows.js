(() => {
    const notice = document.querySelector('[data-hold-until]');
    if (!notice) return;
    const deadline = Date.parse(notice.dataset.holdUntil);
    if (!Number.isFinite(deadline)) return;
    let timer;
    const tick = () => {
        const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        const clock = notice.querySelector('[data-hold-clock]');
        clock.textContent = seconds > 0
            ? `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`
            : 'Đã hết thời gian giữ ghế';
        if (seconds === 0) {
            notice.classList.add('is-expired');
            notice.querySelector('small').textContent = 'Vui lòng quay lại lịch chiếu để chọn ghế mới.';
            document.querySelectorAll('[form="checkout-payment-form"][type="submit"]').forEach(button => {
                button.disabled = true;
            });
            clearInterval(timer);
        }
    };
    timer = setInterval(tick, 1000);
    window.addEventListener('pageshow', tick);
    document.addEventListener('visibilitychange', tick);
    tick();
})();
