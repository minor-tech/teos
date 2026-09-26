// resources/js/features/today/week-scene.js
// Today's "This week so far" in light 3D: the same five day bars as blocks that rise into place and turn
// slightly. Loaded last (after the page is idle) and only where the 3D gate allows; the flat bars stay
// underneath and stay visible if anything fails. Draws once, then only re-renders on resize.
import { cssColour, whenIdle, worthDrawing } from '../../shared/three-gate';

async function draw(stage) {
    const shares = JSON.parse(stage.dataset.teosWeekScene || '[]');
    const THREE = await import('../../shared/three-parts');

    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    stage.appendChild(renderer.domElement);
    renderer.domElement.setAttribute('aria-hidden', 'true');

    const scene = new THREE.Scene();
    // Orthographic, so blocks stay upright and line up exactly with the day labels.
    const visibleHeight = 5;
    const camera = new THREE.OrthographicCamera(-1, 1, visibleHeight / 2, -visibleHeight / 2, 0.1, 100);
    camera.position.set(0, 0, 10);

    const white = new THREE.Color(cssColour('neutral-0'));
    scene.add(new THREE.AmbientLight(white, 2.1));
    const light = new THREE.DirectionalLight(white, 1.3);
    light.position.set(5, 6, 8);
    scene.add(light);

    const filled = new THREE.MeshStandardMaterial({ color: new THREE.Color(cssColour('primary')), roughness: 0.4, metalness: 0.05 });
    const empty = new THREE.MeshStandardMaterial({ color: new THREE.Color(cssColour('secondary-soft')), roughness: 0.7 });
    const blocks = shares.map((share) => {
        const block = new THREE.Mesh(new THREE.BoxGeometry(1, 1, 1), share ? filled : empty);
        block.userData = { share: share ?? 0 };
        block.rotation.set(0.3, -0.62, 0);
        scene.add(block);

        return block;
    });

    // Each block sits over its day column of the flat bars, so the day labels still line up.
    let progress = 0;
    const layout = () => {
        const { width, height } = renderer.domElement.getBoundingClientRect();
        const visibleWidth = visibleHeight * (width / Math.max(height, 1));
        const column = visibleWidth / blocks.length;
        const size = column * 0.34;
        const floor = -visibleHeight / 2 + size * 0.45;
        const tallest = visibleHeight - size * 1.1;

        blocks.forEach((block, index) => {
            const tall = Math.max(0.06, (block.userData.share / 100) * tallest * progress);
            block.scale.set(size, tall, size);
            block.position.set(-visibleWidth / 2 + column * (index + 0.5), floor + tall / 2, 0);
        });
        renderer.render(scene, camera);
    };

    const resize = () => {
        const { width, height } = renderer.domElement.getBoundingClientRect();
        renderer.setSize(width, height, false);
        const half = (visibleHeight * (width / Math.max(height, 1))) / 2;
        camera.left = -half;
        camera.right = half;
        camera.updateProjectionMatrix();
        layout();
    };

    resize();
    new ResizeObserver(resize).observe(stage);
    stage.classList.add('is-3d');

    // Rise into place once (about 450 ms, ease-out), then stay still: no endless motion on a work screen.
    const clock = new THREE.Clock();
    const rise = () => {
        const t = Math.min(1, clock.getElapsedTime() / 0.45);
        progress = 1 - Math.pow(1 - t, 3);
        layout();

        if (t < 1) {
            requestAnimationFrame(rise);
        }
    };

    rise();
}

export function initWeekScene() {
    const stage = document.querySelector('[data-teos-week-scene]');

    if (!stage || !worthDrawing(stage)) {
        return;
    }

    whenIdle(() => draw(stage).catch(() => stage.classList.remove('is-3d')));
}
