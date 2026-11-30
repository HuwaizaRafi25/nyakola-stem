(function () {
    function safeEvaluateMath(expr, vars) {
        if (!expr || typeof expr !== 'string') return 0;
        let replaced = expr;
        Object.keys(vars || {}).sort((a, b) => b.length - a.length).forEach((key) => {
            const val = Number(vars[key]);
            const safeVal = Number.isFinite(val) ? val : 0;
            replaced = replaced.replace(new RegExp('\\b' + key + '\\b', 'g'), '(' + safeVal + ')');
        });
        if (/[^0-9+\-*/().,\s^]/.test(replaced)) return 0;

        let pos = 0;
        const src = replaced.replace(/\s+/g, '');

        function parseExpression() {
            let val = parseTerm();
            while (pos < src.length && (src[pos] === '+' || src[pos] === '-')) {
                const op = src[pos++];
                const rhs = parseTerm();
                val = op === '+' ? val + rhs : val - rhs;
            }
            return val;
        }

        function parseTerm() {
            let val = parsePower();
            while (pos < src.length && (src[pos] === '*' || src[pos] === '/')) {
                const op = src[pos++];
                const rhs = parsePower();
                val = op === '*' ? val * rhs : (rhs === 0 ? 0 : val / rhs);
            }
            return val;
        }

        function parsePower() {
            let val = parseUnary();
            if (pos < src.length && src[pos] === '^') {
                pos++;
                return Math.pow(val, parsePower());
            }
            return val;
        }

        function parseUnary() {
            if (src[pos] === '+') { pos++; return parseUnary(); }
            if (src[pos] === '-') { pos++; return -parseUnary(); }
            return parsePrimary();
        }

        function parsePrimary() {
            if (src[pos] === '(') {
                pos++;
                const val = parseExpression();
                if (src[pos] === ')') pos++;
                return val;
            }
            const start = pos;
            while (pos < src.length && /[0-9.]/.test(src[pos])) pos++;
            const num = parseFloat(src.slice(start, pos));
            return Number.isFinite(num) ? num : 0;
        }

        const out = parseExpression();
        return Number.isFinite(out) ? out : 0;
    }

    window.NyakolaSafeMath = { eval: safeEvaluateMath };

    class NyakolaStudio3D {
        constructor() {
            this.scene = null;
            this.camera = null;
            this.renderer = null;
            this.controls = null;
            this.container = null;
            this.engineType = 'solar_pv_3d';
            this.state = {};
            this.onInspect = null;
            this.inspectables = [];
            this.cableFlows = [];
            this.solarArrayGroup = null;
            this.solarGlassMat = null;
            this.sunMesh = null;
            this.sunLight = null;
            this.photonPoints = null;
            this.batteryLiquid = null;
            this.mpptLcdCtx = null;
            this.mpptLcdTex = null;
            this.houseWindows = [];
            this.camGoalPos = null;
            this.camGoalTarget = null;
            this.rafId = null;
            this.raycaster = null;
            this.pointerDownPos = { x: 0, y: 0 };
        }

        createSolarTexture() {
            const c = document.createElement('canvas');
            c.width = 512;
            c.height = 512;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#E8EEF5';
            ctx.fillRect(0, 0, 512, 512);

            const cols = 6;
            const rows = 4;
            const pad = 6;
            const cw = (512 - pad * (cols + 1)) / cols;
            const ch = (512 - pad * (rows + 1)) / rows;

            for (let r = 0; r < rows; r++) {
                for (let col = 0; col < cols; col++) {
                    const x = pad + col * (cw + pad);
                    const y = pad + r * (ch + pad);
                    const grad = ctx.createLinearGradient(x, y, x + cw, y + ch);
                    grad.addColorStop(0, '#0B2344');
                    grad.addColorStop(0.5, '#133A6B');
                    grad.addColorStop(1, '#091D38');
                    ctx.fillStyle = grad;

                    ctx.beginPath();
                    const cut = 8;
                    ctx.moveTo(x + cut, y);
                    ctx.lineTo(x + cw - cut, y);
                    ctx.lineTo(x + cw, y + cut);
                    ctx.lineTo(x + cw, y + ch - cut);
                    ctx.lineTo(x + cw - cut, y + ch);
                    ctx.lineTo(x + cut, y + ch);
                    ctx.lineTo(x, y + ch - cut);
                    ctx.lineTo(x, y + cut);
                    ctx.closePath();
                    ctx.fill();

                    ctx.strokeStyle = 'rgba(215, 232, 250, 0.25)';
                    ctx.lineWidth = 1;
                    for (let f = 1; f < 10; f++) {
                        const fy = y + (ch / 10) * f;
                        ctx.beginPath();
                        ctx.moveTo(x + 2, fy);
                        ctx.lineTo(x + cw - 2, fy);
                        ctx.stroke();
                    }

                    ctx.fillStyle = 'rgba(226, 238, 250, 0.72)';
                    ctx.fillRect(x + cw * 0.28, y, 2.5, ch);
                    ctx.fillRect(x + cw * 0.72, y, 2.5, ch);
                }
            }

            const tex = new THREE.CanvasTexture(c);
            tex.anisotropy = 4;
            return tex;
        }

        init(containerId, engineType, initialState, onInspectCb) {
            const container = document.getElementById(containerId);
            if (!container || typeof THREE === 'undefined') return false;

            this.dispose();
            this.container = container;
            this.engineType = engineType;
            this.state = Object.assign({}, initialState);
            this.onInspect = onInspectCb || null;
            this.inspectables = [];
            this.cableFlows = [];
            this.houseWindows = [];
            this.raycaster = new THREE.Raycaster();
            container.innerHTML = '';

            const width = Math.max(320, container.clientWidth || 720);
            const height = Math.max(320, container.clientHeight || 440);

            this.scene = new THREE.Scene();
            this.scene.background = new THREE.Color(0x0b241b);
            this.scene.fog = new THREE.FogExp2(0x0b241b, 0.022);

            this.camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 120);
            this.camera.position.set(8.5, 6.2, 10.5);

            try {
                this.renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
            } catch (e) {
                return false;
            }

            this.renderer.setSize(width, height);
            this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
            this.renderer.shadowMap.enabled = true;
            this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
            this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
            this.renderer.toneMappingExposure = 1.15;
            container.appendChild(this.renderer.domElement);

            if (typeof THREE.OrbitControls !== 'undefined') {
                this.controls = new THREE.OrbitControls(this.camera, this.renderer.domElement);
                this.controls.enableDamping = true;
                this.controls.dampingFactor = 0.06;
                this.controls.maxPolarAngle = Math.PI / 2 - 0.04;
                this.controls.minDistance = 4.2;
                this.controls.maxDistance = 22;
                this.controls.target.set(0.5, 0.4, 0);
            }

            const hemi = new THREE.HemisphereLight(0xfdf4e3, 0x1a4731, 0.7);
            this.scene.add(hemi);

            this.sunLight = new THREE.DirectionalLight(0xfff4d4, 1.5);
            this.sunLight.position.set(6, 11, 5);
            this.sunLight.castShadow = true;
            this.sunLight.shadow.mapSize.width = 1024;
            this.sunLight.shadow.mapSize.height = 1024;
            this.sunLight.shadow.camera.near = 1;
            this.sunLight.shadow.camera.far = 35;
            this.sunLight.shadow.camera.left = -10;
            this.sunLight.shadow.camera.right = 10;
            this.sunLight.shadow.camera.top = 10;
            this.sunLight.shadow.camera.bottom = -10;
            this.scene.add(this.sunLight);

            const ground = new THREE.Mesh(
                new THREE.CylinderGeometry(13, 13.8, 0.6, 48),
                new THREE.MeshStandardMaterial({ color: 0x1e4d37, roughness: 0.9, metalness: 0.05 })
            );
            ground.position.y = -1.8;
            ground.receiveShadow = true;
            this.scene.add(ground);

            const pad = new THREE.Mesh(
                new THREE.BoxGeometry(11.2, 0.14, 6.2),
                new THREE.MeshStandardMaterial({ color: 0x2a3b34, roughness: 0.8 })
            );
            pad.position.set(0.4, -1.45, 0);
            pad.receiveShadow = true;
            this.scene.add(pad);

            if (this.engineType === 'solar_pv_3d') {
                this.buildSolarStudio();
            } else {
                this.buildBatteryStudio();
            }

            this.bindRaycasting();

            if (typeof ResizeObserver !== 'undefined') {
                const ro = new ResizeObserver(() => this.refreshSize());
                ro.observe(container);
            }

            this.animate();
            return true;
        }

        registerInspectable(mesh, info) {
            mesh.userData.inspect = info;
            this.inspectables.push(mesh);
        }

        addCurvedCable(pointsArr, colorHex) {
            const curve = new THREE.CatmullRomCurve3(pointsArr);
            const tube = new THREE.Mesh(
                new THREE.TubeGeometry(curve, 28, 0.055, 8, false),
                new THREE.MeshStandardMaterial({ color: 0x1f2937, roughness: 0.5, metalness: 0.3 })
            );
            tube.castShadow = true;
            this.scene.add(tube);

            const orbs = [];
            for (let i = 0; i < 6; i++) {
                const orb = new THREE.Mesh(
                    new THREE.SphereGeometry(0.095, 10, 10),
                    new THREE.MeshBasicMaterial({ color: colorHex })
                );
                this.scene.add(orb);
                orbs.push({ mesh: orb, offset: i / 6 });
            }
            this.cableFlows.push({ curve, orbs });
        }

        buildSolarStudio() {
            const metalMat = new THREE.MeshStandardMaterial({ color: 0xb8c4ce, metalness: 0.72, roughness: 0.28 });
            const darkMetal = new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.55, roughness: 0.4 });

            [-1.7, 1.7].forEach((px) => {
                const base = new THREE.Mesh(new THREE.BoxGeometry(0.65, 0.22, 0.65), darkMetal);
                base.position.set(px - 1.2, -1.28, 0);
                base.castShadow = true;
                this.scene.add(base);

                const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.13, 2.35, 16), metalMat);
                pole.position.set(px - 1.2, -0.08, 0);
                pole.castShadow = true;
                this.scene.add(pole);
                this.registerInspectable(pole, {
                    title: 'Rangka Aluminium & Celah Ventilasi',
                    spec: 'Air-Gap Konveksi 15 cm',
                    desc: 'Menyangga sudut kemiringan panel sekaligus menyediakan ruang aliran angin di bawah modul agar suhu sel silikon tidak mengalami overheat.',
                    camPos: [-1.2, 1.4, 5.2],
                    camTarget: [-1.2, 0.2, 0]
                });
            });

            this.solarArrayGroup = new THREE.Group();
            this.solarArrayGroup.position.set(-1.2, 1.15, 0);

            const frame = new THREE.Mesh(new THREE.BoxGeometry(4.9, 0.14, 3.1), metalMat);
            frame.castShadow = true;
            frame.receiveShadow = true;
            this.solarArrayGroup.add(frame);

            const solarTex = this.createSolarTexture();
            this.solarGlassMat = new THREE.MeshStandardMaterial({
                map: solarTex,
                metalness: 0.42,
                roughness: 0.16,
                emissive: 0x05152b,
                emissiveIntensity: 0.35
            });
            const surface = new THREE.Mesh(new THREE.BoxGeometry(4.7, 0.04, 2.9), this.solarGlassMat);
            surface.position.y = 0.08;
            surface.receiveShadow = true;
            this.solarArrayGroup.add(surface);
            this.registerInspectable(surface, {
                title: 'Sel Silikon Monokristalin (P-N Junction)',
                spec: '320 Wp • 60 Sel • Kaca Anti-Reflektif',
                desc: 'Menyerap foton cahaya matahari untuk melepaskan elektron bebas. Jalur perak (busbar) mengumpulkan arus searah menuju kotak sambungan.',
                camPos: [-1.2, 4.4, 4.6],
                camTarget: [-1.2, 1.1, 0]
            });

            const jBox = new THREE.Mesh(new THREE.BoxGeometry(0.65, 0.22, 0.5), darkMetal);
            jBox.position.set(0, -0.15, -0.8);
            this.solarArrayGroup.add(jBox);
            this.scene.add(this.solarArrayGroup);

            const inverter = new THREE.Mesh(
                new THREE.BoxGeometry(1.0, 1.35, 0.65),
                new THREE.MeshStandardMaterial({ color: 0x123f30, roughness: 0.35, metalness: 0.25 })
            );
            inverter.position.set(2.35, -0.7, 0);
            inverter.castShadow = true;
            this.scene.add(inverter);
            this.registerInspectable(inverter, {
                title: 'Unit MPPT & Inverter Pompa DC',
                spec: 'Tracking Efisiensi 97%',
                desc: 'Menyesuaikan impedansi beban agar panel surya selalu bekerja tepat di titik daya maksimum (MPP) pada kurva I-V.',
                camPos: [2.4, 1.2, 4.2],
                camTarget: [2.35, -0.6, 0]
            });

            this.buildNusantaraHouse(4.65, -0.7, 0, 'Rumah Pompa Irigasi Desa');

            this.addCurvedCable([
                new THREE.Vector3(-1.2, 0.7, -0.4),
                new THREE.Vector3(0.4, -1.15, -0.2),
                new THREE.Vector3(1.85, -1.0, 0)
            ], 0xfed13a);

            this.addCurvedCable([
                new THREE.Vector3(2.85, -1.0, 0),
                new THREE.Vector3(3.45, -1.2, 0),
                new THREE.Vector3(4.0, -1.0, 0)
            ], 0x38bdf8);

            this.sunMesh = new THREE.Mesh(
                new THREE.SphereGeometry(0.68, 24, 24),
                new THREE.MeshBasicMaterial({ color: 0xfed13a })
            );
            this.scene.add(this.sunMesh);

            const count = 85;
            const pos = new Float32Array(count * 3);
            for (let i = 0; i < count; i++) {
                pos[i * 3] = -1.2 + (Math.random() - 0.5) * 4.4;
                pos[i * 3 + 1] = 1.4 + Math.random() * 5.2;
                pos[i * 3 + 2] = (Math.random() - 0.5) * 2.8;
            }
            const pGeo = new THREE.BufferGeometry();
            pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
            this.photonPoints = new THREE.Points(
                pGeo,
                new THREE.PointsMaterial({ color: 0xfed13a, size: 0.14, transparent: true, opacity: 0.85 })
            );
            this.scene.add(this.photonPoints);
        }

        buildBatteryStudio() {
            const metalMat = new THREE.MeshStandardMaterial({ color: 0xb8c4ce, metalness: 0.7, roughness: 0.3 });
            const solarTex = this.createSolarTexture();

            const pvGroup = new THREE.Group();
            pvGroup.position.set(-3.9, 0.15, 0);
            const pvPole = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.11, 1.6, 12), metalMat);
            pvPole.position.y = -0.8;
            pvGroup.add(pvPole);
            const pvPanel = new THREE.Mesh(
                new THREE.BoxGeometry(2.3, 0.1, 1.6),
                new THREE.MeshStandardMaterial({ map: solarTex, metalness: 0.4, roughness: 0.2 })
            );
            pvPanel.rotation.x = 0.32;
            pvPanel.castShadow = true;
            pvGroup.add(pvPanel);
            this.scene.add(pvGroup);
            this.registerInspectable(pvPanel, {
                title: 'Array Panel Surya (Hulu — Modul 01)',
                spec: 'Input Variabel 32V DC • 280W Siang',
                desc: 'Menghasilkan energi DC dari sinar matahari siang hari yang dikirim ke Solar Charge Controller.',
                camPos: [-3.9, 2.5, 4.4],
                camTarget: [-3.9, 0.1, 0]
            });

            const ctrl = new THREE.Mesh(
                new THREE.BoxGeometry(1.5, 1.9, 0.85),
                new THREE.MeshStandardMaterial({ color: 0x123f30, roughness: 0.35, metalness: 0.2 })
            );
            ctrl.position.set(-1.1, -0.45, 0);
            ctrl.castShadow = true;
            this.scene.add(ctrl);

            const lcdCanvas = document.createElement('canvas');
            lcdCanvas.width = 256;
            lcdCanvas.height = 128;
            this.mpptLcdCtx = lcdCanvas.getContext('2d');
            this.mpptLcdTex = new THREE.CanvasTexture(lcdCanvas);
            const lcdPlane = new THREE.Mesh(
                new THREE.PlaneGeometry(1.16, 0.62),
                new THREE.MeshBasicMaterial({ map: this.mpptLcdTex })
            );
            lcdPlane.position.set(-1.1, -0.15, 0.44);
            this.scene.add(lcdPlane);
            this.registerInspectable(ctrl, {
                title: 'Solar Charge Controller (MPPT / PWM)',
                spec: 'Algoritma 3-Tahap CC-CV',
                desc: 'Mengonversi tegangan panel surya menjadi arus pengisian aman dan memutus lonjakan tegangan agar sel baterai tidak overcharge.',
                camPos: [-1.1, 1.0, 3.8],
                camTarget: [-1.1, -0.3, 0]
            });

            const battGroup = new THREE.Group();
            battGroup.position.set(1.65, -0.35, 0);

            const casing = new THREE.Mesh(
                new THREE.BoxGeometry(2.3, 2.15, 1.5),
                new THREE.MeshStandardMaterial({ color: 0xe9f2df, transparent: true, opacity: 0.24, roughness: 0.1, metalness: 0.1 })
            );
            battGroup.add(casing);

            const lid = new THREE.Mesh(
                new THREE.BoxGeometry(2.36, 0.18, 1.56),
                new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.4, metalness: 0.4 })
            );
            lid.position.y = 1.12;
            battGroup.add(lid);

            const copperMat = new THREE.MeshStandardMaterial({ color: 0xd97706, metalness: 0.85, roughness: 0.2 });
            [-0.55, 0.55].forEach((tx) => {
                const post = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 0.24, 14), copperMat);
                post.position.set(tx, 1.3, 0);
                battGroup.add(post);
            });

            this.batteryLiquid = new THREE.Mesh(
                new THREE.BoxGeometry(2.05, 1.9, 1.28),
                new THREE.MeshStandardMaterial({ color: 0x398b60, emissive: 0x14532d, transparent: true, opacity: 0.88 })
            );
            battGroup.add(this.batteryLiquid);
            this.scene.add(battGroup);
            this.registerInspectable(casing, {
                title: 'Bank Baterai LiFePO4 12.8V 100Ah + BMS',
                spec: 'Kapasitas 1.280 Wh • Batas Aman DoD ≤ 80%',
                desc: 'Menyimpan energi elektrokimia siang hari untuk menyuplai Posyandu di malam hari. BMS melindungi sel dari pengurasan di bawah 20% SoC.',
                camPos: [1.65, 1.4, 4.3],
                camTarget: [1.65, -0.3, 0]
            });

            this.buildNusantaraHouse(4.6, -0.7, 0, 'Posyandu & Lampu Belajar Desa');

            this.addCurvedCable([
                new THREE.Vector3(-3.3, -0.4, 0),
                new THREE.Vector3(-2.5, -1.25, 0),
                new THREE.Vector3(-1.85, -0.9, 0)
            ], 0xfed13a);
            this.addCurvedCable([
                new THREE.Vector3(-0.35, -0.9, 0),
                new THREE.Vector3(0.1, -1.25, 0),
                new THREE.Vector3(0.55, -0.9, 0)
            ], 0x4ade80);
            this.addCurvedCable([
                new THREE.Vector3(2.8, -0.9, 0),
                new THREE.Vector3(3.3, -1.25, 0),
                new THREE.Vector3(3.8, -0.9, 0)
            ], 0x38bdf8);

            this.sunMesh = new THREE.Mesh(
                new THREE.SphereGeometry(0.62, 24, 24),
                new THREE.MeshBasicMaterial({ color: 0xfed13a })
            );
            this.sunMesh.position.set(-4.2, 4.5, -2.5);
            this.scene.add(this.sunMesh);
            this.updateMpptLcd();
        }

        buildNusantaraHouse(x, y, z, label) {
            const house = new THREE.Group();
            house.position.set(x, y, z);

            const body = new THREE.Mesh(
                new THREE.BoxGeometry(1.9, 1.45, 1.7),
                new THREE.MeshStandardMaterial({ color: 0xfdf4e3, roughness: 0.85 })
            );
            body.castShadow = true;
            body.receiveShadow = true;
            house.add(body);

            const roof = new THREE.Mesh(
                new THREE.ConeGeometry(1.65, 1.15, 4),
                new THREE.MeshStandardMaterial({ color: 0x7c4a2d, roughness: 0.75 })
            );
            roof.position.y = 1.28;
            roof.rotation.y = Math.PI / 4;
            roof.castShadow = true;
            house.add(roof);

            [-0.45, 0.45].forEach((wx) => {
                const win = new THREE.Mesh(
                    new THREE.BoxGeometry(0.38, 0.42, 0.08),
                    new THREE.MeshBasicMaterial({ color: 0xfed13a })
                );
                win.position.set(wx, 0.08, 0.86);
                house.add(win);
                this.houseWindows.push(win);
            });

            this.scene.add(house);
            this.registerInspectable(body, {
                title: label,
                spec: 'Beban Listrik Masyarakat Desa',
                desc: 'Menunjukkan dampak langsung kualitas sistem energi bersih bagi kebutuhan pompa air, penerangan belajar, dan pendingin vaksin.',
                camPos: [4.6, 1.6, 4.4],
                camTarget: [4.6, -0.4, 0]
            });
        }

        updateMpptLcd() {
            if (!this.mpptLcdCtx || !this.mpptLcdTex) return;
            const ctx = this.mpptLcdCtx;
            const mode = (this.state.chargerType || 'mppt').toUpperCase();
            const soc = Math.round(this.state.soc || 60);
            const stage = this.state.chargeStage || 'Bulk CC';
            const curr = (this.state.netCurrent || 0).toFixed(1);

            ctx.fillStyle = mode === 'DIRECT' && soc > 85 ? '#450a0a' : '#052e16';
            ctx.fillRect(0, 0, 256, 128);
            ctx.strokeStyle = '#FED13A';
            ctx.lineWidth = 4;
            ctx.strokeRect(4, 4, 248, 120);

            ctx.fillStyle = '#FED13A';
            ctx.font = 'bold 24px monospace';
            ctx.fillText(mode + '  SoC:' + soc + '%', 16, 42);
            ctx.fillStyle = '#E9F2DF';
            ctx.font = 'bold 20px monospace';
            ctx.fillText('I: ' + curr + ' A', 16, 78);
            ctx.fillStyle = '#68AC7B';
            ctx.font = 'bold 17px monospace';
            ctx.fillText(stage, 16, 108);
            this.mpptLcdTex.needsUpdate = true;
        }

        bindRaycasting() {
            const dom = this.renderer.domElement;
            dom.addEventListener('pointerdown', (e) => {
                this.pointerDownPos = { x: e.clientX, y: e.clientY };
            });
            dom.addEventListener('pointerup', (e) => {
                const moved = Math.hypot(e.clientX - this.pointerDownPos.x, e.clientY - this.pointerDownPos.y);
                if (moved > 6 || !this.onInspect) return;
                const rect = dom.getBoundingClientRect();
                const mouse = new THREE.Vector2(
                    ((e.clientX - rect.left) / rect.width) * 2 - 1,
                    -((e.clientY - rect.top) / rect.height) * 2 + 1
                );
                this.raycaster.setFromCamera(mouse, this.camera);
                const hits = this.raycaster.intersectObjects(this.inspectables, false);
                if (hits.length > 0 && hits[0].object.userData.inspect) {
                    const info = hits[0].object.userData.inspect;
                    this.focusCamera(info.camPos, info.camTarget);
                    this.onInspect(info);
                }
            });
        }

        setCameraPreset(preset) {
            const map = {
                isometrik: { pos: [8.5, 6.2, 10.5], target: [0.5, 0.4, 0] },
                atas: { pos: [0.5, 13.5, 0.8], target: [0.5, 0, 0] },
                komponen: this.engineType === 'solar_pv_3d'
                    ? { pos: [-1.2, 3.8, 4.8], target: [-1.2, 1.0, 0] }
                    : { pos: [0.4, 2.2, 5.2], target: [0.4, -0.3, 0] },
                sirkuit: { pos: [1.5, 2.6, 8.8], target: [1.5, -0.5, 0] }
            };
            const picked = map[preset] || map.isometrik;
            this.focusCamera(picked.pos, picked.target);
        }

        focusCamera(posArr, targetArr) {
            this.camGoalPos = new THREE.Vector3(posArr[0], posArr[1], posArr[2]);
            this.camGoalTarget = new THREE.Vector3(targetArr[0], targetArr[1], targetArr[2]);
        }

        refreshSize() {
            if (!this.container || !this.renderer || !this.camera) return;
            const w = this.container.clientWidth;
            const h = this.container.clientHeight;
            if (w > 50 && h > 50) {
                this.camera.aspect = w / h;
                this.camera.updateProjectionMatrix();
                this.renderer.setSize(w, h);
            }
        }

        updateState(newState) {
            this.state = Object.assign(this.state, newState);
            if (this.engineType === 'battery_ess_3d') {
                this.updateMpptLcd();
            }
        }

        animate() {
            this.rafId = requestAnimationFrame(() => this.animate());
            const now = performance.now() * 0.001;

            if (this.camGoalPos && this.camGoalTarget) {
                this.camera.position.lerp(this.camGoalPos, 0.08);
                if (this.controls) {
                    this.controls.target.lerp(this.camGoalTarget, 0.08);
                }
                if (this.camera.position.distanceTo(this.camGoalPos) < 0.08) {
                    this.camGoalPos = null;
                    this.camGoalTarget = null;
                }
            }

            if (this.controls) this.controls.update();

            if (this.engineType === 'solar_pv_3d') {
                const tiltRad = ((this.state.tiltAngle || 15) * Math.PI) / 180;
                if (this.solarArrayGroup) {
                    this.solarArrayGroup.rotation.x += (tiltRad - this.solarArrayGroup.rotation.x) * 0.12;
                }
                const hour = this.state.sunHour || 12;
                const angle = ((hour - 6) / 12) * Math.PI;
                const sx = -1.2 - Math.cos(angle) * 7.2;
                const sy = Math.max(0.8, Math.sin(angle) * 6.8);
                if (this.sunMesh) this.sunMesh.position.set(sx, sy, -2.5);
                if (this.sunLight) {
                    this.sunLight.position.set(sx, sy, 3.2);
                    this.sunLight.intensity = 0.35 + ((this.state.irradiance || 0) / 1000) * 1.65;
                }
                if (this.solarGlassMat) {
                    const hot = (this.state.temperature || 25) > 48;
                    this.solarGlassMat.emissive.setHex(hot ? 0x6b1818 : 0x05152b);
                }
                if (this.photonPoints) {
                    const attr = this.photonPoints.geometry.attributes.position;
                    const irr = this.state.irradiance || 0;
                    this.photonPoints.visible = irr > 20;
                    const spd = 0.025 + (irr / 1000) * 0.14;
                    for (let i = 0; i < attr.count; i++) {
                        let y = attr.getY(i) - spd;
                        if (y < 1.2) y = 6.4;
                        attr.setY(i, y);
                    }
                    attr.needsUpdate = true;
                }
            } else {
                const isDay = (this.state.timeMode || 'day') === 'day';
                this.scene.background.setHex(isDay ? 0x0b241b : 0x05101a);
                this.scene.fog.color.setHex(isDay ? 0x0b241b : 0x05101a);
                if (this.sunMesh) this.sunMesh.visible = isDay;
                if (this.sunLight) this.sunLight.intensity = isDay ? 1.5 : 0.35;

                if (this.batteryLiquid) {
                    const soc = Math.max(5, Math.min(100, this.state.soc || 50));
                    const sy = soc / 100;
                    this.batteryLiquid.scale.y = sy;
                    this.batteryLiquid.position.y = -0.95 + sy * 0.95;

                    if (this.state.chargerType === 'direct' && isDay && soc > 85) {
                        this.batteryLiquid.material.color.setHex(0xef4444);
                        this.batteryLiquid.material.emissive.setHex(0x7f1d1d);
                    } else if (soc < 22) {
                        this.batteryLiquid.material.color.setHex(0xf59e0b);
                        this.batteryLiquid.material.emissive.setHex(0x78350f);
                    } else {
                        this.batteryLiquid.material.color.setHex(0x398b60);
                        this.batteryLiquid.material.emissive.setHex(0x14532d);
                    }
                }
            }

            const powerFactor = Math.max(0, Math.min(1.4, (this.state.powerOutput || 0) / 260));
            this.cableFlows.forEach((flow) => {
                flow.orbs.forEach((item) => {
                    item.mesh.visible = powerFactor > 0.03;
                    if (item.mesh.visible) {
                        const t = (now * (0.2 + powerFactor * 0.65) + item.offset) % 1;
                        item.mesh.position.copy(flow.curve.getPointAt(t));
                    }
                });
            });

            this.houseWindows.forEach((w, idx) => {
                const lit = this.engineType === 'solar_pv_3d'
                    ? (this.state.powerOutput || 0) >= (idx === 0 ? 90 : 220)
                    : (this.state.activeLoads || 1) > idx;
                w.material.color.setHex(lit ? 0xfed13a : 0x334155);
            });

            this.renderer.render(this.scene, this.camera);
        }

        drawCurve(canvasId) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const w = canvas.width;
            const h = canvas.height;
            ctx.clearRect(0, 0, w, h);

            ctx.fillStyle = '#092218';
            ctx.fillRect(0, 0, w, h);

            ctx.strokeStyle = 'rgba(233, 242, 223, 0.12)';
            ctx.lineWidth = 1;
            for (let x = 44; x < w - 16; x += 50) {
                ctx.beginPath(); ctx.moveTo(x, 16); ctx.lineTo(x, h - 26); ctx.stroke();
            }
            for (let y = 20; y < h - 26; y += 34) {
                ctx.beginPath(); ctx.moveTo(44, y); ctx.lineTo(w - 16, y); ctx.stroke();
            }

            ctx.strokeStyle = '#E9F2DF';
            ctx.lineWidth = 1.6;
            ctx.beginPath();
            ctx.moveTo(44, 16); ctx.lineTo(44, h - 26); ctx.lineTo(w - 16, h - 26);
            ctx.stroke();

            if (this.engineType === 'solar_pv_3d') {
                const voc = Math.max(0, this.state.voc || 0);
                const isc = Math.max(0, this.state.isc || 0);
                const vmp = this.state.vmp || 0;
                const imp = this.state.imp || 0;

                if (isc > 0.05 && voc > 1) {
                    ctx.strokeStyle = '#38bdf8';
                    ctx.lineWidth = 2.4;
                    ctx.beginPath();
                    for (let i = 0; i <= 50; i++) {
                        const r = i / 50;
                        const v = r * voc;
                        const cur = isc * (1 - Math.pow(r, 4.5));
                        const px = 44 + (v / 45) * (w - 70);
                        const py = (h - 26) - (Math.max(0, cur) / 11) * (h - 50);
                        i === 0 ? ctx.moveTo(px, py) : ctx.lineTo(px, py);
                    }
                    ctx.stroke();

                    ctx.strokeStyle = '#FED13A';
                    ctx.lineWidth = 2.4;
                    ctx.beginPath();
                    for (let i = 0; i <= 50; i++) {
                        const r = i / 50;
                        const v = r * voc;
                        const cur = isc * (1 - Math.pow(r, 4.5));
                        const pwr = v * Math.max(0, cur);
                        const px = 44 + (v / 45) * (w - 70);
                        const py = (h - 26) - (pwr / 360) * (h - 50);
                        i === 0 ? ctx.moveTo(px, py) : ctx.lineTo(px, py);
                    }
                    ctx.stroke();

                    const mx = 44 + (vmp / 45) * (w - 70);
                    const my = (h - 26) - ((vmp * imp) / 360) * (h - 50);
                    ctx.fillStyle = '#FED13A';
                    ctx.beginPath(); ctx.arc(mx, my, 5, 0, Math.PI * 2); ctx.fill();
                    ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                    ctx.fillText('MPP ' + Math.round(vmp * imp) + 'W', Math.min(w - 90, mx + 8), Math.max(28, my - 6));
                }
                ctx.fillStyle = '#38bdf8'; ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                ctx.fillText('Kurva I-V (Arus)', 54, 28);
                ctx.fillStyle = '#FED13A'; ctx.fillText('Kurva P-V (Daya)', 165, 28);
            } else {
                ctx.strokeStyle = '#38bdf8'; ctx.lineWidth = 2.4; ctx.beginPath();
                for (let s = 0; s <= 100; s += 2) {
                    const cc = s < 80 ? 18 : 18 * Math.exp(-(s - 80) / 8);
                    const px = 44 + (s / 100) * (w - 70);
                    const py = (h - 26) - (cc / 24) * (h - 50);
                    s === 0 ? ctx.moveTo(px, py) : ctx.lineTo(px, py);
                }
                ctx.stroke();

                ctx.strokeStyle = '#FED13A'; ctx.lineWidth = 2.4; ctx.beginPath();
                for (let s = 0; s <= 100; s += 2) {
                    const cv = s < 80 ? 12.2 + (s / 80) * 2.2 : 14.4;
                    const px = 44 + (s / 100) * (w - 70);
                    const py = (h - 26) - ((cv - 10) / 6) * (h - 50);
                    s === 0 ? ctx.moveTo(px, py) : ctx.lineTo(px, py);
                }
                ctx.stroke();

                const socNow = Math.max(0, Math.min(100, this.state.soc || 50));
                const mx = 44 + (socNow / 100) * (w - 70);
                ctx.strokeStyle = '#4ade80'; ctx.setLineDash([4, 3]);
                ctx.beginPath(); ctx.moveTo(mx, 18); ctx.lineTo(mx, h - 26); ctx.stroke();
                ctx.setLineDash([]);
                ctx.fillStyle = '#4ade80'; ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                ctx.fillText('SoC ' + Math.round(socNow) + '%', Math.min(w - 74, mx + 6), 44);
                ctx.fillStyle = '#38bdf8'; ctx.fillText('Arus Bulk (CC)', 54, 28);
                ctx.fillStyle = '#FED13A'; ctx.fillText('Tegangan Absorption (CV)', 155, 28);
            }
        }

        dispose() {
            if (this.rafId) cancelAnimationFrame(this.rafId);
            this.rafId = null;
            if (this.controls) { this.controls.dispose(); this.controls = null; }
            if (this.renderer) { this.renderer.dispose(); this.renderer = null; }
        }
    }

    window.NyakolaStudio = new NyakolaStudio3D();
})();
