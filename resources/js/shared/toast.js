// resources/js/shared/toast.js
// Short confirmations ("Saved.") at the bottom of the screen. They leave on their own after 3.5s,
// and wait while the tab is hidden so a teacher who switched apps still sees them.

import { icon } from './icons';

const VISIBLE_MS = 3500;

export function toast(message) {
    const region = document.querySelector('[data-teos-toasts]');

    if (!region || !message) {
        return;
    }

    const item = document.createElement('div');
    item.className = 'teos-toast';
    item.setAttribute('role', 'status');
    item.appendChild(icon('success', 20));
    item.appendChild(document.createTextNode(message));
    region.appendChild(item);

    let remaining = VISIBLE_MS;
    let started = Date.now();
    let timer = null;

    const onVisibility = () => {
        if (document.hidden) {
            clearTimeout(timer);
            remaining -= Date.now() - started;
        } else {
            start();
        }
    };

    const leave = () => {
        document.removeEventListener('visibilitychange', onVisibility);
        item.classList.add('is-leaving');
        item.addEventListener('transitionend', () => item.remove(), { once: true });
        setTimeout(() => item.remove(), 400);
    };

    const start = () => {
        started = Date.now();
        timer = setTimeout(leave, remaining);
    };

    document.addEventListener('visibilitychange', onVisibility);

    start();
}
