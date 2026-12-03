export function initAccountBankLink(panel) {
    for (const button of panel.querySelectorAll('[data-private-toggle]')) {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? input.dataset.visibleType : 'password';
            input.readOnly = !show;
            button.setAttribute('aria-pressed', String(show));
        });
    }

    const dialog = panel.querySelector('#bank-link-dialog');
    if (!dialog) return () => {};

    const form = dialog.querySelector('#bank-link-form');
    const open = panel.querySelector('#bank-link-open');
    const summary = panel.querySelector('#bank-link-summary');
    const { bank_name: bankName, account_holder_name: accountHolder, account_number: accountNumber, otp } = form.elements;
    const accountFields = [bankName, accountHolder, accountNumber];
    const send = dialog.querySelector('#bank-otp-send');
    const confirm = dialog.querySelector('#bank-link-confirm');
    const feedback = dialog.querySelector('#bank-link-feedback');
    const requests = new AbortController();
    let resendAt = Date.now() + Number(form.dataset.retryAfter) * 1000;
    let expiresAt = 0;
    let codeSent = resendAt > Date.now();
    let pending = false;
    let timer;

    function showFeedback(message, isError = false) {
        feedback.textContent = message;
        feedback.toggleAttribute('data-error', isError);
    }

    function updateControls() {
        window.clearTimeout(timer);
        const now = Date.now();
        const seconds = Math.max(0, Math.ceil((resendAt - now) / 1000));
        if (expiresAt && expiresAt <= now) {
            expiresAt = 0;
            showFeedback('Mã OTP đã hết hiệu lực. Hãy gửi lại mã.', true);
        }
        send.disabled = pending || seconds > 0;
        send.textContent = seconds > 0 ? `Gửi lại (${seconds}s)` : (codeSent ? 'Gửi lại mã' : 'Gửi mã');
        confirm.disabled = pending;
        if (dialog.open && (seconds > 0 || expiresAt)) {
            timer = window.setTimeout(updateControls, seconds > 0 ? 1000 : expiresAt - now);
        }
    }

    async function submitBankRequest(url, fields, onSuccess) {
        pending = true;
        showFeedback('');
        updateControls();
        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify(Object.fromEntries(fields.map(field => [field.name, field.value]))),
                signal: requests.signal,
            });
            const result = await response.json().catch(() => ({}));
            if (response.status === 401 || response.status === 419) {
                showFeedback('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang và đăng nhập.', true);
                return;
            }
            if (!response.ok) {
                const retryAfter = Number(result.retry_after ?? response.headers.get('Retry-After'));
                if (response.status === 429 && retryAfter > 0) {
                    resendAt = Date.now() + retryAfter * 1000;
                }
                const validationMessage = Object.values(result.errors ?? {}).flat()[0];
                showFeedback(validationMessage ?? result.message ?? 'Chưa thể xử lý yêu cầu. Vui lòng thử lại.', true);
                return;
            }
            onSuccess(result);
        } catch (error) {
            if (!requests.signal.aborted) {
                showFeedback('Không thể kết nối. Vui lòng thử lại.', true);
            }
        } finally {
            pending = false;
            if (!requests.signal.aborted) updateControls();
        }
    }

    open.addEventListener('click', () => {
        dialog.showModal();
        updateControls();
    });
    for (const button of dialog.querySelectorAll('[data-bank-close]')) {
        button.addEventListener('click', () => dialog.close());
    }
    dialog.addEventListener('close', () => window.clearTimeout(timer));

    send.addEventListener('click', () => {
        if (!accountFields.every(field => field.reportValidity())) return;
        submitBankRequest(form.dataset.otpUrl, accountFields, result => {
            const now = Date.now();
            resendAt = now + result.retry_after * 1000;
            expiresAt = now + result.expires_in * 1000;
            codeSent = true;
            otp.value = '';
            showFeedback(result.message);
            if (dialog.open) otp.focus();
        });
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (pending) return;
        submitBankRequest(form.action, [...accountFields, otp], result => {
            summary.textContent = `${result.message} ${result.bank_name} · ${result.masked_account_number}`;
            summary.hidden = false;
            open.textContent = 'Đổi ngân hàng / ví điện tử';
            form.reset();
            bankName.value = result.bank_name;
            expiresAt = 0;
            dialog.close();
        });
    });

    return () => {
        window.clearTimeout(timer);
        requests.abort();
        if (dialog.open) dialog.close();
    };
}
