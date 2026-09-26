// resources/js/shared/theme.js
// Settings > Appearance: light / dark / follow the phone, and the optional 3D touches.
// The choice is a cookie for this device (read by the server on the next page, so there's no flash);
// it's also applied straight away here.

const YEAR = 60 * 60 * 24 * 365;

function remember(name, value) {
    document.cookie = name + '=' + encodeURIComponent(value) + '; path=/; max-age=' + YEAR + '; SameSite=Lax';
}

function applyTheme(theme) {
    const root = document.documentElement;

    if (theme === 'light' || theme === 'dark') {
        root.setAttribute('data-theme', theme);
    } else {
        root.removeAttribute('data-theme');
    }

    const scheme = document.querySelector('meta[name="color-scheme"]');

    if (scheme) {
        scheme.setAttribute('content', theme === 'light' || theme === 'dark' ? theme : 'light dark');
    }
}

export function initAppearance() {
    document.addEventListener('change', (event) => {
        const target = event.target;

        if (target.matches('[data-teos-theme-choice]')) {
            remember('teos_theme', target.value);
            applyTheme(target.value);
            target.dispatchEvent(new CustomEvent('teos:theme', { bubbles: true, detail: target.value }));
        }

        if (target.matches('[data-teos-effects-choice]')) {
            remember('teos_3d', target.checked ? 'on' : 'off');
        }
    });
}
