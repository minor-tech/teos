// resources/js/shared/toast.js
// Small message cards: top-right on desktops, top on phones. Success and info leave on their own
// after 4s (paused while the tab is hidden); warnings and errors stay until closed.
// Flash messages arrive already on the page (<x-toast>); saves made in the background call toast().

import { icon } from './icons';

const VISIBLE_MS = 4000;
const ICONS = { success: 'success', info: 'info', warning: 'warning', danger: 'alert' };

function dismiss(item) {
    if (item.classList.contains('is-leaving')) {
        return;
    }

    item.classList.add('is-leaving');
    item.addEventListener('transitionend', () => item.remove(), { once: true });
    setTimeout(() => item.remove(), 400);
}

function autoDismiss(item) {
    if (item.hasAttribute('data-teos-toast-sticky')) {
        return;
    }

    let remaining = VISIBLE_MS;
    let started = Date.now();
    let timer = null;

    const start = () => {
        started = Date.now();
        timer = setTimeout(() => {
            document.removeEventListener('visibilitychange', onVisibility);
            dismiss(item);
        }, remaining);
    };

    const onVisibility = () => {
        if (document.hidden) {
            clearTimeout(timer);
            remaining -= Date.now() - started;
        } else {
            start();
        }
    };

    document.addEventListener('visibilitychange', onVisibility);
    start();
}

export function toast(message, type = 'success') {
    const region = document.querySelector('[data-teos-toasts]');

    if (!region || !message) {
        return;
    }

    const item = document.createElement('div');
    item.className = 'teos-toast teos-toast-' + type;
    item.setAttribute('role', type === 'danger' || type === 'warning' ? 'alert' : 'status');
    item.setAttribute('data-teos-toast', '');

    if (type === 'danger' || type === 'warning') {
        item.setAttribute('data-teos-toast-sticky', '');
    }

    const text = document.createElement('span');
    text.className = 'teos-toast-text';
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'teos-toast-close';
    close.setAttribute('data-teos-toast-close', '');
    close.setAttribute('aria-label', region.dataset.closeLabel || 'Close');
    close.appendChild(icon('close', 16));

    item.append(icon(ICONS[type] || 'info', 20), text, close);
    region.appendChild(item);
    autoDismiss(item);
}

export function initToasts() {
    document.querySelectorAll('[data-teos-toast]').forEach(autoDismiss);

    document.addEventListener('click', (event) => {
        const close = event.target.closest('[data-teos-toast-close]');

        if (close) {
            dismiss(close.closest('[data-teos-toast]'));
        }
    });
}
