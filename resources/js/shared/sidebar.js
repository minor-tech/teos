// resources/js/shared/sidebar.js
// The sidebar: School setup / Admin open and close; "Collapse" shrinks it to an icon rail; both are
// remembered for this user in the teos_nav cookie ("<user id>:<flags>", read by App\Support\NavState so the
// next page is drawn right away). A soft fade shows at the bottom when there's more menu below, and in the
// icon rail each link's label shows as a tooltip on hover or keyboard focus.

const COOKIE = 'teos_nav';
const YEAR = 60 * 60 * 24 * 365;

function readFlags(userId) {
    const match = document.cookie.match(/(?:^|;\s*)teos_nav=([^;]*)/);
    const [owner, flags = ''] = match ? decodeURIComponent(match[1]).split(':') : [];

    return new Set(owner === String(userId) ? flags.split(',').filter(Boolean) : []);
}

function writeFlags(userId, flags) {
    const value = userId + ':' + [...flags].join(',');
    document.cookie = COOKIE + '=' + encodeURIComponent(value) + '; path=/; max-age=' + YEAR + '; SameSite=Lax';
}

function setFlag(sidebar, flag, on) {
    const userId = sidebar.dataset.user;
    const flags = readFlags(userId);

    if (on) {
        flags.add(flag);
    } else {
        flags.delete(flag);
    }

    writeFlags(userId, flags);
}

function updateFade(body, scroll) {
    const more = scroll.scrollHeight - scroll.scrollTop - scroll.clientHeight > 4;
    body.classList.toggle('has-more', more);
}

function isRail(sidebar) {
    return sidebar.getBoundingClientRect().width < 120;
}

function initTooltips(sidebar) {
    let tip = null;

    const show = (link) => {
        if (!isRail(sidebar)) {
            return;
        }

        tip ??= Object.assign(document.createElement('div'), { className: 'teos-tip', role: 'presentation' });
        tip.textContent = link.dataset.teosTip;
        document.body.appendChild(tip);

        const rect = link.getBoundingClientRect();
        tip.style.left = rect.right + 8 + 'px';
        tip.style.top = rect.top + rect.height / 2 + 'px';
    };

    const hide = () => tip?.remove();

    sidebar.addEventListener('mouseover', (event) => {
        const link = event.target.closest('[data-teos-tip]');

        if (link) {
            show(link);
        }
    });
    sidebar.addEventListener('mouseout', (event) => {
        if (!event.relatedTarget || !event.relatedTarget.closest?.('[data-teos-tip]')) {
            hide();
        }
    });
    sidebar.addEventListener('focusin', (event) => {
        const link = event.target.closest('[data-teos-tip]');

        if (link && link.matches(':focus-visible')) {
            show(link);
        }
    });
    sidebar.addEventListener('focusout', hide);
    sidebar.addEventListener('scroll', hide, true);
}

export function initSidebar() {
    const sidebar = document.querySelector('[data-teos-sidebar]');

    if (!sidebar) {
        return;
    }

    const body = sidebar.querySelector('[data-teos-sidebar-body]');
    const scroll = sidebar.querySelector('[data-teos-sidebar-scroll]');

    sidebar.addEventListener('click', (event) => {
        const toggle = event.target.closest('.teos-menu-toggle');

        if (toggle) {
            const group = toggle.closest('[data-teos-nav-group]');
            const open = group.classList.contains('is-closed');

            group.classList.toggle('is-closed', !open);
            toggle.setAttribute('aria-expanded', String(open));
            setFlag(sidebar, group.dataset.teosNavGroup, open);

            // Measure again once the group has finished opening or closing.
            setTimeout(() => updateFade(body, scroll), 220);

            return;
        }

        const rail = event.target.closest('[data-teos-rail-toggle]');

        if (rail) {
            const on = !document.body.classList.contains('teos-rail');

            document.body.classList.toggle('teos-rail', on);
            rail.setAttribute('aria-pressed', String(on));
            setFlag(sidebar, 'rail', on);
            updateFade(body, scroll);
        }
    });

    scroll.addEventListener('scroll', () => updateFade(body, scroll), { passive: true });
    new ResizeObserver(() => updateFade(body, scroll)).observe(scroll);
    updateFade(body, scroll);

    // Keep the current page's link in view when the menu is taller than the screen.
    scroll.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });

    initTooltips(sidebar);
}
