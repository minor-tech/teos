// resources/js/features/site/hero-scene.js
// The landing page's light 3D scene: a few paper sheets drifting behind the hero, turning slowly, in the
// brand blues (colours read from the theme tokens). three.js loads as its own file, only after the page
// is idle, and only on phones that can afford it: not with reduced motion, data saver, a slow
// connection, little memory, or when 3D touches are turned off in Settings. It pauses off screen.

function worthDrawing(host) {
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

const cssColour = (name) => getComputedStyle(document.documentElement).getPropertyValue('--teos-' + name).trim();

async function draw(host) {
    const THREE = await import('./three-parts');

    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    host.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
    camera.position.set(0, 0, 14);

    const white = new THREE.Color(cssColour('neutral-0'));
    scene.add(new THREE.AmbientLight(white, 1.6));
    const light = new THREE.DirectionalLight(white, 1.4);
    light.position.set(3, 5, 8);
    scene.add(light);

    // A sheet of paper: a thin box with a slight bevel look from the light.
    const colours = ['neutral-0', 'secondary-100', 'secondary-200', 'primary-100'].map((name) => new THREE.Color(cssColour(name)));
    const sheets = [];
    const layout = [
        // Kept to the edges and far back, so they never sit behind the headline
        [-9.5, 4.2, -6, 0.9], [-8.8, -4.6, -8, 0.8], [7.2, 4.6, -6, 0.8], [9.2, -3.6, -5, 1.1],
        [3.4, -5.4, -9, 0.7], [-3.2, 6.2, -10, 0.6], [12.5, 0.8, -9, 1.2],
    ];

    layout.forEach(([x, y, z, scale], index) => {
        const geometry = new THREE.BoxGeometry(2.1 * scale, 2.8 * scale, 0.04);
        const material = new THREE.MeshStandardMaterial({
            color: colours[index % colours.length],
            roughness: 0.55,
            metalness: 0.05,
            transparent: true,
            opacity: 0.55,
        });
        const sheet = new THREE.Mesh(geometry, material);
        sheet.position.set(x, y, z);
        sheet.rotation.set(0.3 * Math.sin(index), 0.5 * Math.cos(index), 0.2 * Math.sin(index * 2));
        sheet.userData = { baseY: y, speed: 0.15 + (index % 3) * 0.05, phase: index * 1.3 };
        scene.add(sheet);
        sheets.push(sheet);
    });

    const resize = () => {
        const { width, height } = host.getBoundingClientRect();
        renderer.setSize(width, height, false);
        camera.aspect = width / Math.max(height, 1);
        camera.updateProjectionMatrix();
    };

    resize();
    new ResizeObserver(resize).observe(host);

    let visible = true;
    let frame = null;
    const clock = new THREE.Clock();

    const tick = () => {
        const time = clock.getElapsedTime();

        sheets.forEach((sheet) => {
            const { baseY, speed, phase } = sheet.userData;
            sheet.position.y = baseY + Math.sin(time * speed + phase) * 0.35;
            sheet.rotation.y += 0.0016 + speed * 0.002;
            sheet.rotation.x = 0.25 * Math.sin(time * speed * 0.6 + phase);
        });

        renderer.render(scene, camera);
        frame = visible && !document.hidden ? requestAnimationFrame(tick) : null;
    };

    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;

        if (visible && frame === null) {
            tick();
        }
    }).observe(host);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && visible && frame === null) {
            tick();
        }
    });

    tick();
    host.classList.add('is-ready');
}

export function initHeroScene() {
    const host = document.querySelector('[data-teos-hero-scene]');

    if (!host || !worthDrawing(host)) {
        return;
    }

    const start = () => draw(host).catch(() => host.remove());

    // After the page has loaded and the browser is idle: the scene must never slow the first view.
    const whenIdle = () => {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(start, { timeout: 3000 });
        } else {
            setTimeout(start, 1500);
        }
    };

    if (document.readyState === 'complete') {
        whenIdle();
    } else {
        window.addEventListener('load', whenIdle, { once: true });
    }
}
