(() => {
    const root = document.getElementById('usher-workspace');
    if (!root) return;
    const result = document.getElementById('usher-result');
    const data = document.getElementById('usher-data');
    const status = document.getElementById('usher-data-status');
    let scanning = false, revision = 0, getController, refreshing = false;
    let currentUrl = new URL(location.href);
    const supported = url => url.origin === location.origin && /^\/staff\/soat-ve\/?$/.test(url.pathname);
    function showResult(message, ticket = null, kind = 'error', group = null) {
        result.hidden = false;
        result.dataset.kind = kind;
        result.replaceChildren();
        const heading = document.createElement('strong');
        heading.textContent = message;
        result.append(heading);
        if (ticket) {
            const details = document.createElement('p');
            details.textContent = `${ticket.code} · ${ticket.customer} · ${ticket.movie} · ${ticket.room} · Ghế ${ticket.seat} · ${ticket.show} · Vào lúc ${ticket.scanned_at}`;
            result.append(details);
        }
        if (group) {
            const details = document.createElement('p');
            details.textContent = `${group.code} · ${group.customer} · ${group.room} · ${group.guests} khách dự kiến · ${group.show} · Đón lúc ${group.scanned_at}`;
            result.append(details);
        }
    }
    async function refresh(target = currentUrl, { push = false, filters = false, quiet = false } = {}) {
        const version = ++revision;
        getController?.abort();
        getController = new AbortController();
        refreshing = true;
        if (!quiet) data.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(target, { signal: getController.signal, credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'text/html', ...(quiet ? { 'X-Staff-Background': '1' } : {}) } });
            const finalUrl = new URL(response.url || target, location.href);
            if (!supported(finalUrl)) { location.assign(finalUrl.href); return; }
            if (!response.ok) throw new Error('Không cập nhật được danh sách. Hãy kiểm tra bộ lọc hoặc tải lại trang.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (version !== revision) return;
            const next = page.getElementById('usher-data');
            if (!next) throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
            data.replaceChildren(...next.childNodes);
            if (filters) {
                const form = document.getElementById('usher-filters');
                form.replaceChildren(...page.getElementById('usher-filters').childNodes);
            }
            currentUrl = finalUrl;
            if (push) history.pushState({ usher: true }, '', finalUrl.href);
            status.hidden = true;
        } catch (error) {
            if (error.name !== 'AbortError' && version === revision) {
                status.hidden = false;
                status.textContent = error.message || 'Mất kết nối. Danh sách chưa được cập nhật.';
            }
        } finally {
            if (version === revision) { refreshing = false; data.removeAttribute('aria-busy'); }
        }
    }
    async function scan(code, manual = false) {
        if (scanning) return;
        code = code.trim().toUpperCase();
        if (!code || code.length > 60) { showResult('Mã vé không hợp lệ.'); return; }
        scanning = true;
        const submit = document.querySelector('#usher-scan-form button');
        submit.disabled = true;
        showResult('Đang kiểm tra mã…', null, 'pending');
        try {
            const show = document.getElementById('usher-show').value;
            const response = await fetch(root.dataset.scanUrl, { method: 'POST', credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.token },
                body: JSON.stringify({ ma_ve: code, suat_chieu_id: show || null }) });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const reason = Object.values(payload.errors || {}).flat()[0] ||
                    ([401, 419].includes(response.status) ? 'Phiên làm việc đã hết hạn. Hãy tải lại và đăng nhập.' : payload.message || 'Không thể cho vào rạp.');
                showResult(reason);
            } else {
                showResult(payload.message, payload.ticket, 'success', payload.group);
                document.getElementById('usher-code').value = '';
                currentUrl.searchParams.delete('ma_ve');
            }
            await refresh(currentUrl, { quiet: true });
        } catch {
            showResult('Chưa nhận được kết quả. Kiểm tra danh sách Đã vào trước khi quét lại; hệ thống không tự gửi lại yêu cầu.');
        } finally {
            scanning = false;
            submit.disabled = false;
            if (manual) {
                const input = document.getElementById('usher-code');
                input.focus?.();
                input.select?.();
            }
        }
    }
    document.addEventListener('usher:scan', event => scan(event.detail.code));
    root.addEventListener('submit', event => {
        if (event.target.id === 'usher-scan-form') {
            event.preventDefault();
            scan(document.getElementById('usher-code').value, true);
        } else if (event.target.id === 'usher-filters') {
            event.preventDefault();
            const url = new URL(root.dataset.listUrl);
            url.search = new URLSearchParams(new FormData(event.target)).toString();
            refresh(url, { push: true, filters: true });
        }
    });
    root.addEventListener('change', event => {
        if (event.target.id === 'usher-date') document.getElementById('usher-show').value = '';
    });
    root.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target) return;
        const url = new URL(link.href);
        if (!supported(url)) return;
        event.preventDefault();
        refresh(url, { push: true, filters: true });
    });
    window.addEventListener('popstate', () => { if (supported(new URL(location.href))) refresh(location.href, { filters: true }); else location.reload(); });
    setInterval(() => {
        if (!document.hidden && !scanning && !refreshing && !root.querySelector('#usher-filters :focus')) refresh(currentUrl, { quiet: true });
    }, 10000);
})();
