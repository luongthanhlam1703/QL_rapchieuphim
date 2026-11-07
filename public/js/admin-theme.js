(() => {
    const storageKey = 'cineviet-admin-theme';
    const root = document.documentElement;
    function applyTheme(theme) {
        const light = theme === 'light';
        root.dataset.adminTheme = light ? 'light' : 'dark';
        document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', light ? 'light' : 'dark');
        document.querySelectorAll('.admin-theme-toggle').forEach(button => {
            const label = light ? 'Chuyển sang giao diện tối' : 'Chuyển sang giao diện sáng';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.setAttribute('aria-pressed', String(light));
        });
        window.dispatchEvent(new CustomEvent('admin-theme-change', { detail: { theme: root.dataset.adminTheme } }));
    }
    const setTheme = theme => {
        applyTheme(theme);
        try { localStorage.setItem(storageKey, root.dataset.adminTheme); } catch (error) { /* Apply without storage. */ }
    };
    window.CineVietTheme = { apply: applyTheme, set: setTheme };
    let savedTheme;
    try { savedTheme = localStorage.getItem(storageKey); } catch (error) { /* The toggle still works without storage. */ }
    // Apply before loading styles to avoid flashing the wrong theme.
    applyTheme(savedTheme);
    document.addEventListener('DOMContentLoaded', () => {
        applyTheme(root.dataset.adminTheme);
        document.querySelectorAll('.admin-theme-toggle').forEach(button => button.addEventListener('click', () => {
            setTheme(root.dataset.adminTheme === 'light' ? 'dark' : 'light');
        }));
    });
    window.addEventListener('storage', event => {
        if (event.key === storageKey || event.key === null) applyTheme(event.newValue);
    });
})();
