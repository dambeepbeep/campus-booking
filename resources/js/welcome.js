import * as THREE from 'three';

const container = document.querySelector('[data-campus-scene]');

if (container) {
    try {
        const scene = new THREE.Scene();
        const camera = new THREE.OrthographicCamera(-7, 7, 7, -7, 0.1, 100);
        camera.position.set(10, 11, 13);
        camera.lookAt(0, 0, 0);
        const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        container.appendChild(renderer.domElement);
        container.classList.add('scene-ready');
        scene.add(new THREE.HemisphereLight(0xffffff, 0x799c91, 2.5));
        const sun = new THREE.DirectionalLight(0xffffff, 2.3);
        sun.position.set(5, 12, 8);
        scene.add(sun);
        const campus = new THREE.Group();
        scene.add(campus);
        const box = (w, h, d, color, x, y, z) => {
            const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), new THREE.MeshStandardMaterial({ color, roughness: 0.85 }));
            mesh.position.set(x, y, z);
            campus.add(mesh);
            return mesh;
        };
        box(10, 0.35, 8, 0xb8d5c8, 0, -0.2, 0);
        box(3.1, 3.6, 2.5, 0xf7f6ed, -2.6, 1.8, -1.3);
        box(3.3, 0.18, 2.7, 0x0f766e, -2.6, 3.7, -1.3);
        box(3.2, 2.4, 2.5, 0xe9eee3, 1.7, 1.2, -1.5);
        box(3.4, 0.2, 2.7, 0x315c52, 1.7, 2.5, -1.5);
        box(2.8, 1.9, 1.8, 0xf7f6ed, -0.3, 0.95, 2.2);
        box(3, 0.18, 2, 0x0f766e, -0.3, 1.98, 2.2);
        for (let x = -3.6; x <= -1.6; x += 1) for (let y = 1; y <= 3; y += 1) box(0.55, 0.55, 0.04, 0x75aaa2, x, y, 0);
        for (let x = 0.7; x <= 2.7; x += 1) for (let y = 0.8; y <= 1.8; y += 1) box(0.55, 0.5, 0.04, 0x75aaa2, x, y, -0.23);
        for (let x = -1.2; x <= 0.8; x += 1) box(0.55, 0.7, 0.04, 0x75aaa2, x, 1, 3.12);
        for (const [x, z] of [[-4, 2.6], [3.8, 2.8], [4, -3], [-4, -3]]) {
            box(0.18, 0.8, 0.18, 0x776b58, x, 0.4, z);
            const tree = new THREE.Mesh(new THREE.IcosahedronGeometry(0.7, 1), new THREE.MeshStandardMaterial({ color: 0x4b8872, roughness: 1 }));
            tree.position.set(x, 1.3, z); campus.add(tree);
        }
        let dragging = false, previousX = 0;
        container.addEventListener('pointerdown', event => { dragging = true; previousX = event.clientX; container.setPointerCapture(event.pointerId); });
        container.addEventListener('pointermove', event => { if (dragging) { campus.rotation.y += (event.clientX - previousX) * 0.01; previousX = event.clientX; } });
        container.addEventListener('pointerup', () => { dragging = false; });
        container.addEventListener('pointercancel', () => { dragging = false; });
        const resize = () => { const width = container.clientWidth, height = container.clientHeight; renderer.setSize(width, height); const aspect = width / height, extent = 6.5 / Math.min(aspect, 1); camera.left = -extent * aspect; camera.right = extent * aspect; camera.top = extent; camera.bottom = -extent; camera.updateProjectionMatrix(); };
        new ResizeObserver(resize).observe(container); resize();
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        renderer.setAnimationLoop(() => { if (!dragging && !reducedMotion.matches) campus.rotation.y += 0.002; renderer.render(scene, camera); });
    } catch (error) {
        console.warn('Campus illustration unavailable', error);
    }
}
