(() => {
    const form = document.getElementById('seat-booking-form');
    if (!form) return;
    const seats = [...form.querySelectorAll('.seat-checkbox')];
    const combos = [...form.querySelectorAll('[data-combo-price]')];
    const partyControl = form.elements.so_nguoi;
    const occupied = new Set(seats.filter(input => input.disabled));
    const capacity = input => Number(input.dataset.capacity);
    const message = document.getElementById('seat-count-message');
    const update = () => {
        const partySize = Number(partyControl.value);
        const validParty = partySize > 0 && partyControl.checkValidity();
        // Restore only a valid selection, including after back/forward navigation.
        let count = 0;
        seats.forEach(input => {
            if (input.checked && (!validParty || occupied.has(input) || count + capacity(input) > partySize)) {
                input.checked = false;
            }
            if (input.checked) count += capacity(input);
        });
        const selected = seats.filter(input => input.checked);
        const remaining = partySize - count;
        seats.forEach(input => {
            const limited = !occupied.has(input) && !input.checked && (!validParty || capacity(input) > remaining);
            input.disabled = occupied.has(input) || limited;
            input.closest('label').classList.toggle('dang_chon', input.checked);
            input.closest('label').classList.toggle('seat-limit', limited);
        });
        const total = selected.reduce((sum, input) => sum + Number(input.dataset.price), 0)
            + combos.reduce((sum, input) => sum + Number(input.dataset.comboPrice) * Math.max(0, Math.min(20, Number(input.value) || 0)), 0);
        document.getElementById('selected-seat-names').textContent = selected.map(input => input.dataset.seat).join(', ') || 'Chưa chọn ghế';
        document.getElementById('selected-seat-count').textContent = validParty ? `Đã chọn ${count}/${partySize} chỗ` : 'Chưa chọn số lượng';
        document.getElementById('booking-estimate').textContent = new Intl.NumberFormat('vi-VN').format(total) + ' đ';
        document.getElementById('booking-continue').disabled = !validParty || remaining !== 0;
        message.textContent = !validParty ? 'Chọn số lượng ở trên để bắt đầu chọn ghế. Ghế đôi tương ứng 2 người.' : remaining === 0
            ? 'Đã đủ chỗ. Bạn có thể bỏ chọn ghế để đổi sang ghế khác.'
            : `Cần chọn thêm ${remaining} chỗ. Ghế đôi tương ứng 2 người.`;
        return validParty && remaining === 0;
    };
    form.addEventListener('input', update);
    partyControl.addEventListener('change', () => {
        update();
        const url = new URL(window.location.href);
        if (partyControl.value) url.searchParams.set('so_nguoi', partyControl.value);
        else url.searchParams.delete('so_nguoi');
        window.history.replaceState(window.history.state, '', url);
    });
    form.addEventListener('submit', event => {
        if (!update()) event.preventDefault();
    });
    window.addEventListener('pageshow', update);
    update();
})();
