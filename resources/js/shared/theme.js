// resources/js/shared/theme.js
// Settings > Appearance: light (default) or dark, and the optional 3D touches.
// The choice is a cookie for this device (read by the server on the next page, so there's no flash);
// it's also applied straight away here.

const YEAR = 60 * 60 * 24 * 365;

function remember(name, value) {
    document.cookie = name + '=' + encodeURIComponent(value) + '; path=/; max-age=' + YEAR + '; SameSite=Lax';
}

function applyTheme(theme) {
    const root = document.documentElement;

    // Light is the default; dark only when chosen.
    if (theme === 'dark') {
        root.setAttribute('data-theme', 'dark');
    } else {
        root.removeAttribute('data-theme');
    }

    const scheme = document.querySelector('meta[name="color-scheme"]');

    if (scheme) {
        scheme.setAttribute('content', theme === 'dark' ? 'dark' : 'light');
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
