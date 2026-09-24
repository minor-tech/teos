// resources/js/shared/theme.js
// Follows the phone's light/dark setting. Colours already switch in CSS
// (theme.css); this also switches Bootstrap's own dark styles.

export function followSystemTheme() {
    const query = window.matchMedia('(prefers-color-scheme: dark)');

    const apply = () => {
        document.documentElement.setAttribute('data-bs-theme', query.matches ? 'dark' : 'light');
    };

    apply();
    query.addEventListener('change', apply);
}
