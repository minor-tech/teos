// resources/js/shared/icons.js
// Builds an icon from the TEOS sprite (public/icons.svg) for markup made in JS.
// The sprite URL comes from <meta name="teos-icons"> in the layout head.

export function icon(name, size = 20) {
    const meta = document.querySelector('meta[name="teos-icons"]');
    const sprite = meta ? meta.getAttribute('content') : '/icons.svg';
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');

    svg.setAttribute('class', 'teos-icon');
    svg.setAttribute('width', size);
    svg.setAttribute('height', size);
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    use.setAttribute('href', sprite + '#i-' + name);
    svg.appendChild(use);

    return svg;
}
