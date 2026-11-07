(() => {
    if (window.staffSessionInstalled) return;
    window.staffSessionInstalled = true;
    const settings = document.currentScript.dataset;
    setTimeout(() => document.getElementById('staff-expiry-toast')?.remove(), 10000);
    const originalFetch = window.fetch.bind(window);
    let redirecting = false;
    const goToLogin = () => {
        if (redirecting) return;
        redirecting = true;
        window.location.replace(`${settings.loginUrl}?expired=1`);
    };
    // Covers asynchronous admin navigation, form requests and background refresh.
    window.fetch = async (...args) => {
        const response = await originalFetch(...args);
        const url = new URL(args[0] instanceof Request ? args[0].url : String(args[0]), location.href);
        if (url.origin === location.origin && /^\/(admin|staff)(\/|$)/.test(url.pathname)
            && [401, 419].includes(response.status)) goToLogin();
        return response;
    };

    let lastSent = Date.now();
    let trailing;
    let pending = false;
    async function keepAlive() {
        if (pending || redirecting || document.getElementById('login-form')) return;
        pending = true;
        lastSent = Date.now();
        try {
            await window.fetch(settings.activityUrl, {
                method: 'POST', credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('form input[name="_token"]')?.value || settings.token },
            });
        } catch (_) { /* The next operation will retry after a network interruption. */ }
        finally { pending = false; }
    }
    function activity(event) {
        if (!event.isTrusted || document.hidden || document.getElementById('login-form')) return;
        if (Date.now() - lastSent >= 30000) keepAlive();
        clearTimeout(trailing);
        trailing = setTimeout(keepAlive, 1000);
    }
    for (const name of ['pointerdown', 'pointermove', 'keydown', 'input', 'scroll', 'touchstart']) {
        document.addEventListener(name, activity, { passive: true });
    }
})();
