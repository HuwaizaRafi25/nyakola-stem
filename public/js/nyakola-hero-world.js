/*
 * Dunia NYAKOLA di beranda.
 * Lima cuplikan studio (Solar Cell, tuas, angkot dan motor, gerbang logika, dadu) bergantian di atas pulau awan megamendung.
 * Gayanya sama dengan ilustrasi NYAKOLA: warna rata bertingkat (cel shading) dan kontur hijau tua.
 * Kursor hanya memiringkan sudut pandang sedikit. Tidak ada seret, jadi gulir halaman dan klik tetap normal.
 *
 * Bingkai pertamanya juga menjadi pratinjau 2D di public/images/nyakola/hero. Bila adegan, cahaya, atau kamera berubah,
 * jalankan ulang tools/hero_poster.mjs supaya keduanya tetap sama.
 *
 * Pemakaian: NyakolaHeroWorld.mount(elemen, { scenes: ['surya', ...], onScene(i), onReadout(teks), onProgress(0..1) })
 * mengembalikan { ready, show(i), play(), pause(), isPlaying(), setActive(boolean) }; ready selesai setelah semua adegan siap digambar. Butuh THREE (r158) di window.
 */
(function () {
    'use strict';

    const C = {
        forest: 0x123f30, fresh: 0x398b60, leaf: 0x68ac7b, yellow: 0xfed13a, cream: 0xfdf4e3,
        paper: 0xfffdf8, mint: 0xe9f2df, coral: 0xe66858, sky: 0x3b8ec9, sand: 0xf1e3c2, glass: 0x48584f,
    };
    const SCENE_MS = 8000;   // satu adegan, termasuk peralihannya
    const FADE_MS = 1000;    // lama peralihan memudar
    // Detik ke berapa tiap adegan paling mudah dibaca bila gambarnya diam.
    const POSE = { surya: 4, tuas: 4, gerak: 4, logika: 7, dadu: 3 };

    const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
    const easeOutBack = (t) => { const c = 1.6; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };
    const easeInOut = (t) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);
    const lerp = (a, b, t) => a + (b - a) * t;

    function mount(container, options) {
        const THREE = window.THREE;
        const opts = Object.assign({ scenes: ['surya', 'tuas', 'gerak', 'logika', 'dadu'], onScene() {}, onReadout() {}, onProgress() {} }, options || {});
        const lowPower = (navigator.hardwareConcurrency || 4) <= 2 || (navigator.deviceMemory || 4) <= 2;

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lowPower ? 1 : 1.75));
        renderer.setClearColor(0x000000, 0);
        renderer.shadowMap.enabled = !lowPower;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.domElement.setAttribute('aria-hidden', 'true');
        renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:pan-y;user-select:none;-webkit-user-drag:none;';
        renderer.domElement.draggable = false;
        container.appendChild(renderer.domElement);
        // Salinan gambar adegan lama. Ia memudar keluar selagi adegan baru memudar masuk.
        const ghost = document.createElement('canvas');
        ghost.setAttribute('aria-hidden', 'true');
        ghost.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;opacity:0;mix-blend-mode:plus-lighter;';
        container.style.isolation = 'isolate';
        container.appendChild(ghost);

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
        const target = new THREE.Vector3(0, 0.95, 0);

        scene.add(new THREE.HemisphereLight(0xfffbef, 0x9cc79a, 1.55));
        const sunLight = new THREE.DirectionalLight(0xfff4dc, 2.1);
        sunLight.position.set(-4, 9, 6);
        sunLight.castShadow = !lowPower;
        sunLight.shadow.mapSize.set(1024, 1024);
        Object.assign(sunLight.shadow.camera, { left: -4.5, right: 4.5, top: 4.5, bottom: -4.5, near: 1, far: 25 });
        sunLight.shadow.bias = -0.0008;
        sunLight.shadow.radius = 3;
        scene.add(sunLight);

        // ---------- Bahan: tiga tingkat warna dan kontur ----------
        const ramp = new THREE.DataTexture(new Uint8Array([120, 120, 120, 255, 196, 196, 196, 255, 255, 255, 255, 255]), 3, 1, THREE.RGBAFormat);
        ramp.minFilter = ramp.magFilter = THREE.NearestFilter;
        ramp.needsUpdate = true;

        const toon = (color, extra) => new THREE.MeshToonMaterial(Object.assign({ color, gradientMap: ramp }, extra || {}));
        const outlineMaterial = (width) => new THREE.ShaderMaterial({
            uniforms: { color: { value: new THREE.Color(C.forest) }, width: { value: width } },
            vertexShader: 'attribute vec3 outlineNormal; uniform float width;'
                + 'void main(){ vec3 p = position + normalize(outlineNormal) * width; gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0); }',
            fragmentShader: 'uniform vec3 color; void main(){ gl_FragColor = vec4(color, 1.0);\n#include <colorspace_fragment>\n}',
            side: THREE.BackSide,
        });
        const outlines = { thin: outlineMaterial(0.022), base: outlineMaterial(0.032), thick: outlineMaterial(0.045) };

        // Normal rata-rata per titik supaya kontur tidak terbelah di sudut kotak.
        function prepareOutline(geometry) {
            if (geometry.getAttribute('outlineNormal')) return geometry;
            const pos = geometry.getAttribute('position');
            const nor = geometry.getAttribute('normal');
            const sums = new Map();
            const key = (i) => `${pos.getX(i).toFixed(3)}|${pos.getY(i).toFixed(3)}|${pos.getZ(i).toFixed(3)}`;
            for (let i = 0; i < pos.count; i++) {
                const k = key(i);
                const s = sums.get(k) || [0, 0, 0];
                s[0] += nor.getX(i); s[1] += nor.getY(i); s[2] += nor.getZ(i);
                sums.set(k, s);
            }
            const data = new Float32Array(pos.count * 3);
            for (let i = 0; i < pos.count; i++) {
                const s = sums.get(key(i));
                const len = Math.hypot(s[0], s[1], s[2]) || 1;
                data[i * 3] = s[0] / len; data[i * 3 + 1] = s[1] / len; data[i * 3 + 2] = s[2] / len;
            }
            geometry.setAttribute('outlineNormal', new THREE.BufferAttribute(data, 3));
            return geometry;
        }

        function part(geometry, color, o) {
            o = o || {};
            const material = o.material || toon(color, o.emissive !== undefined ? { emissive: o.emissive, emissiveIntensity: o.emissiveIntensity || 0 } : undefined);
            const mesh = new THREE.Mesh(geometry, material);
            mesh.castShadow = o.shadow !== false;
            mesh.receiveShadow = true;
            if (o.outline !== false) {
                const line = new THREE.Mesh(prepareOutline(geometry), outlines[o.outline || 'base']);
                line.raycast = () => {};
                mesh.add(line);
            }
            if (o.at) mesh.position.set(o.at[0], o.at[1], o.at[2]);
            if (o.rot) mesh.rotation.set(o.rot[0], o.rot[1], o.rot[2]);
            return mesh;
        }

        const box = (w, h, d) => new THREE.BoxGeometry(w, h, d);
        const sphere = (r, s) => new THREE.SphereGeometry(r, s || 20, Math.max(10, Math.round((s || 20) * 0.7)));
        const cyl = (rt, rb, h, s) => new THREE.CylinderGeometry(rt, rb, h, s || 20);

        // ---------- Pulau awan megamendung ----------
        function scallopShape(radius, bumps, depth) {
            const shape = new THREE.Shape();
            const steps = 160;
            for (let i = 0; i <= steps; i++) {
                const a = (i / steps) * Math.PI * 2;
                const r = radius * (1 - depth + depth * Math.abs(Math.cos((a * bumps) / 2)));
                const x = Math.cos(a) * r;
                const y = Math.sin(a) * r * 0.82;
                if (i === 0) shape.moveTo(x, y); else shape.lineTo(x, y);
            }
            return shape;
        }
        function slab(shape, thickness, bevel) {
            const g = new THREE.ExtrudeGeometry(shape, { depth: thickness, bevelEnabled: true, bevelThickness: bevel, bevelSize: bevel, bevelSegments: 3, curveSegments: 12 });
            g.rotateX(-Math.PI / 2);
            return g;
        }
        // Awan tegak: puncaknya gabungan lingkaran, dasarnya rata.
        function cloudProfile(bumps) {
            const shape = new THREE.Shape();
            const left = Math.min(...bumps.map((b) => b[0] - b[2]));
            const right = Math.max(...bumps.map((b) => b[0] + b[2]));
            const steps = 90;
            shape.moveTo(left, 0);
            for (let i = 0; i <= steps; i++) {
                const x = lerp(left, right, i / steps);
                let y = 0;
                bumps.forEach(([cx, cy, r]) => { const d = r * r - (x - cx) * (x - cx); if (d > 0) y = Math.max(y, cy + Math.sqrt(d)); });
                shape.lineTo(x, y);
            }
            shape.lineTo(right, 0);
            return shape;
        }
        function spiral(radius, turns, color, thickness) {
            const points = [];
            for (let i = 0; i <= 64; i++) {
                const t = i / 64;
                const a = t * turns * Math.PI * 2;
                const r = radius * (0.18 + 0.82 * t);
                points.push(new THREE.Vector3(Math.cos(a) * r, Math.sin(a) * r, 0));
            }
            return part(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(points), 64, thickness || 0.035, 6, false), color, { outline: false, shadow: false });
        }

        const world = new THREE.Group();
        scene.add(world);

        const island = new THREE.Group();
        island.add(part(slab(scallopShape(3.05, 9, 0.1), 0.14, 0.07), C.forest, { at: [0, -0.62, 0], outline: 'thick' }));
        island.add(part(slab(scallopShape(2.98, 9, 0.09), 0.08, 0.05), C.yellow, { at: [0, -0.42, 0], outline: 'thin' }));
        const top = part(slab(scallopShape(2.86, 9, 0.08), 0.24, 0.08), C.cream, { at: [0, -0.32, 0], outline: 'base' });
        island.add(top);
        [-0.55, 0, 0.55].forEach((a, i) => {
            const s = spiral(i === 1 ? 0.22 : 0.17, 1.6, C.yellow, 0.03);
            s.position.set(Math.sin(a) * 2.62, -0.6, Math.cos(a) * 2.62 * 0.82 + 0.14);
            s.rotation.y = a;
            island.add(s);
        });
        // Pohon kecil di tepi belakang, tetap ada di semua adegan.
        [[-2.25, -0.75, 0.9], [-1.75, -1.25, 0.7], [2.15, -0.95, 0.85], [1.55, -1.45, 0.65]].forEach(([x, z, s]) => {
            const tree = new THREE.Group();
            tree.add(part(cyl(0.05, 0.07, 0.3, 8), 0x6b4f35, { at: [0, 0.15, 0], outline: 'thin' }));
            tree.add(part(new THREE.ConeGeometry(0.32, 0.7, 7), C.fresh, { at: [0, 0.6, 0], outline: 'thin' }));
            tree.add(part(new THREE.ConeGeometry(0.24, 0.5, 7), C.leaf, { at: [0, 0.9, 0], outline: 'thin' }));
            tree.position.set(x, 0, z);
            tree.scale.setScalar(s);
            island.add(tree);
        });
        world.add(island);

        // Awan kecil yang melayang, dengan pilin kuning seperti megamendung.
        const drifters = [[-2.85, 2.75, -1.4, 0.58, 0], [2.75, 2.35, -1.1, 0.48, 2.1], [-3.0, 0.55, 0.9, 0.36, 4.2]].map(([x, y, z, s, phase]) => {
            const g = new THREE.Group();
            g.add(part(slab(cloudProfile([[-0.7, 0.05, 0.42], [0, 0.18, 0.62], [0.72, 0.02, 0.4]]), 0.16, 0.06).rotateX(Math.PI / 2), C.paper, { outline: 'base', shadow: false }));
            const swirl = spiral(0.24, 1.7, C.yellow, 0.032);
            swirl.position.set(0, 0.36, 0.25);
            g.add(swirl);
            g.position.set(x, y, z);
            g.scale.setScalar(s);
            g.userData = { y, phase };
            world.add(g);
            return g;
        });

        // ---------- Adegan ----------
        function makeScene(key) {
            const group = new THREE.Group();
            const add = (mesh) => { group.add(mesh); return mesh; };
            let update = () => {};
            let readout = () => '';

            if (key === 'surya') {
                const sun = new THREE.Group();
                sun.add(part(sphere(0.42, 24), C.yellow, { emissive: C.yellow, emissiveIntensity: 0.55, outline: 'base', shadow: false }));
                const rays = new THREE.Group();
                for (let i = 0; i < 8; i++) {
                    const a = (i / 8) * Math.PI * 2;
                    rays.add(part(box(0.08, 0.22, 0.08), C.yellow, { at: [Math.cos(a) * 0.66, Math.sin(a) * 0.66, 0], rot: [0, 0, a - Math.PI / 2], outline: 'thin', shadow: false }));
                }
                sun.add(rays);
                add(sun);

                const panel = new THREE.Group();
                panel.add(part(cyl(0.07, 0.09, 1.0, 10), C.forest, { at: [0, 0.5, 0] }));
                panel.add(part(box(0.5, 0.08, 0.36), C.forest, { at: [0, 0.04, 0] }));
                const tilt = new THREE.Group();
                tilt.position.y = 1.02;
                tilt.rotation.x = 0.55;
                tilt.add(part(box(1.7, 0.08, 1.12), C.forest));
                for (let r = 0; r < 2; r++) for (let c = 0; c < 3; c++) {
                    tilt.add(part(box(0.5, 0.05, 0.47), C.sky, { at: [-0.55 + c * 0.55, 0.05, -0.26 + r * 0.52], outline: false }));
                }
                panel.add(tilt);
                panel.position.set(-1.25, 0, 0.15);
                add(panel);

                const control = new THREE.Group();
                control.add(part(box(0.5, 0.62, 0.36), C.forest, { at: [0, 0.31, 0] }));
                const led = part(sphere(0.06, 10), C.yellow, { emissive: C.yellow, emissiveIntensity: 0.8, at: [0.12, 0.48, 0.19], outline: false });
                control.add(led);
                control.add(part(box(0.26, 0.14, 0.02), C.mint, { at: [-0.06, 0.45, 0.185], outline: false }));
                control.position.set(0.25, 0, 0.75);
                add(control);

                const house = new THREE.Group();
                house.add(part(box(1.15, 0.85, 0.95), C.cream, { at: [0, 0.43, 0] }));
                const roof = part(new THREE.ConeGeometry(0.98, 0.6, 4), C.coral, { at: [0, 1.15, 0], rot: [0, Math.PI / 4, 0] });
                house.add(roof);
                const windowMat = toon(C.glass, { emissive: C.yellow, emissiveIntensity: 0 });
                house.add(part(box(0.46, 0.3, 0.02), C.glass, { material: windowMat, at: [-0.2, 0.5, 0.48], outline: 'thin' }));
                house.add(part(box(0.22, 0.42, 0.02), 0x8a5a3c, { at: [0.3, 0.21, 0.48], outline: 'thin' }));
                const glow = new THREE.PointLight(0xffc44d, 0, 3, 1.6);
                glow.position.set(-0.2, 0.55, 1.0);
                house.add(glow);
                house.position.set(1.65, 0, -0.1);
                add(house);

                const curve = new THREE.CatmullRomCurve3([[-1.2, 0.1, 0.35], [-0.8, 0.05, 0.9], [0.0, 0.05, 1.05], [0.25, 0.2, 0.95], [0.6, 0.05, 1.0], [1.1, 0.05, 0.7], [1.35, 0.25, 0.4]].map((p) => new THREE.Vector3(...p)));
                add(part(new THREE.TubeGeometry(curve, 60, 0.045, 8, false), C.coral, { outline: 'thin', shadow: false }));
                const beads = [];
                for (let i = 0; i < 7; i++) beads.push(add(part(sphere(0.065, 10), C.yellow, { emissive: C.yellow, emissiveIntensity: 0.7, outline: false, shadow: false })));

                let flow = 0;
                let power = 9;
                let angle = 0;
                update = (t, dt) => {
                    // Sekali lintas dari pagi ke sore selama adegan tampil.
                    const day = (Math.sin((t / 16) * Math.PI * 2 - Math.PI / 2) + 1) / 2;
                    // Model yang sama dengan Topik I modul Solar Cell: arus = 9 A × cos(sudut datang).
                    const a = Math.PI * (0.1 + 0.8 * day);
                    sun.position.set(-Math.cos(a) * 2.4, 1.75 + Math.sin(a) * 1.25, -1.4);
                    rays.rotation.z = t * 0.3;
                    angle = Math.round(Math.abs(a - Math.PI / 2) * 180 / Math.PI / 5) * 5;
                    power = 9 * Math.cos(angle * Math.PI / 180);
                    const share = power / 9;
                    windowMat.color.setHex(C.glass).lerp(new THREE.Color(C.yellow), share);
                    windowMat.emissiveIntensity = share * 0.55;
                    glow.intensity = share * share * 2.2;
                    led.material.emissiveIntensity = 0.3 + share * 0.7;
                    sunLight.intensity = 1.6 + share * 0.7;
                    flow = (flow + dt * (0.08 + share * 0.32)) % 1;
                    beads.forEach((b, i) => { b.position.copy(curve.getPointAt((flow + i / beads.length) % 1)); b.position.y += 0.02; b.scale.setScalar(0.6 + share * 0.5); });
                };
                readout = () => `Sudut datang ${angle}° · arus ${power.toFixed(1).replace('.', ',')} A`;
            }

            if (key === 'tuas') {
                // Lengan kuasa 2 m, lengan beban 1 m: gaya yang dibutuhkan separuh berat beban.
                add(part(cyl(0.0, 0.42, 0.62, 3), C.coral, { at: [-0.5, 0.31, 0] }));
                const pivot = new THREE.Group();
                pivot.position.set(-0.5, 0.66, 0);
                pivot.add(part(box(4.0, 0.12, 0.62), C.leaf, { at: [0.6, 0, 0] }));
                const crate = new THREE.Group();
                crate.add(part(box(0.72, 0.72, 0.62), C.sand, { at: [0, 0.42, 0] }));
                crate.add(part(box(0.74, 0.1, 0.64), 0xc49a5b, { at: [0, 0.42, 0], outline: false }));
                crate.position.set(-1.0, 0, 0);
                pivot.add(crate);
                pivot.add(part(sphere(0.26, 20), C.yellow, { at: [2.0, 0.32, 0] }));
                add(pivot);
                const arrow = new THREE.Group();
                arrow.add(part(box(0.1, 0.5, 0.1), C.yellow, { at: [0, 0.35, 0], outline: 'thin' }));
                arrow.add(part(new THREE.ConeGeometry(0.2, 0.3, 12), C.yellow, { at: [0, 0, 0], rot: [Math.PI, 0, 0], outline: 'thin' }));
                add(arrow);
                add(part(box(1.0, 0.03, 0.04), C.forest, { at: [-1.0, 0.04, 0.55], outline: false }));
                add(part(box(2.0, 0.03, 0.04), C.fresh, { at: [0.5, 0.04, 0.55], outline: false }));
                let ratio = 0;
                update = (t) => {
                    const cycle = (t % 8) / 8;
                    const push = cycle < 0.45 ? easeInOut(cycle / 0.45) : cycle < 0.7 ? 1 : 1 - easeInOut((cycle - 0.7) / 0.3);
                    pivot.rotation.z = lerp(0.2, -0.2, push);
                    ratio = push;
                    const tip = new THREE.Vector3(2.0, 0.32, 0).applyEuler(pivot.rotation).add(pivot.position);
                    arrow.position.set(tip.x, tip.y + 0.45 + (1 - push) * 0.15, 0);
                    arrow.scale.setScalar(0.75 + 0.25 * Math.sin(t * 3) * (push > 0.05 && push < 0.95 ? 1 : 0));
                };
                readout = () => (ratio > 0.5 ? 'Beban 300 N terangkat dengan gaya 150 N' : 'Lengan kuasa 2× lebih panjang dari lengan beban');
            }

            if (key === 'gerak') {
                // Angkot bergerak tetap (GLB), motor mulai dari diam dan terus dipercepat (GLBB). Keduanya tiba bersamaan.
                add(part(box(4.7, 0.06, 1.9), 0x5b6b62, { at: [0, 0.03, 0], outline: 'thin' }));
                for (let i = 0; i < 6; i++) add(part(box(0.38, 0.02, 0.07), C.cream, { at: [-1.9 + i * 0.75, 0.07, 0], outline: false, shadow: false }));
                const finish = new THREE.Group();
                finish.add(part(cyl(0.03, 0.03, 1.1, 6), C.forest, { at: [0, 0.55, -1.05] }));
                finish.add(part(cyl(0.03, 0.03, 1.1, 6), C.forest, { at: [0, 0.55, 1.05] }));
                finish.add(part(box(0.08, 0.2, 2.1), C.yellow, { at: [0, 1.08, 0], outline: 'thin' }));
                finish.position.x = 2.05;
                add(finish);

                const angkot = new THREE.Group();
                angkot.add(part(box(0.9, 0.42, 0.5), C.sky, { at: [0, 0.34, 0] }));
                angkot.add(part(box(0.55, 0.2, 0.46), C.cream, { at: [-0.08, 0.64, 0], outline: 'thin' }));
                angkot.add(part(box(0.5, 0.12, 0.02), C.glass, { at: [-0.05, 0.4, 0.26], outline: false }));
                [[-0.28, 0.25], [0.28, 0.25], [-0.28, -0.25], [0.28, -0.25]].forEach(([x, z]) => angkot.add(part(cyl(0.11, 0.11, 0.08, 14), C.forest, { at: [x, 0.12, z], rot: [Math.PI / 2, 0, 0], outline: false })));
                angkot.position.z = 0.5;
                add(angkot);

                const motor = new THREE.Group();
                motor.add(part(box(0.62, 0.16, 0.14), C.coral, { at: [0, 0.3, 0] }));
                motor.add(part(cyl(0.12, 0.12, 0.06, 14), C.forest, { at: [-0.26, 0.13, 0], rot: [Math.PI / 2, 0, 0], outline: false }));
                motor.add(part(cyl(0.12, 0.12, 0.06, 14), C.forest, { at: [0.26, 0.13, 0], rot: [Math.PI / 2, 0, 0], outline: false }));
                motor.add(part(box(0.16, 0.34, 0.18), C.leaf, { at: [-0.06, 0.55, 0], outline: 'thin' }));
                motor.add(part(sphere(0.12, 14), C.yellow, { at: [-0.02, 0.8, 0], outline: 'thin' }));
                motor.position.z = -0.5;
                add(motor);

                // Jejak setiap selang waktu yang sama: jaraknya sama untuk angkot, makin renggang untuk motor.
                const marks = [0.5, -0.5].map((z, lane) => Array.from({ length: 9 }, () => {
                    const m = add(part(cyl(0.07, 0.07, 0.03, 12), lane ? C.coral : C.sky, { outline: 'thin', shadow: false }));
                    m.position.set(0, 0.08, z + (lane ? -0.32 : 0.36));
                    m.visible = false;
                    return m;
                }));
                const startX = -2.0;
                const length = 4.0;
                const travel = 5.2;
                let speeds = [10, 0];
                update = (t) => {
                    const cycle = t % 8;
                    const u = clamp(cycle / travel, 0, 1);
                    angkot.position.x = startX + length * u;
                    motor.position.x = startX + length * u * u;
                    motor.rotation.z = u < 1 && u > 0 ? 0.06 : 0;
                    speeds = [10, Math.round(20 * u)];
                    marks.forEach((lane, li) => lane.forEach((m, i) => {
                        const k = (i + 1) / 9;
                        m.visible = u >= k - 0.0001 && cycle < 7.9;
                        m.position.x = startX + length * (li ? k * k : k);
                    }));
                };
                readout = () => `Angkot tetap ${speeds[0]} m/s · motor ${speeds[1]} m/s`;
            }

            if (key === 'logika') {
                const switches = [0.62, -0.62].map((z) => {
                    const g = new THREE.Group();
                    g.add(part(box(0.62, 0.22, 0.46), C.forest, { at: [0, 0.11, 0] }));
                    const lever = new THREE.Group();
                    lever.position.set(0, 0.22, 0);
                    lever.add(part(box(0.09, 0.42, 0.09), C.yellow, { at: [0, 0.2, 0], outline: 'thin' }));
                    g.add(lever);
                    const led = part(sphere(0.07, 12), C.glass, { material: toon(C.glass, { emissive: C.yellow, emissiveIntensity: 0 }), at: [0.22, 0.25, 0.16], outline: 'thin' });
                    g.add(led);
                    g.position.set(-2.0, 0, z);
                    add(g);
                    return { lever, led };
                });
                const wireMats = [];
                const wire = (points) => {
                    const m = toon(C.forest, { emissive: C.yellow, emissiveIntensity: 0 });
                    wireMats.push(m);
                    add(part(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(points.map((p) => new THREE.Vector3(...p))), 40, 0.04, 8, false), C.forest, { material: m, outline: false, shadow: false }));
                    return m;
                };
                const wireA = wire([[-1.68, 0.12, 0.62], [-1.0, 0.08, 0.62], [-0.65, 0.3, 0.2]]);
                const wireB = wire([[-1.68, 0.12, -0.62], [-1.0, 0.08, -0.62], [-0.65, 0.3, -0.2]]);
                const gate = new THREE.Group();
                gate.add(part(box(0.62, 0.6, 0.9), C.cream, { at: [-0.31, 0.3, 0] }));
                gate.add(part(new THREE.CylinderGeometry(0.45, 0.45, 0.6, 24, 1, false, 0, Math.PI), C.cream, { at: [0, 0.3, 0] }));
                const label = document.createElement('canvas');
                label.width = 256; label.height = 128;
                const ctx = label.getContext('2d');
                ctx.fillStyle = '#123F30';
                ctx.font = '800 92px "Bricolage Grotesque", "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText('AND', 128, 70);
                const tex = new THREE.CanvasTexture(label);
                tex.colorSpace = THREE.SRGBColorSpace;
                const plate = new THREE.Mesh(new THREE.PlaneGeometry(0.62, 0.31), new THREE.MeshBasicMaterial({ map: tex, transparent: true }));
                plate.rotation.x = -Math.PI / 2;
                plate.position.set(-0.15, 0.605, 0);
                gate.add(plate);
                gate.position.set(-0.2, 0, 0);
                add(gate);
                const wireOut = wire([[0.3, 0.3, 0], [0.9, 0.1, 0], [1.55, 0.15, 0]]);
                const lamp = new THREE.Group();
                lamp.add(part(cyl(0.22, 0.28, 0.3, 16), C.forest, { at: [0, 0.15, 0] }));
                const bulbMat = toon(C.paper, { emissive: C.yellow, emissiveIntensity: 0 });
                lamp.add(part(sphere(0.34, 24), C.paper, { material: bulbMat, at: [0, 0.6, 0] }));
                const lampLight = new THREE.PointLight(0xffd166, 0, 3.5, 1.5);
                lampLight.position.set(0, 0.7, 0.4);
                lamp.add(lampLight);
                lamp.position.set(1.8, 0, 0);
                add(lamp);

                const bits = [0, 0];
                update = (t) => {
                    const step = Math.floor(t / 2) % 4;
                    const next = [[0, 0], [1, 0], [0, 1], [1, 1]][step];
                    switches.forEach((s, i) => {
                        const want = next[i] ? -0.45 : 0.45;
                        s.lever.rotation.z += (want - s.lever.rotation.z) * 0.12;
                        s.led.material.emissiveIntensity = next[i] ? 0.9 : 0;
                        bits[i] = next[i];
                    });
                    const on = bits[0] && bits[1] ? 1 : 0;
                    wireA.emissiveIntensity = bits[0] ? 0.5 : 0;
                    wireB.emissiveIntensity = bits[1] ? 0.5 : 0;
                    wireOut.emissiveIntensity = on ? 0.5 : 0;
                    bulbMat.emissiveIntensity += ((on ? 0.85 : 0) - bulbMat.emissiveIntensity) * 0.12;
                    bulbMat.color.setHex(on ? C.yellow : C.paper);
                    lampLight.intensity = bulbMat.emissiveIntensity * 2.4;
                };
                readout = () => `A = ${bits[0]}, B = ${bits[1]} → lampu ${bits[0] && bits[1] ? 'menyala' : 'padam'}`;
            }

            if (key === 'dadu') {
                // Mata dadu: sisi yang berhadapan berjumlah 7.
                const pipLayout = { 1: [[0, 0]], 2: [[-1, -1], [1, 1]], 3: [[-1, -1], [0, 0], [1, 1]], 4: [[-1, -1], [1, -1], [-1, 1], [1, 1]], 5: [[-1, -1], [1, -1], [0, 0], [-1, 1], [1, 1]], 6: [[-1, -1], [1, -1], [-1, 0], [1, 0], [-1, 1], [1, 1]] };
                const faces = [[1, [0, 1, 0]], [6, [0, -1, 0]], [2, [0, 0, 1]], [5, [0, 0, -1]], [3, [1, 0, 0]], [4, [-1, 0, 0]]];
                const toTop = { 1: [0, 0, 0], 6: [Math.PI, 0, 0], 2: [-Math.PI / 2, 0, 0], 5: [Math.PI / 2, 0, 0], 3: [0, 0, Math.PI / 2], 4: [0, 0, -Math.PI / 2] };
                const pipGeo = new THREE.SphereGeometry(0.055, 10, 8);
                const pipMat = toon(C.forest);
                const makeDie = () => {
                    const g = new THREE.Group();
                    g.add(part(box(0.56, 0.56, 0.56), C.paper, { outline: 'base' }));
                    faces.forEach(([value, n]) => {
                        pipLayout[value].forEach(([u, v]) => {
                            const pip = new THREE.Mesh(pipGeo, pipMat);
                            const p = new THREE.Vector3(...n).multiplyScalar(0.28);
                            if (n[0]) p.add(new THREE.Vector3(0, v * 0.15, u * 0.15));
                            if (n[1]) p.add(new THREE.Vector3(u * 0.15, 0, v * 0.15));
                            if (n[2]) p.add(new THREE.Vector3(u * 0.15, v * 0.15, 0));
                            pip.position.copy(p);
                            pip.scale.set(n[0] ? 0.35 : 1, n[1] ? 0.35 : 1, n[2] ? 0.35 : 1);
                            g.add(pip);
                        });
                    });
                    return g;
                };
                const dice = [makeDie(), makeDie()];
                dice[0].position.set(-1.85, 0.28, 0.55);
                dice[1].position.set(-0.95, 0.28, 0.75);
                dice.forEach((d) => add(d));

                const counts = new Array(13).fill(0);
                const roll = () => 1 + Math.floor(Math.random() * 6);
                // Bentuk histogram berasal dari lemparan acak sungguhan yang dihitung saat halaman dibuka.
                for (let i = 0; i < 300; i++) counts[roll() + roll()]++;
                const bars = [];
                for (let s = 2; s <= 12; s++) {
                    const mat = toon(C.fresh);
                    const bar = part(box(0.2, 1, 0.3), C.fresh, { material: mat, outline: 'thin' });
                    bar.position.set(-0.05 + (s - 2) * 0.25, 0, -0.55);
                    bars[s] = bar;
                    add(bar);
                }
                add(part(box(2.85, 0.05, 0.42), C.forest, { at: [1.2, 0.025, -0.55], outline: false }));

                let last = -1;
                let settled = false;
                let values = [3, 4];
                const spins = dice.map(() => new THREE.Vector3());
                update = (t) => {
                    const n = Math.floor(t / 4);
                    const u = (t % 4) / 4;
                    if (n !== last) {
                        last = n;
                        values = [roll(), roll()];
                        counts[values[0] + values[1]]++;
                        spins.forEach((s) => s.set(Math.random() * 9 + 5, Math.random() * 6, Math.random() * 9 + 5));
                    }
                    const land = easeOutBack(clamp(u / 0.35, 0, 1));
                    dice.forEach((d, i) => {
                        const goal = toTop[values[i]];
                        const left = 1 - clamp(u / 0.35, 0, 1);
                        d.rotation.set(goal[0] + spins[i].x * left, (i ? 0.5 : -0.3) + spins[i].y * left, goal[2] + spins[i].z * left);
                        d.position.y = 0.28 + Math.sin(clamp(u / 0.35, 0, 1) * Math.PI) * 0.7 * (1 - land * 0.2);
                    });
                    const max = Math.max(...counts);
                    const hit = values[0] + values[1];
                    for (let s = 2; s <= 12; s++) {
                        const h = 0.08 + (counts[s] / max) * 1.7;
                        const bar = bars[s];
                        bar.scale.y = settled ? bar.scale.y + (h - bar.scale.y) * 0.15 : h;
                        bar.position.y = bar.scale.y / 2 + 0.05;
                        bar.material.color.setHex(s === hit && u > 0.35 ? C.yellow : C.fresh);
                    }
                    settled = true;
                };
                readout = () => {
                    const s = values[0] + values[1];
                    const total = counts.reduce((a, b) => a + b, 0);
                    return `${values[0]} + ${values[1]} = ${s} · jumlah ${s} sudah muncul ${counts[s]}× dari ${total} lemparan`;
                };
            }

            group.visible = false;
            world.add(group);
            return { group, update, readout, pose: POSE[key] || 4 };
        }

        const scenes = opts.scenes.map(makeScene);

        // ---------- Kamera dan kemiringan ----------
        const tilt = { x: 0, y: 0, tx: 0, ty: 0 };
        // Setengah bidang pandang yang selalu terlihat, dalam satuan adegan. Jarak kamera tetap dan hanya sudut bukaannya
        // yang menyesuaikan layar, jadi gambar di semua ukuran panggung hanya berbeda skala, persis seperti pratinjau 2D.
        const VIEW = { w: 3.75, h: 3.3 };
        const distance = VIEW.h / Math.tan(THREE.MathUtils.degToRad(15));
        const view = opts.view || VIEW;
        function frame() {
            const w = container.clientWidth || 1;
            const h = container.clientHeight || 1;
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            camera.fov = THREE.MathUtils.radToDeg(2 * Math.atan(Math.max(view.h, view.w / camera.aspect) / distance));
            camera.updateProjectionMatrix();
        }
        function placeCamera() {
            const yaw = tilt.x * 0.2;
            const pitch = 0.36 + tilt.y * 0.07;
            camera.position.set(
                target.x + Math.sin(yaw) * Math.cos(pitch) * distance,
                target.y + Math.sin(pitch) * distance,
                target.z + Math.cos(yaw) * Math.cos(pitch) * distance,
            );
            camera.lookAt(target);
        }
        const onPointer = (event) => {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            tilt.tx = clamp((event.clientX / window.innerWidth) * 2 - 1, -1, 1);
            tilt.ty = clamp((event.clientY / window.innerHeight) * 2 - 1, -1, 1);
        };
        window.addEventListener('pointermove', onPointer, { passive: true });
        const coarse = window.matchMedia('(hover: none)').matches;

        // ---------- Pergantian adegan ----------
        let current = -1;
        let clock = 0;
        let sceneStart = 0;
        let fadeStart = null;
        let playing = true;
        let active = false;
        let raf = 0;
        let lastTime = 0;
        let lastReadout = 0;

        const sceneTime = () => Math.min(clock - sceneStart, SCENE_MS / 1000 - 0.001);

        function setFade(k) {
            renderer.domElement.style.opacity = String(k);
            ghost.style.opacity = String(1 - k);
        }
        function endFade() { fadeStart = null; setFade(1); }

        function show(index) {
            index = ((index % scenes.length) + scenes.length) % scenes.length;
            if (index === current) return;
            const prev = scenes[current];
            if (prev && playing && active) {
                // Digambar dan disalin dalam satu langkah, karena isi kanvas WebGL hilang setelah bingkai selesai.
                renderer.render(scene, camera);
                ghost.width = renderer.domElement.width;
                ghost.height = renderer.domElement.height;
                ghost.getContext('2d').drawImage(renderer.domElement, 0, 0);
                fadeStart = clock;
                setFade(0);
            } else {
                endFade();
            }
            if (prev) prev.group.visible = false;
            sunLight.intensity = 2.1;
            current = index;
            scenes[index].group.visible = true;
            sceneStart = playing ? clock : clock - scenes[index].pose;
            opts.onScene(index);
        }

        function drift() {
            world.position.y = Math.sin(clock * 0.9) * 0.05;
            drifters.forEach((d) => { d.position.y = d.userData.y + Math.sin(clock * 0.7 + d.userData.phase) * 0.12; });
        }

        function render(dt) {
            tilt.x += (tilt.tx - tilt.x) * Math.min(1, dt * 3.2);
            tilt.y += (tilt.ty - tilt.y) * Math.min(1, dt * 3.2);
            if (coarse) { tilt.tx = Math.sin(clock * 0.35) * 0.55; tilt.ty = Math.sin(clock * 0.27) * 0.25; }
            placeCamera();
            drift();
            drifters.forEach((d) => { d.position.x += Math.sin(clock * 0.2 + d.userData.phase) * 0.0012; });
            const s = scenes[current];
            if (s) s.update(sceneTime(), dt);
            if (fadeStart !== null) {
                const k = clamp(((clock - fadeStart) * 1000) / FADE_MS, 0, 1);
                k < 1 ? setFade(easeInOut(k)) : endFade();
            }
            renderer.render(scene, camera);
            if (clock - lastReadout > 0.12 && s) { lastReadout = clock; opts.onReadout(s.readout()); }
        }

        function loop(now) {
            raf = 0;
            if (!active || !playing) return;
            const dt = Math.min(0.05, lastTime ? (now - lastTime) / 1000 : 0.016);
            lastTime = now;
            clock += dt;
            if ((clock - sceneStart) * 1000 >= SCENE_MS) {
                if (scenes.length > 1) show(current + 1);
                else sceneStart = clock;
            }
            opts.onProgress(clamp(((clock - sceneStart) * 1000) / SCENE_MS, 0, 1));
            render(dt);
            raf = requestAnimationFrame(loop);
        }
        function kick() { if (!raf && active && playing) { lastTime = 0; raf = requestAnimationFrame(loop); } }

        // Diam: gambar berhenti di pose terakhir, tidak melompat ke waktu lain.
        function still() {
            const s = scenes[current];
            if (!s) return;
            endFade();
            placeCamera();
            drift();
            for (let i = 0; i < 40; i++) s.update(sceneTime(), 0); // tuas sakelar dan cahaya lampu sampai ke posisi akhirnya
            renderer.render(scene, camera);
            opts.onReadout(s.readout());
        }

        frame();
        show(0);
        still();
        // Mengubah ukuran kanvas mengosongkan isinya, jadi langsung digambar ulang.
        new ResizeObserver(() => { frame(); if (playing && active) renderer.render(scene, camera); else still(); }).observe(container);

        // Setiap adegan digambar sekali di awal, satu per bingkai, supaya peralihan pertamanya tidak tersendat.
        const nextFrame = () => new Promise((resolve) => setTimeout(resolve, 16));
        async function warmUp() {
            for (let i = 0; i < scenes.length; i++) {
                if (i === current) continue;
                await nextFrame();
                const shown = scenes[current];
                shown.group.visible = false;
                scenes[i].group.visible = true;
                renderer.render(scene, camera);
                scenes[i].group.visible = false;
                shown.group.visible = true;
                renderer.render(scene, camera);
            }
        }

        return {
            ready: warmUp(),
            show(index) { show(index); if (!playing) still(); else kick(); },
            play() { playing = true; kick(); },
            pause() {
                playing = false;
                still();
            },
            isPlaying: () => playing,
            setActive(value) { active = value; if (active) kick(); },
            count: scenes.length,
        };
    }

    window.NyakolaHeroWorld = { mount };
})();
