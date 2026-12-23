{{--
    Cuplikan Studio Solar Cell (E11-05) di beranda: cahaya matahari → panel dan pengatur daya → lampu rumah.
    Adegannya dirender mesin studio yang sama (public/js/nyakola-studio-3d.js). Rumahnya mengikuti beban di
    Studio BESS (E12-01). Satu pengatur saja: jam matahari.
    Three.js baru diunduh setelah halaman siap dan kartu ini terlihat. Sebelum itu, atau bila WebGL
    tidak tersedia, tampil gambar diam hasil render mesin yang sama (images/nyakola/studio-surya.webp, pukul 09.00).
    Rumus daya sama dengan recalculate() di resources/views/learn/simulation.blade.php (kemiringan 15°, suhu sel 25°C).
--}}
<div data-hero-studio
    data-three="https://cdn.jsdelivr.net/npm/three@0.158.0/build/three.min.js"
    data-engine="{{ asset('js/nyakola-studio-3d.js') }}?v={{ filemtime(public_path('js/nyakola-studio-3d.js')) }}"
    {{ $attributes->merge(['class' => 'nyakola-surface hc-panel rounded-[2rem] overflow-hidden']) }}>
    <div data-hs="stage" class="hs-stage relative h-80 sm:h-96 overflow-hidden bg-[#F3EDE0]" role="img" aria-label="Cahaya matahari mengenai panel surya. Listriknya mengalir lewat kabel ke pengatur daya, lalu menyalakan lampu rumah.">
        <picture>
            <source media="(max-width: 639px), (min-width: 1024px) and (max-width: 1279px)" srcset="{{ asset('images/nyakola/studio-surya-sempit.webp') }}?v={{ filemtime(public_path('images/nyakola/studio-surya-sempit.webp')) }}">
            <img src="{{ asset('images/nyakola/studio-surya.webp') }}?v={{ filemtime(public_path('images/nyakola/studio-surya.webp')) }}" alt="" fetchpriority="high" class="absolute inset-0 w-full h-full object-cover">
        </picture>
        <div id="hero-studio-canvas" class="hs-canvas absolute inset-0"></div>
    </div>

    <div class="p-5 sm:p-6 flex flex-col gap-5">
        {{-- Input, proses, output: dibaca kiri ke kanan, searah dengan adegannya. --}}
        <dl class="grid grid-cols-[1fr_auto_1fr] rounded-2xl bg-nyakola-forest text-white py-3">
            <div class="px-3 sm:px-5 flex flex-col justify-between gap-1">
                <dt class="text-xs font-semibold text-nyakola-mint">Cahaya</dt>
                <dd data-hs="light" class="font-display font-bold text-base sm:text-lg leading-tight">Sedang</dd>
            </div>
            <div class="px-4 sm:px-6 flex flex-col justify-between gap-1 border-x border-white/20">
                <dt class="text-xs font-semibold text-nyakola-mint">Daya panel</dt>
                <dd class="font-display font-extrabold text-3xl leading-none text-nyakola-yellow tabular-nums whitespace-nowrap min-w-[5.5rem]"><span data-hs="watts">176</span> <span class="text-lg">W</span></dd>
            </div>
            <div class="px-3 sm:px-5 flex flex-col justify-between gap-1">
                <dt class="text-xs font-semibold text-nyakola-mint">Lampu<span class="hidden sm:inline"> rumah</span></dt>
                <dd data-hs="lamp" class="font-display font-bold text-base sm:text-lg leading-tight">Sedang</dd>
            </div>
        </dl>
        <label data-hs="control" class="flex flex-col gap-1.5 text-sm sm:text-base font-bold text-nyakola-forest hc-ink">
            <span class="flex justify-between gap-3">Geser matahari <output data-hs="clock" class="tabular-nums">09.00</output></span>
            <input type="range" data-hs="hour" min="7" max="17" step="0.25" value="9" aria-valuetext="pukul 09.00" class="hs-range w-full h-6 accent-nyakola-forest cursor-pointer">
        </label>
    </div>
</div>

@once
<script>
    (() => {
        const root = document.querySelector('[data-hero-studio]');
        if (!root) return;

        const el = (name) => root.querySelector(`[data-hs="${name}"]`);
        const stage = el('stage');
        const media = window.matchMedia('(prefers-reduced-motion: reduce)');
        const TILT = 15;
        let hour = 9;
        let engine = null;
        let loading = null;
        let touched = false;
        let onScreen = false;
        let theta = 0;
        let house = null;

        const isReduced = () => {
            if (media.matches || document.body.classList.contains('reduced-motion')) return true;
            try { return Boolean(JSON.parse(localStorage.getItem('nyakola_a11y') || '{}').reducedMotion); } catch (e) { return false; }
        };

        const physics = () => {
            const sun = Math.max(0.08, Math.cos((Math.abs(hour - 12) / 5.5) * (Math.PI / 2)));
            const irradiance = Math.max(50, 1040 * sun * Math.cos(((TILT - 12) * Math.PI) / 180));
            return { irradiance, powerOutput: 41.8 * 0.81 * (8.4 * (irradiance / 1000)) * 0.91 };
        };

        // Mesin studio menggambar terus. Di sini ia dijeda saat tidak terlihat atau saat gerak dikurangi.
        const syncLoop = () => { if (engine) engine._pausedByVisibility = document.hidden || !onScreen || isReduced(); };
        const drawOnce = () => {
            if (!engine || !engine._pausedByVisibility) return;
            engine._pausedByVisibility = false;
            requestAnimationFrame(() => requestAnimationFrame(syncLoop));
        };

        const paint = () => {
            const { irradiance, powerOutput } = physics();
            const minutes = Math.round((hour * 60) / 15) * 15;
            const clock = `${String(Math.floor(minutes / 60)).padStart(2, '0')}.${String(minutes % 60).padStart(2, '0')}`;
            const share = powerOutput / 269;
            const level = share >= 0.85 ? 2 : (share >= 0.5 ? 1 : 0);
            const light = ['Lemah', 'Sedang', 'Kuat'][level];
            const lamp = ['Redup', 'Sedang', 'Terang'][level];

            el('watts').textContent = Math.round(powerOutput);
            el('clock').textContent = clock;
            el('hour').value = hour;
            el('hour').setAttribute('aria-valuetext', `pukul ${clock}, cahaya ${light.toLowerCase()}, daya ${Math.round(powerOutput)} watt, lampu rumah ${lamp.toLowerCase()}`);
            el('light').textContent = light;
            el('lamp').textContent = lamp;

            if (!engine) return;
            engine.updateState({ tiltAngle: TILT, sunHour: hour, temperature: 25, irradiance, powerOutput });
            // Panel dimiringkan ke arah penonton supaya selnya terlihat dan sudutnya persis 15°.
            engine.solarRefs.tiltPivot.rotation.set((TILT * Math.PI) / 180, 0, 0);
            // Busur matahari dirapatkan agar muat di kartu, dan bayangan ikut bergeser bersamanya.
            const angle = Math.PI * (0.15 + ((hour - 7) / 10) * 0.7);
            engine.solarRefs.sunGroup.position.set(-1.4 - Math.cos(angle) * 3.1, 1.7 + Math.sin(angle) * 3.1, -1.6);
            engine.dirLight.position.set(-1.5 - Math.cos(angle) * 9, 4 + Math.sin(angle) * 8, 5);
            // Lampu rumah mengikuti daya: kaca jendela dan cahaya yang jatuh di depannya.
            house.glass.color.lerpColors(house.off, house.on, share);
            house.glass.emissiveIntensity = share * share * 0.45;
            house.lamp.intensity = share * share * 3.2;
            drawOnce();
        };

        const script = (src) => new Promise((resolve, reject) => {
            const node = document.createElement('script');
            node.src = src;
            node.onload = resolve;
            node.onerror = reject;
            document.head.appendChild(node);
        });

        // Di kartu yang sempit kamera mundur supaya matahari, panel, dan rumah tetap masuk bingkai.
        const frameCamera = () => {
            const back = Math.max(1, 1.5 / (stage.clientWidth / Math.max(320, stage.clientHeight)));
            engine.camAnim = null;
            engine.camera.position.set(0.35 + 1.15 * back, 2.2 + 2.9 * back, 10.4 * back);
            engine.controls.target.set(0.35, 2.2, 0);
            engine.camera.lookAt(engine.controls.target);
            engine.controls.syncFromCamera();
            theta = engine.controls.targetSpherical.theta;
        };

        const buildCircuit = () => {
            const controller = engine.inspectables.mppt_inverter.group;
            controller.position.set(1.2, 0, 0.5);
            controller.scale.setScalar(0.85);

            const wire = (points, color, beads) => {
                const line = engine.createTubeLine(points, color, 0.05);
                engine.scene.add(line.mesh);
                engine.spawnElectronBeads(line.curve, beads, 0xffd166);
            };
            wire([[-1.5, 1.85, 0.2], [-1.5, 0.5, 0.3], [-1.35, 0.24, 0.6], [-0.7, 0.08, 1.0], [0.2, 0.08, 1.0], [0.75, 0.4, 0.75]], 0xd9483b, 9);
            wire([[1.65, 0.4, 0.75], [2.1, 0.08, 1.05], [2.7, 0.08, 1.0], [3.05, 0.35, 0.7]], 0x0f766e, 5);

            // Bentuk dan warna rumah sama dengan beban di Studio BESS.
            const solid = (geometry, color) => {
                const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ color, roughness: 0.75 }));
                mesh.castShadow = true;
                mesh.receiveShadow = true;
                return mesh;
            };
            const home = new THREE.Group();
            home.position.set(3.7, 0, 0);
            const wall = solid(new THREE.BoxGeometry(1.75, 1.35, 1.45), 0xfef3c7);
            wall.position.y = 0.68;
            const roof = solid(new THREE.ConeGeometry(1.42, 0.85, 4), 0xe66858);
            roof.rotation.y = Math.PI / 4;
            roof.position.y = 1.75;
            const glass = new THREE.MeshStandardMaterial({ color: 0x3f5148, emissive: 0xffb703, emissiveIntensity: 0 });
            const pane = new THREE.Mesh(new THREE.PlaneGeometry(1.15, 0.6), glass);
            pane.position.set(0, 0.76, 0.735);
            const lamp = new THREE.PointLight(0xffc44d, 0, 4, 1.6);
            lamp.position.set(0, 0.75, 1.7);
            home.add(wall, roof, pane, lamp);
            engine.scene.add(home);
            house = { glass, lamp, off: new THREE.Color(0x3f5148), on: new THREE.Color(0xffd166) };
        };

        const mount = async () => {
            const probe = document.createElement('canvas');
            if (!probe.getContext('webgl2') && !probe.getContext('webgl')) throw new Error('WebGL tidak tersedia');
            if (typeof THREE === 'undefined') await script(root.dataset.three);
            if (!window.NyakolaStudio) await script(root.dataset.engine);
            if (!window.NyakolaStudio.init('hero-studio-canvas', 'solar_pv_3d', { tiltAngle: TILT, sunHour: hour, temperature: 25 })) {
                throw new Error('Adegan 3D gagal dibuat');
            }
            engine = window.NyakolaStudio;
            // Pompa dan kabel panjang diganti rangkaian ringkas: panel, pengatur daya, rumah.
            ['cables_dc', 'pump_house'].forEach((key) => { engine.inspectables[key].group.visible = false; });
            engine.electrons.forEach((bead) => { bead.mesh.visible = false; });
            engine.electrons = [];
            buildCircuit();
            engine.solarRefs.sunGroup.scale.setScalar(0.72);
            frameCamera();
            paint();
            syncLoop();
            drawOnce();
            // Kanvas terhapus saat ukurannya berubah. Bila putarannya sedang dijeda, gambar ulang sekali.
            new ResizeObserver(() => { frameCamera(); drawOnce(); }).observe(stage);
            requestAnimationFrame(() => requestAnimationFrame(() => {
                stage.classList.add('is-live');
                if (!touched && !isReduced()) sweep();
            }));
        };
        // Tanpa 3D, gambar diamnya menunjukkan pukul 09.00. Pengatur disembunyikan supaya angka dan gambar tetap cocok.
        const fallBack = () => {
            engine = null;
            touched = true;
            hour = 9;
            document.getElementById('hero-studio-canvas').replaceChildren();
            el('control').style.display = 'none';
            paint();
        };
        const load = () => { loading ??= mount().catch(fallBack); };

        // Sekali saja: matahari naik ke tengah hari supaya hubungan cahaya dan daya langsung terlihat.
        const sweep = () => {
            const start = performance.now() + 500;
            const step = (now) => {
                if (touched) return;
                const t = Math.min(1, Math.max(0, (now - start) / 3200));
                hour = 9 + 3 * (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);
                paint();
                if (t < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        };

        el('hour').addEventListener('input', (event) => {
            touched = true;
            hour = Number(event.target.value);
            load();
            paint();
        });

        // Seret mendatar memutar sudut pandang. Gulir halaman tetap berjalan (touch-action: pan-y).
        let dragX = null;
        stage.addEventListener('pointerdown', (event) => {
            if (!engine) return;
            dragX = event.clientX;
            stage.setPointerCapture(event.pointerId);
        });
        stage.addEventListener('pointermove', (event) => {
            if (dragX === null) return;
            const orbit = engine.controls;
            const next = orbit.targetSpherical.theta - (event.clientX - dragX) * 0.006;
            orbit.targetSpherical.theta = Math.max(theta - 0.7, Math.min(theta + 0.5, next));
            if (isReduced()) orbit.spherical.theta = orbit.targetSpherical.theta;
            dragX = event.clientX;
            drawOnce();
        });
        ['pointerup', 'pointercancel'].forEach((type) => stage.addEventListener(type, () => { dragX = null; }));

        const begin = () => {
            const saveData = navigator.connection && navigator.connection.saveData;
            new IntersectionObserver(([entry]) => {
                onScreen = entry.isIntersecting;
                syncLoop();
                if (onScreen && !saveData) (window.requestIdleCallback || setTimeout)(load);
            }).observe(stage);
        };
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', begin, { once: true }) : begin();
        document.addEventListener('visibilitychange', syncLoop);
        media.addEventListener('change', syncLoop);
        document.addEventListener('alpine:initialized', () => {
            new MutationObserver(syncLoop).observe(document.body, { attributes: true, attributeFilter: ['class'] });
        });
    })();
</script>
@endonce
