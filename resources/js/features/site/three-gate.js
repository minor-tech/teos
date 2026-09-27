// resources/js/features/site/three-gate.js
// Whether a light 3D touch is worth drawing on this device, and a helper to start it once the page is idle.
// Never with reduced motion, data saver, a slow connection, little memory, or with 3D touches off in Settings.

export function worthDrawing(host) {
    if (host.hasAttribute('data-off')) {
        return false;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return false;
    }

    const connection = navigator.connection;

    if (connection && (connection.saveData || /(^|-)2g|3g/.test(connection.effectiveType || ''))) {
        return false;
    }

    if ((navigator.deviceMemory && navigator.deviceMemory < 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4)) {
        return false;
    }

    const canvas = document.createElement('canvas');

    return Boolean(canvas.getContext('webgl2') || canvas.getContext('webgl'));
}

export function whenIdle(start) {
    const run = () => {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(start, { timeout: 3000 });
        } else {
            setTimeout(start, 1500);
        }
    };

    if (document.readyState === 'complete') {
        run();
    } else {
        window.addEventListener('load', run, { once: true });
    }
}

export const cssColour = (name) => getComputedStyle(document.documentElement).getPropertyValue('--teos-' + name).trim();
