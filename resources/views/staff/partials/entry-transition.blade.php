<script>
    document.addEventListener('DOMContentLoaded', () => {
        try {
            const startedAt = Number(sessionStorage.getItem('staff-entry-transition'));
            sessionStorage.removeItem('staff-entry-transition');
            if (startedAt && Date.now() - startedAt < 15000 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches && document.body.animate) {
                document.body.animate([
                    { opacity: 0, transform: 'translateX(60px)' },
                    { opacity: 1, transform: 'translateX(0)' },
                ], { duration: 350, easing: 'ease-out' });
            }
        } catch (error) { /* Navigation also works when browser storage is unavailable. */ }
    });
</script>
