// Keep transport ordering separate from the DOM so rapid clicks cannot render stale tabs.
export function createAccountNavigator({ fetchPage, renderPage, commitPage, setLoading, reportError }) {
    let revision = 0;
    let controller;

    return async function navigate(url, options = {}) {
        const current = ++revision;
        controller?.abort();
        controller = new AbortController();
        setLoading(true, url);
        try {
            const page = await fetchPage(url, controller.signal);
            if (current !== revision) return false;
            renderPage(page);
            commitPage(page, options);
            return true;
        } catch (error) {
            if (current === revision && error.name !== 'AbortError' && !error.redirecting) reportError(error, url, options);
            return false;
        } finally {
            if (current === revision) setLoading(false, url);
        }
    };
}

export function isAccountUrl(url, origin, paths = ['/profile', '/phim-xem-sau', '/ve-cua-toi', '/lich-su-giao-dich']) {
    return url.origin === origin && paths.includes(url.pathname);
}
