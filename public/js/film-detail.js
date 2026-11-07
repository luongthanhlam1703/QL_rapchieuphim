(() => {
    const days = [...document.querySelectorAll('[data-film-day]')];
    const links = [...document.querySelectorAll('[data-film-date]')];
    const initialDay = links.find(link => link.classList.contains('active'))?.dataset.filmDate;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    function showDay(day, updateUrl = false) {
        const selected = days.find(panel => panel.dataset.filmDay === day);
        if (!selected) return;
        days.forEach(panel => { panel.hidden = panel !== selected; });
        links.forEach(link => {
            const active = link.dataset.filmDate === day;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'date');
            else link.removeAttribute('aria-current');
        });
        const link = links.find(link => link.dataset.filmDate === day);
        if (updateUrl && link) history.pushState(history.state, '', link.href);
        const status = document.querySelector('[data-film-day-status]');
        if (status && link) status.textContent = `Lịch chiếu ${link.textContent.trim()}`;
    }
    links.forEach(link => link.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (!link.classList.contains('active')) showDay(link.dataset.filmDate, true);
    }));
    window.addEventListener('popstate', () => showDay(new URL(location.href).searchParams.get('ngay') || initialDay));
    document.querySelectorAll('[data-film-scroll]').forEach(link => link.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const target = document.getElementById('film-showtimes');
        if (!target) return;
        event.preventDefault();
        target.scrollIntoView({ behavior: reducedMotion.matches ? 'instant' : 'smooth', block: 'start' });
    }));
document.querySelectorAll('[data-star-rating-form]').forEach((form) => {
            const input = form.querySelector('[data-star-rating-input]');
            const buttons = Array.from(form.querySelectorAll('[data-star-value]'));
            const text = form.querySelector('[data-star-rating-text]');

            const paint = (value, isPreview = false) => {
                buttons.forEach((button) => {
                    const starValue = Number(button.dataset.starValue);

                    if (isPreview) {
                        button.classList.remove('active');
                        button.classList.toggle('preview', starValue <= value);
                    } else {
                        button.classList.remove('preview');
                        button.classList.toggle('active', starValue <= value);
                        button.setAttribute('aria-checked', starValue === value ? 'true' : 'false');
                        button.tabIndex = starValue === value ? 0 : -1;
                    }
                });

                if (text) {
                    text.textContent = `${value}/5 sao`;
                }
            };

            buttons.forEach((button) => {
                const value = Number(button.dataset.starValue);

                button.addEventListener('mouseenter', () => paint(value, true));
                button.addEventListener('focus', () => paint(value, true));
                button.addEventListener('click', () => {
                    input.value = value;
                    paint(value);
                });
            });

            form.querySelector('.star-rating')?.addEventListener('mouseleave', () => paint(Number(input.value)));
            form.querySelector('.star-rating')?.addEventListener('focusout', () => paint(Number(input.value)));
            form.querySelector('.star-rating')?.addEventListener('keydown', event => {
                const steps = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 };
                if (!(event.key in steps) && event.key !== 'Home' && event.key !== 'End') return;
                event.preventDefault();
                const value = event.key === 'Home' ? 1 : event.key === 'End' ? 5 : Math.max(1, Math.min(5, Number(input.value) + steps[event.key]));
                input.value = value;
                paint(value);
                buttons[value - 1]?.focus();
            });
            paint(Number(input.value));
        });

        document.querySelectorAll('[data-review-edit-button]').forEach((button) => {
            button.addEventListener('click', (event) => {
                const form = document.querySelector('[data-review-form-panel]');

                if (!form) {
                    return;
                }

                event.preventDefault();
                form.classList.remove('is-hidden');
                form.scrollIntoView({ behavior: reducedMotion.matches ? 'instant' : 'smooth', block: 'center' });
                form.querySelector('textarea[name="binh_luan"]')?.focus({ preventScroll: true });
            });
        });
})();
