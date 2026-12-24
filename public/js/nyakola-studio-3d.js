(function () {
    'use strict';

    // Safe recursive-descent mathematical expression evaluator (no eval / Function)
    class SafeMathEvaluator {
        constructor(vars = {}) {
            this.vars = vars;
        }

        eval(expr, vars = {}) {
            this.vars = vars;
            this.str = String(expr || '0');
            this.pos = 0;
            const val = this.parseExpression();
            return Number.isFinite(val) ? val : 0;
        }

        skipSpaces() {
            while (this.pos < this.str.length && /\s/.test(this.str[this.pos])) {
                this.pos++;
            }
        }

        parseExpression() {
            let left = this.parseTerm();
            while (true) {
                this.skipSpaces();
                const ch = this.str[this.pos];
                if (ch === '+') {
                    this.pos++;
                    left += this.parseTerm();
                } else if (ch === '-') {
                    this.pos++;
                    left -= this.parseTerm();
                } else {
                    break;
                }
            }
            return left;
        }

        parseTerm() {
            let left = this.parsePower();
            while (true) {
                this.skipSpaces();
                const ch = this.str[this.pos];
                if (ch === '*') {
                    this.pos++;
                    left *= this.parsePower();
                } else if (ch === '/') {
                    this.pos++;
                    const divisor = this.parsePower();
                    left = Math.abs(divisor) < 1e-9 ? 0 : left / divisor;
                } else {
                    break;
                }
            }
            return left;
        }

        parsePower() {
            const base = this.parseUnary();
            this.skipSpaces();
            if (this.str[this.pos] === '^') {
                this.pos++;
                const exp = this.parsePower();
                return Math.pow(base, exp);
            }
            return base;
        }

        parseUnary() {
            this.skipSpaces();
            if (this.str[this.pos] === '-') {
                this.pos++;
                return -this.parseUnary();
            }
            if (this.str[this.pos] === '+') {
                this.pos++;
                return this.parseUnary();
            }
            return this.parsePrimary();
        }

        parsePrimary() {
            this.skipSpaces();
            if (this.str[this.pos] === '(') {
                this.pos++;
                const val = this.parseExpression();
                this.skipSpaces();
                if (this.str[this.pos] === ')') {
                    this.pos++;
                }
                return val;
            }

            const rest = this.str.slice(this.pos);
            const numMatch = rest.match(/^\d+(\.\d+)?/);
            if (numMatch) {
                this.pos += numMatch[0].length;
                return parseFloat(numMatch[0]);
            }

            const idMatch = rest.match(/^[A-Za-z_][A-Za-z0-9_]*/);
            if (idMatch) {
                const name = idMatch[0];
                this.pos += name.length;
                this.skipSpaces();
                if (this.str[this.pos] === '(') {
                    this.pos++;
                    const args = [];
                    this.skipSpaces();
                    if (this.str[this.pos] !== ')') {
                        args.push(this.parseExpression());
                        while (true) {
                            this.skipSpaces();
                            if (this.str[this.pos] === ',') {
                                this.pos++;
                                args.push(this.parseExpression());
                            } else {
                                break;
                            }
                        }
                    }
                    this.skipSpaces();
                    if (this.str[this.pos] === ')') {
                        this.pos++;
                    }
                    return this.callFunc(name, args);
                }
                return Object.prototype.hasOwnProperty.call(this.vars, name)
                    ? Number(this.vars[name])
                    : 0;
            }

            return 0;
        }

        callFunc(name, args) {
            const a = args[0] ?? 0;
            const b = args[1] ?? 0;
            switch (name) {
                case 'max': return Math.max(...args);
                case 'min': return Math.min(...args);
                case 'abs': return Math.abs(a);
                case 'sqrt': return Math.sqrt(Math.max(0, a));
                case 'cos': return Math.cos(a);
                case 'sin': return Math.sin(a);
                case 'pow': return Math.pow(a, b);
                case 'round': return Math.round(a);
                default: return 0;
            }
        }
    }

    window.NyakolaSafeMath = new SafeMathEvaluator();

    class NyakolaStudio3DEngine {
        constructor() {
            this.container = null;
            this.scene = null;
            this.camera = null;
            this.renderer = null;
            this.controls = null;
            this.engineType = 'solar_pv_3d';
            this.state = {};
            this.inspectables = {};
            this.raycastTargets = [];
            this.hoveredKey = null;
            this.selectedKey = null;
            this.onInspectCb = null;
            this.onAnchorsCb = null;
            this.animFrameId = null;
            this.clock = null;
            this.electrons = [];
            this.photons = [];
            this.envTrees = [];
            this.selectionRing = null;
            this.camAnim = null;
            this.pointerDownPos = { x: 0, y: 0 };
            this.lastAnchorPush = 0;
            this.resizeObserver = null;
            this.boundHandlers = {};

            // Shared references for live telemetry textures & anims
            this.solarRefs = {};
            this.batteryRefs = {};
        }

        init(containerId, engineType, initialState, onInspectCb, onAnchorsCb) {
            this.dispose();

            this.container = document.getElementById(containerId);
            if (!this.container || typeof THREE === 'undefined') {
                return false;
            }

            this.engineType = engineType || 'solar_pv_3d';
            this.state = { ...(initialState || {}) };
            this.onInspectCb = typeof onInspectCb === 'function' ? onInspectCb : null;
            this.onAnchorsCb = typeof onAnchorsCb === 'function' ? onAnchorsCb : null;
            this.inspectables = {};
            this.raycastTargets = [];
            this.electrons = [];
            this.photons = [];
            this.envTrees = [];
            this.hoveredKey = null;
            this.selectedKey = null;
            this.clock = new THREE.Clock();

            const width = Math.max(320, this.container.clientWidth || 800);
            const height = Math.max(320, this.container.clientHeight || 600);

            this.scene = new THREE.Scene();
            const isNight = this.engineType === 'battery_ess_3d' && this.state.timeMode === 'malam';
            const bgColor = isNight ? 0x102030 : 0xf3ede0;
            this.scene.background = new THREE.Color(bgColor);
            this.scene.fog = new THREE.FogExp2(bgColor, 0.016);

            this.camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 120);
            this.camera.position.set(10.5, 7.2, 11.2);

            try {
                this.renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
            } catch (err) {
                this.container.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;padding:24px;text-align:center;color:#123F30;font-size:13px;font-weight:600;">Browser tidak mendukung akselerasi WebGL 3D. Kamu tetap dapat menggunakan panel kendali dan kurva live di sebelah kanan.</div>';
                return false;
            }
            this.renderer.setSize(width, height);
            this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
            this.renderer.shadowMap.enabled = true;
            this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
            this.renderer.outputColorSpace = THREE.SRGBColorSpace;
            this.container.innerHTML = '';
            this.container.appendChild(this.renderer.domElement);

            // Reusable scratch objects (zero per-frame / per-pointermove allocations)
            this._mouse = new THREE.Vector2();
            this._raycaster = new THREE.Raycaster();
            this._camOffset = new THREE.Vector3();
            this._anchorVec = new THREE.Vector3();
            this._projVec = new THREE.Vector3();
            this._defaultSunPos = new THREE.Vector3(0, 6, 0);
            this._lastPinSig = '';
            this._lastLcdUpdateAt = 0;
            this._pausedByVisibility = document.hidden;

            this.controls = {
                target: new THREE.Vector3(0.3, 1.35, 0),
                spherical: new THREE.Spherical(),
                targetSpherical: new THREE.Spherical(),
                isDragging: false,
                lastPos: { x: 0, y: 0 },
                minDistance: 5,
                maxDistance: 24,
                minPhi: 0.18,
                maxPhi: Math.PI / 2.08,
                syncFromCamera: () => {
                    this._camOffset.copy(this.camera.position).sub(this.controls.target);
                    this.controls.spherical.setFromVector3(this._camOffset);
                    this.controls.targetSpherical.copy(this.controls.spherical);
                },
                update: (dt = 0.016) => {
                    const c = this.controls;
                    const factor = 1 - Math.exp(-9.5 * dt);
                    c.spherical.radius += (c.targetSpherical.radius - c.spherical.radius) * factor;
                    c.spherical.phi += (c.targetSpherical.phi - c.spherical.phi) * factor;
                    c.spherical.theta += (c.targetSpherical.theta - c.spherical.theta) * factor;
                    this._camOffset.setFromSpherical(c.spherical);
                    this.camera.position.copy(c.target).add(this._camOffset);
                    this.camera.lookAt(c.target);
                },
            };
            this.camera.lookAt(this.controls.target);
            this.controls.syncFromCamera();

            this.setupLights();
            this.buildWarmTopographyStage();
            this.buildSelectionRing();

            if (this.engineType === 'battery_ess_3d') {
                this.buildBatteryEssScene();
            } else {
                this.buildSolarPvScene();
            }

            this.bindPointerAndResizeEvents();
            this.updateState(this.state);
            this.setCameraPreset('isometrik');
            this.animate();
            return true;
        }

        setupLights() {
            this.hemiLight = new THREE.HemisphereLight(0xfffaf0, 0xcbd5c0, 0.92);
            this.scene.add(this.hemiLight);

            this.dirLight = new THREE.DirectionalLight(0xfff3d6, 1.35);
            this.dirLight.position.set(8, 12, 6);
            this.dirLight.castShadow = true;
            this.dirLight.shadow.mapSize.width = 1024;
            this.dirLight.shadow.mapSize.height = 1024;
            this.dirLight.shadow.camera.near = 1;
            this.dirLight.shadow.camera.far = 36;
            const d = 10;
            this.dirLight.shadow.camera.left = -d;
            this.dirLight.shadow.camera.right = d;
            this.dirLight.shadow.camera.top = d;
            this.dirLight.shadow.camera.bottom = -d;
            this.dirLight.shadow.bias = -0.0005;
            this.scene.add(this.dirLight);

            this.fillLight = new THREE.DirectionalLight(0xd9f0f4, 0.38);
            this.fillLight.position.set(-8, 5, -6);
            this.scene.add(this.fillLight);
        }

        buildWarmTopographyStage() {
            // Warm cream architectural plinth & stylized topographic rings (Backcountry-101 feel)
            const groundGeo = new THREE.CylinderGeometry(16, 16, 0.2, 64);
            const groundMat = new THREE.MeshStandardMaterial({
                color: 0xeae3cf,
                roughness: 0.95,
                metalness: 0.02,
            });
            this.groundMesh = new THREE.Mesh(groundGeo, groundMat);
            this.groundMesh.position.y = -0.1;
            this.groundMesh.receiveShadow = true;
            this.scene.add(this.groundMesh);

            // Topographic contour rings around workbench
            const ringRadii = [3.6, 5.4, 7.3, 9.6, 12.4];
            this.topoRings = [];
            ringRadii.forEach((r, idx) => {
                const ringGeo = new THREE.RingGeometry(r, r + 0.045, 72);
                const ringMat = new THREE.MeshBasicMaterial({
                    color: idx % 2 === 0 ? 0xcfc5ad : 0xd9d0bc,
                    side: THREE.DoubleSide,
                    transparent: true,
                    opacity: 0.65,
                });
                const ring = new THREE.Mesh(ringGeo, ringMat);
                ring.rotation.x = -Math.PI / 2;
                ring.position.y = 0.01 + idx * 0.002;
                this.scene.add(ring);
                this.topoRings.push(ring);
            });

            // Soft low-poly Nusantara pines around edge of diorama
            const treePositions = [
                [-7.8, -5.2, 0.85], [-8.8, -3.5, 0.65], [-6.6, -6.7, 1.0],
                [7.4, -6.2, 0.95], [8.8, -4.4, 0.72], [6.1, -7.4, 0.7],
                [-8.3, 4.9, 0.78], [8.5, 5.3, 0.82],
            ];
            const trunkMat = new THREE.MeshStandardMaterial({ color: 0x7c5838, roughness: 0.9 });
            const leafMat = new THREE.MeshStandardMaterial({ color: 0x628b69, roughness: 0.85 });

            treePositions.forEach(([tx, tz, scale]) => {
                const tree = new THREE.Group();
                const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.16, 0.65, 6), trunkMat);
                trunk.position.y = 0.32;
                trunk.castShadow = true;
                tree.add(trunk);

                const cone1 = new THREE.Mesh(new THREE.ConeGeometry(0.55, 1.0, 6), leafMat);
                cone1.position.y = 0.95;
                cone1.castShadow = true;
                tree.add(cone1);

                const cone2 = new THREE.Mesh(new THREE.ConeGeometry(0.42, 0.85, 6), leafMat);
                cone2.position.y = 1.48;
                cone2.castShadow = true;
                tree.add(cone2);

                tree.position.set(tx, 0, tz);
                tree.scale.setScalar(scale);
                this.scene.add(tree);
                this.envTrees.push(tree);
            });
        }

        buildSelectionRing() {
            const geo = new THREE.RingGeometry(0.65, 0.78, 40);
            const mat = new THREE.MeshBasicMaterial({
                color: 0xe66858,
                side: THREE.DoubleSide,
                transparent: true,
                opacity: 0.9,
            });
            this.selectionRing = new THREE.Mesh(geo, mat);
            this.selectionRing.rotation.x = -Math.PI / 2;
            this.selectionRing.visible = false;
            this.scene.add(this.selectionRing);
        }

        registerInspectable(key, meta, group, anchorLocalVec) {
            const meshes = [];
            group.traverse((obj) => {
                if (obj.isMesh) {
                    obj.userData.inspectKey = key;
                    if (obj.material && typeof obj.material.clone === 'function') {
                        obj.material = obj.material.clone();
                    }
                    obj.userData.baseEmissive = obj.material && obj.material.emissive
                        ? obj.material.emissive.getHex()
                        : 0x000000;
                    obj.userData.baseEmissiveIntensity = obj.material && obj.material.emissiveIntensity !== undefined
                        ? obj.material.emissiveIntensity
                        : 0;
                    meshes.push(obj);
                    this.raycastTargets.push(obj);
                }
            });

            this.inspectables[key] = {
                key,
                title: meta.title,
                shortLabel: meta.shortLabel || meta.title,
                badge: meta.badge || 'KOMPONEN 3D',
                categoryColor: meta.categoryColor || '#134035',
                spec: meta.spec || '',
                desc: meta.desc || '',
                camPos: meta.camPos || [7.5, 5.5, 7.5],
                camTarget: meta.camTarget || [0, 1.3, 0],
                group,
                anchorLocal: anchorLocalVec || new THREE.Vector3(0, 0.6, 0),
                meshes,
            };
        }

        createPvCellTexture() {
            const canvas = document.createElement('canvas');
            canvas.width = 512;
            canvas.height = 384;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#0e2d4a';
            ctx.fillRect(0, 0, 512, 384);

            const cols = 8;
            const rows = 5;
            const cellW = 512 / cols;
            const cellH = 384 / rows;

            for (let c = 0; c < cols; c++) {
                for (let r = 0; r < rows; r++) {
                    const grad = ctx.createLinearGradient(c * cellW, r * cellH, (c + 1) * cellW, (r + 1) * cellH);
                    grad.addColorStop(0, '#133a5e');
                    grad.addColorStop(1, '#1d4f7a');
                    ctx.fillStyle = grad;
                    ctx.fillRect(c * cellW + 3, r * cellH + 3, cellW - 6, cellH - 6);

                    // Busbars
                    ctx.fillStyle = 'rgba(215, 232, 245, 0.45)';
                    ctx.fillRect(c * cellW + cellW * 0.3, r * cellH + 4, 2, cellH - 8);
                    ctx.fillRect(c * cellW + cellW * 0.7, r * cellH + 4, 2, cellH - 8);
                }
            }

            const tex = new THREE.CanvasTexture(canvas);
            tex.colorSpace = THREE.SRGBColorSpace;
            return tex;
        }

        createTelemetryCanvasTexture(width = 256, height = 160) {
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            const tex = new THREE.CanvasTexture(canvas);
            tex.colorSpace = THREE.SRGBColorSpace;
            return { canvas, ctx, tex };
        }

        createTubeLine(points, colorHex, radius = 0.055) {
            const curve = new THREE.CatmullRomCurve3(points.map((p) => new THREE.Vector3(p[0], p[1], p[2])));
            const geo = new THREE.TubeGeometry(curve, 36, radius, 10, false);
            const mat = new THREE.MeshStandardMaterial({ color: colorHex, roughness: 0.45, metalness: 0.15 });
            const mesh = new THREE.Mesh(geo, mat);
            mesh.castShadow = true;
            return { mesh, curve };
        }

        spawnElectronBeads(curve, count, colorHex, reverse = false) {
            const geo = new THREE.SphereGeometry(0.085, 10, 10);
            const mat = new THREE.MeshBasicMaterial({ color: colorHex });
            for (let i = 0; i < count; i++) {
                const mesh = new THREE.Mesh(geo, mat);
                this.scene.add(mesh);
                this.electrons.push({
                    mesh,
                    curve,
                    t: i / count,
                    reverse,
                });
            }
        }

        // =========================================================================
        // 1. MODUL EBT-01: SOLAR PV BENCHMARK STUDIO
        // =========================================================================
        buildSolarPvScene() {
            // 1. Sun & Photon Emitter
            const sunGroup = new THREE.Group();
            sunGroup.position.set(2.5, 6.2, -1.8);
            const sunCore = new THREE.Mesh(
                new THREE.SphereGeometry(0.68, 24, 24),
                new THREE.MeshBasicMaterial({ color: 0xffd154 })
            );
            sunGroup.add(sunCore);

            const sunHalo = new THREE.Mesh(
                new THREE.RingGeometry(0.82, 1.02, 32),
                new THREE.MeshBasicMaterial({ color: 0xffb703, side: THREE.DoubleSide, transparent: true, opacity: 0.45 })
            );
            sunGroup.add(sunHalo);
            this.scene.add(sunGroup);
            this.solarRefs.sunGroup = sunGroup;
            this.solarRefs.sunHalo = sunHalo;

            // Photon droplets traveling from sun toward panel pivot
            const photonGeo = new THREE.SphereGeometry(0.08, 8, 8);
            const photonMat = new THREE.MeshBasicMaterial({ color: 0xffdb6e, transparent: true, opacity: 0.9 });
            for (let i = 0; i < 12; i++) {
                const pMesh = new THREE.Mesh(photonGeo, photonMat.clone());
                pMesh.position.set((Math.random() - 0.5) * 2.2, 2 + Math.random() * 3.5, (Math.random() - 0.5) * 1.8);
                this.scene.add(pMesh);
                this.photons.push({
                    mesh: pMesh,
                    progress: i / 12,
                    offsetX: (Math.random() - 0.5) * 1.9,
                    offsetZ: (Math.random() - 0.5) * 1.2,
                });
            }

            this.registerInspectable('sun', {
                title: 'Matahari & Foton Radiasi (G)',
                shortLabel: 'FOTON (G)',
                badge: 'SUMBER RADIASI',
                categoryColor: '#d97706',
                spec: 'Spektrum AM1.5 | Puncak 1.000 W/m²',
                desc: 'Mengirimkan paket energi foton menuju permukaan silikon. Makin tegak sudut datang sinar matahari (cos θ ≈ 1), makin tinggi iradiasi efektif yang ditangkap.',
                camPos: [5.5, 7.0, 7.5],
                camTarget: [0, 3.6, 0],
            }, sunGroup, new THREE.Vector3(0, 0.95, 0));

            // 2. Solar Array Pivot Assembly (Frame + Panel Surface + Junction Box)
            const tiltPivot = new THREE.Group();
            tiltPivot.position.set(-1.5, 2.05, 0);
            this.scene.add(tiltPivot);
            this.solarRefs.tiltPivot = tiltPivot;

            // 2A. PV Silicon Cell Surface
            const pvSurfaceGroup = new THREE.Group();
            const cellTex = this.createPvCellTexture();
            const pvGeo = new THREE.BoxGeometry(3.4, 0.09, 2.4);
            const pvMat = new THREE.MeshStandardMaterial({
                map: cellTex,
                roughness: 0.25,
                metalness: 0.35,
            });
            const pvMesh = new THREE.Mesh(pvGeo, pvMat);
            pvMesh.castShadow = true;
            pvMesh.receiveShadow = true;
            pvSurfaceGroup.add(pvMesh);

            // Thermal stress glow overlay sheet
            const heatGeo = new THREE.PlaneGeometry(3.34, 2.34);
            const heatMat = new THREE.MeshBasicMaterial({
                color: 0xff4d4d,
                transparent: true,
                opacity: 0.0,
                depthWrite: false,
            });
            const heatOverlay = new THREE.Mesh(heatGeo, heatMat);
            heatOverlay.rotation.x = -Math.PI / 2;
            heatOverlay.position.y = 0.052;
            pvSurfaceGroup.add(heatOverlay);
            this.solarRefs.heatOverlay = heatOverlay;

            tiltPivot.add(pvSurfaceGroup);

            this.registerInspectable('pv_surface', {
                title: 'Sel Surya Silikon P-N Junction',
                shortLabel: 'SEL P-N',
                badge: 'KONVERSI PV',
                categoryColor: '#0284c7',
                spec: 'Monokristalin | Koef. Suhu -0.45%/°C',
                desc: 'Mengubah energi foton menjadi arus listrik searah (Isc proporsional dengan G). Namun kenaikan suhu sel di atas 25°C menaikkan rekombinasi pembawa muatan sehingga Voc dan efisiensi menurun.',
                camPos: [-0.8, 4.9, 5.2],
                camTarget: [-1.5, 2.1, 0],
            }, pvSurfaceGroup, new THREE.Vector3(0, 0.45, 0));

            // 2B. Aluminium Frame & Tilting Pedestal Rack
            const rackGroup = new THREE.Group();
            const metalMat = new THREE.MeshStandardMaterial({ color: 0xb8c0c8, roughness: 0.38, metalness: 0.72 });
            const edgeFB = new THREE.BoxGeometry(3.56, 0.14, 0.08);
            const frontBar = new THREE.Mesh(edgeFB, metalMat);
            frontBar.position.set(0, 0, 1.24);
            const backBar = new THREE.Mesh(edgeFB, metalMat);
            backBar.position.set(0, 0, -1.24);
            const edgeLR = new THREE.BoxGeometry(0.08, 0.14, 2.56);
            const leftBar = new THREE.Mesh(edgeLR, metalMat);
            leftBar.position.set(-1.74, 0, 0);
            const rightBar = new THREE.Mesh(edgeLR, metalMat);
            rightBar.position.set(1.74, 0, 0);
            rackGroup.add(frontBar, backBar, leftBar, rightBar);
            tiltPivot.add(rackGroup);

            // Static support pillar below pivot
            const baseStandGroup = new THREE.Group();
            baseStandGroup.position.set(-1.5, 0, 0);
            const post = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.18, 2.05, 16), metalMat);
            post.position.y = 1.02;
            post.castShadow = true;
            const plinth = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.16, 1.4), new THREE.MeshStandardMaterial({ color: 0x6b7280, roughness: 0.85 }));
            plinth.position.y = 0.08;
            plinth.receiveShadow = true;
            baseStandGroup.add(post, plinth);
            this.scene.add(baseStandGroup);

            this.registerInspectable('frame_rack', {
                title: 'Rangka Tilt & Celah Ventilasi Udara',
                shortLabel: 'RANGKA TILT',
                badge: 'STRUKTUR & TERMAL',
                categoryColor: '#475569',
                spec: 'Aluminium Anodized | Kemiringan 0°–60°',
                desc: 'Menyangga sudut tilt panel surya agar sejajar optimal dengan lintasan matahari Nusantara (~10°–15°), sekaligus memberi ruang konveksi udara di kolong panel untuk melepas panas.',
                camPos: [-4.8, 3.3, 4.4],
                camTarget: [-1.5, 1.3, 0],
            }, baseStandGroup, new THREE.Vector3(-0.9, 1.2, 0.7));

            // 2C. Junction Box & Bypass Diode mounted under panel
            const jboxGroup = new THREE.Group();
            jboxGroup.position.set(0, -0.14, -0.65);
            const jboxMesh = new THREE.Mesh(
                new THREE.BoxGeometry(0.65, 0.16, 0.42),
                new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.5 })
            );
            const diodeLed = new THREE.Mesh(
                new THREE.SphereGeometry(0.065, 12, 12),
                new THREE.MeshBasicMaterial({ color: 0x22c55e })
            );
            diodeLed.position.set(0.22, -0.02, 0.14);
            jboxGroup.add(jboxMesh, diodeLed);
            tiltPivot.add(jboxGroup);
            this.solarRefs.diodeLed = diodeLed;

            this.registerInspectable('junction_box', {
                title: 'Junction Box & Dioda Bypass',
                shortLabel: 'DIODA BYPASS',
                badge: 'PROTEKSI HOTSPOT',
                categoryColor: '#dc2626',
                spec: 'Rating IP67 | Dioda Schottky Paralel',
                desc: 'Menghubungkan string sel surya ke kabel keluaran serta mengalihkan arus melalui jalur bypass ketika sebagian sel tertutup bayangan atau kotoran (mencegah hotspot merusak modul).',
                camPos: [-3.8, 2.2, -3.9],
                camTarget: [-1.5, 1.7, -0.4],
            }, jboxGroup, new THREE.Vector3(0, -0.2, -0.35));

            // 3. DC Conduit Cables + Moving Electron Beads
            const cablesGroup = new THREE.Group();
            const posPath = [
                [-1.35, 1.8, -0.4], [-1.35, 0.16, -0.2], [0.4, 0.16, -0.2], [1.6, 0.45, 0.25], [1.85, 0.95, 0.3],
            ];
            const negPath = [
                [-1.65, 1.8, -0.4], [-1.65, 0.12, 0.12], [0.4, 0.12, 0.12], [1.5, 0.35, 0.45], [1.75, 0.95, 0.45],
            ];
            const loadPath = [
                [2.6, 0.85, 0.2], [3.5, 0.16, 0.2], [4.45, 0.16, -0.2], [4.65, 0.75, -0.2],
            ];
            const cablePos = this.createTubeLine(posPath, 0xd9483b, 0.048);
            const cableNeg = this.createTubeLine(negPath, 0x1d4ed8, 0.048);
            const cableLoad = this.createTubeLine(loadPath, 0x0f766e, 0.052);
            cablesGroup.add(cablePos.mesh, cableNeg.mesh, cableLoad.mesh);
            this.scene.add(cablesGroup);

            this.spawnElectronBeads(cablePos.curve, 8, 0xffd166);
            this.spawnElectronBeads(cableLoad.curve, 6, 0x38bdf8);

            this.registerInspectable('cables_dc', {
                title: 'Kabel Surya DC & Aliran Elektron',
                shortLabel: 'KABEL DC',
                badge: 'TRANSMISI ARUS',
                categoryColor: '#e66858',
                spec: 'Kabel PV 4mm² Tahan UV (+/-)',
                desc: 'Menyalurkan arus listrik searah (DC) dari modul PV menuju kontroler MPPT. Kecepatan butiran elektron memvisualisasikan besar daya sesaat yang mengalir.',
                camPos: [0.3, 3.0, 4.6],
                camTarget: [0.2, 0.4, 0.2],
            }, cablesGroup, new THREE.Vector3(0.2, 0.35, 0.15));

            // 4. MPPT Controller & Inverter Cabinet with Live Canvas Screen
            const mpptGroup = new THREE.Group();
            mpptGroup.position.set(2.15, 0, 0.25);

            const cabinetBase = new THREE.Mesh(
                new THREE.BoxGeometry(1.15, 1.45, 0.85),
                new THREE.MeshStandardMaterial({ color: 0x134035, roughness: 0.42, metalness: 0.18 })
            );
            cabinetBase.position.y = 0.725;
            cabinetBase.castShadow = true;
            cabinetBase.receiveShadow = true;
            mpptGroup.add(cabinetBase);

            const lcdTexObj = this.createTelemetryCanvasTexture(256, 160);
            this.solarRefs.lcd = lcdTexObj;
            const lcdPlane = new THREE.Mesh(
                new THREE.PlaneGeometry(0.86, 0.56),
                new THREE.MeshBasicMaterial({ map: lcdTexObj.tex })
            );
            lcdPlane.position.set(0, 1.02, 0.435);
            mpptGroup.add(lcdPlane);

            const dialRing = new THREE.Mesh(
                new THREE.CylinderGeometry(0.14, 0.14, 0.08, 16),
                new THREE.MeshStandardMaterial({ color: 0xf4b942, metalness: 0.5, roughness: 0.3 })
            );
            dialRing.rotation.x = Math.PI / 2;
            dialRing.position.set(0, 0.46, 0.43);
            mpptGroup.add(dialRing);

            this.scene.add(mpptGroup);

            this.registerInspectable('mppt_inverter', {
                title: 'Kontroler MPPT & Inverter DC-AC',
                shortLabel: 'PENGENDALI MPPT',
                badge: 'PELACAK DAYA PUNCAK',
                categoryColor: '#134035',
                spec: 'Efisiensi Konversi ~96% | Pelacak MPP',
                desc: 'Menjaga titik kerja tegangan panel tepat di Vmp agar perkalian V × I selalu maksimum (Pmax) meskipun iradiasi dan temperatur berubah-ubah.',
                camPos: [3.2, 2.7, 4.4],
                camTarget: [2.15, 0.8, 0.25],
            }, mpptGroup, new THREE.Vector3(0, 1.65, 0.15));

            // 5. Load: Village Agricultural Irrigation Pump House & Spinning Water Turbine
            const pumpGroup = new THREE.Group();
            pumpGroup.position.set(4.85, 0, -0.2);

            const tankMesh = new THREE.Mesh(
                new THREE.CylinderGeometry(0.75, 0.75, 1.15, 24),
                new THREE.MeshStandardMaterial({ color: 0x3b82f6, roughness: 0.35 })
            );
            tankMesh.position.set(0, 0.58, 0);
            tankMesh.castShadow = true;
            pumpGroup.add(tankMesh);

            const capMesh = new THREE.Mesh(
                new THREE.ConeGeometry(0.82, 0.38, 24),
                new THREE.MeshStandardMaterial({ color: 0xe66858, roughness: 0.6 })
            );
            capMesh.position.set(0, 1.32, 0);
            pumpGroup.add(capMesh);

            // Spinning impeller gauge on top of tank
            const rotorGroup = new THREE.Group();
            rotorGroup.position.set(0, 1.56, 0);
            const bladeGeo = new THREE.BoxGeometry(0.95, 0.06, 0.16);
            const bladeMat = new THREE.MeshStandardMaterial({ color: 0xf4b942 });
            const b1 = new THREE.Mesh(bladeGeo, bladeMat);
            const b2 = new THREE.Mesh(bladeGeo, bladeMat);
            b2.rotation.y = Math.PI / 2;
            rotorGroup.add(b1, b2);
            pumpGroup.add(rotorGroup);
            this.solarRefs.pumpRotor = rotorGroup;

            // Pipe discharge splash disk
            const poolMesh = new THREE.Mesh(
                new THREE.CylinderGeometry(0.95, 1.0, 0.14, 20),
                new THREE.MeshStandardMaterial({ color: 0x38bdf8, roughness: 0.25 })
            );
            poolMesh.position.set(0, 0.07, 1.1);
            pumpGroup.add(poolMesh);

            this.scene.add(pumpGroup);

            this.registerInspectable('pump_house', {
                title: 'Beban Nyata: Pompa Irigasi Mikro',
                shortLabel: 'POMPA AIR',
                badge: 'BEBAN DESA',
                categoryColor: '#0284c7',
                spec: 'Target Misi ≥ 185 W untuk Debit Penuh',
                desc: 'Pompa air pertanian membutuhkan daya mekanik stabil ≥ 185 W dari panel surya. Kecepatan putaran turbin di atas tandon langsung mencerminkan daya listrik nyata.',
                camPos: [7.4, 3.2, 4.2],
                camTarget: [4.85, 0.9, 0.1],
            }, pumpGroup, new THREE.Vector3(0, 1.85, 0));
        }

        // =========================================================================
        // 2. MODUL EBT-02: BATTERY ESS MICROGRID STUDIO
        // =========================================================================
        buildBatteryEssScene() {
            // 1. Rooftop PV Array Input
            const pvGroup = new THREE.Group();
            pvGroup.position.set(-4.3, 0, -0.3);

            const pole = new THREE.Mesh(
                new THREE.CylinderGeometry(0.12, 0.16, 1.9, 12),
                new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.6 })
            );
            pole.position.y = 0.95;
            pole.castShadow = true;

            const panel = new THREE.Mesh(
                new THREE.BoxGeometry(2.6, 0.08, 1.8),
                new THREE.MeshStandardMaterial({ map: this.createPvCellTexture(), roughness: 0.28 })
            );
            panel.position.y = 1.95;
            panel.rotation.x = 0.35;
            panel.castShadow = true;
            pvGroup.add(pole, panel);
            this.scene.add(pvGroup);
            this.batteryRefs.pvPanel = panel;

            this.registerInspectable('ess_sun_pv', {
                title: 'Array Panel Surya Atap (PV Input)',
                shortLabel: 'PANEL SURYA',
                badge: 'PEMBANGKIT SIANG',
                categoryColor: '#0284c7',
                spec: 'Keluaran Siang ~240 Wp',
                desc: 'Menyuplai energi utama saat mode Siang untuk sekaligus mengisi baterai LiFePO4 dan menghidupkan beban Posyandu. Pada mode Malam, keluaran PV turun menjadi 0 W.',
                camPos: [-6.4, 3.9, 4.2],
                camTarget: [-4.3, 1.4, -0.2],
            }, pvGroup, new THREE.Vector3(0, 2.3, 0));

            // 2. Solar Charge Controller (SCC: MPPT vs PWM)
            const sccGroup = new THREE.Group();
            sccGroup.position.set(-1.3, 0, 0.1);

            const sccPedestal = new THREE.Mesh(
                new THREE.BoxGeometry(1.3, 1.55, 0.72),
                new THREE.MeshStandardMaterial({ color: 0x134035, roughness: 0.45 })
            );
            sccPedestal.position.y = 0.78;
            sccPedestal.castShadow = true;
            sccGroup.add(sccPedestal);

            const lcdTexObj = this.createTelemetryCanvasTexture(256, 160);
            this.batteryRefs.lcd = lcdTexObj;
            const sccScreen = new THREE.Mesh(
                new THREE.PlaneGeometry(1.0, 0.65),
                new THREE.MeshBasicMaterial({ map: lcdTexObj.tex })
            );
            sccScreen.position.set(0, 1.05, 0.37);
            sccGroup.add(sccScreen);
            this.scene.add(sccGroup);

            this.registerInspectable('scc_controller', {
                title: 'Solar Charge Controller (MPPT vs PWM)',
                shortLabel: 'PENGENDALI SCC',
                badge: 'MANAJEMEN DAYA',
                categoryColor: '#134035',
                spec: 'Efisiensi MPPT 96% vs PWM ~74%',
                desc: 'Mengatur profil pengisian baterai (Bulk -> Absorption -> Float). MPPT mengonversi kelebihan tegangan panel menjadi arus ekstra sehingga baterai terisi jauh lebih cepat.',
                camPos: [-1.1, 2.8, 4.8],
                camTarget: [-1.3, 0.95, 0.1],
            }, sccGroup, new THREE.Vector3(0, 1.75, 0.1));

            // 3. Battery LiFePO4 Bank + Liquid Level Visualization
            const batGroup = new THREE.Group();
            batGroup.position.set(1.55, 0, -0.15);

            const chassis = new THREE.Mesh(
                new THREE.BoxGeometry(1.6, 1.65, 1.15),
                new THREE.MeshPhysicalMaterial({
                    color: 0xdbeafe,
                    transparent: true,
                    opacity: 0.36,
                    roughness: 0.15,
                    metalness: 0.1,
                })
            );
            chassis.position.y = 0.85;
            batGroup.add(chassis);

            const coreGeo = new THREE.BoxGeometry(1.32, 1.35, 0.9);
            coreGeo.translate(0, 0.675, 0);
            const coreMat = new THREE.MeshStandardMaterial({
                color: 0x22c55e,
                emissive: 0x16a34a,
                emissiveIntensity: 0.35,
                roughness: 0.3,
            });
            const liquidCore = new THREE.Mesh(coreGeo, coreMat);
            liquidCore.position.y = 0.16;
            batGroup.add(liquidCore);
            this.batteryRefs.liquidCore = liquidCore;

            const basePlate = new THREE.Mesh(
                new THREE.BoxGeometry(1.75, 0.14, 1.28),
                new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.7 })
            );
            basePlate.position.y = 0.07;
            basePlate.receiveShadow = true;
            batGroup.add(basePlate);
            this.scene.add(batGroup);

            this.registerInspectable('battery_bank', {
                title: 'Bank Baterai LiFePO4 48V 200Ah',
                shortLabel: 'BATERAI LiFePO4',
                badge: 'PENYIMPAN ENERGI',
                categoryColor: '#16a34a',
                spec: 'Kapasitas 9.6 kWh | Aman 20%–90% SoC',
                desc: 'Menyimpan energi kimia secara stabil dengan ribuan siklus. Pengosongan di bawah 20% SoC mempercepat degradasi, sementara pengisian >95% tanpa cutoff memicu overcharge.',
                camPos: [2.6, 3.0, 4.9],
                camTarget: [1.55, 0.9, -0.15],
            }, batGroup, new THREE.Vector3(-0.35, 1.35, -0.35));

            // 4. BMS & Copper Busbar Terminals
            const bmsGroup = new THREE.Group();
            bmsGroup.position.set(1.55, 1.68, -0.15);

            const bmsLid = new THREE.Mesh(
                new THREE.BoxGeometry(1.66, 0.18, 1.2),
                new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.45 })
            );
            const posTerm = new THREE.Mesh(
                new THREE.CylinderGeometry(0.11, 0.11, 0.18, 16),
                new THREE.MeshStandardMaterial({ color: 0xd97706, metalness: 0.85, roughness: 0.2 })
            );
            posTerm.position.set(-0.48, 0.16, 0.25);
            const negTerm = new THREE.Mesh(
                new THREE.CylinderGeometry(0.11, 0.11, 0.18, 16),
                new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.85, roughness: 0.2 })
            );
            negTerm.position.set(0.48, 0.16, 0.25);
            bmsGroup.add(bmsLid, posTerm, negTerm);
            this.scene.add(bmsGroup);

            this.registerInspectable('bms_terminals', {
                title: 'Battery Management System (BMS)',
                shortLabel: 'BMS & BUSBAR',
                badge: 'PROTEKSI SEL',
                categoryColor: '#d97706',
                spec: 'Balancing Aktif & Cutoff Over-Current',
                desc: 'Memantau tegangan tiap sel dan arus bersih I_net = I_PV - I_beban, serta memutus rangkaian jika terjadi overcharge atau pemadaman darurat (DoD berlebih).',
                camPos: [1.6, 4.0, 3.8],
                camTarget: [1.55, 1.75, -0.15],
            }, bmsGroup, new THREE.Vector3(0.45, 0.62, 0.45));

            // 5. Bidirectional Bus Cables
            const cableGroup = new THREE.Group();
            const pvToScc = this.createTubeLine([[-4.0, 1.2, -0.2], [-2.8, 0.18, 0.0], [-1.95, 0.65, 0.1]], 0x0284c7, 0.052);
            const sccToBat = this.createTubeLine([[-0.65, 0.8, 0.1], [0.25, 0.18, -0.1], [0.75, 1.2, -0.1]], 0xf59e0b, 0.055);
            const batToLoad = this.createTubeLine([[2.35, 1.0, -0.1], [3.3, 0.18, 0.1], [4.15, 0.7, 0.1]], 0x10b981, 0.055);
            cableGroup.add(pvToScc.mesh, sccToBat.mesh, batToLoad.mesh);
            this.scene.add(cableGroup);

            this.batteryRefs.pvElectrons = [];
            this.batteryRefs.batElectrons = [];
            this.batteryRefs.loadElectrons = [];

            const addChannelElectrons = (curve, arr, color) => {
                const geo = new THREE.SphereGeometry(0.085, 10, 10);
                const mat = new THREE.MeshBasicMaterial({ color });
                for (let i = 0; i < 6; i++) {
                    const m = new THREE.Mesh(geo, mat);
                    this.scene.add(m);
                    arr.push({ mesh: m, curve, t: i / 6 });
                }
            };
            addChannelElectrons(pvToScc.curve, this.batteryRefs.pvElectrons, 0x38bdf8);
            addChannelElectrons(sccToBat.curve, this.batteryRefs.batElectrons, 0xfbbf24);
            addChannelElectrons(batToLoad.curve, this.batteryRefs.loadElectrons, 0x34d399);

            this.registerInspectable('ess_cables', {
                title: 'Bus DC Dua Arah (Charge & Discharge)',
                shortLabel: 'BUS DC',
                badge: 'ALIRAN ENERGI',
                categoryColor: '#e66858',
                spec: 'Bus DC 48V | Arah Arus Dinamis',
                desc: 'Menghubungkan aliran listrik saat pengisian (siang hari dari PV -> Baterai) dan pelepasan daya (malam hari dari Baterai -> Posyandu).',
                camPos: [0.3, 3.2, 5.2],
                camTarget: [0.6, 0.5, 0.1],
            }, cableGroup, new THREE.Vector3(-0.3, 0.55, 0.05));

            // 6. Critical Village Load: Posyandu Nusantara
            const loadGroup = new THREE.Group();
            loadGroup.position.set(4.8, 0, 0.1);

            const wall = new THREE.Mesh(
                new THREE.BoxGeometry(1.75, 1.35, 1.45),
                new THREE.MeshStandardMaterial({ color: 0xfef3c7, roughness: 0.78 })
            );
            wall.position.y = 0.68;
            wall.castShadow = true;
            wall.receiveShadow = true;

            const roof = new THREE.Mesh(
                new THREE.ConeGeometry(1.42, 0.85, 4),
                new THREE.MeshStandardMaterial({ color: 0xe66858, roughness: 0.65 })
            );
            roof.rotation.y = Math.PI / 4;
            roof.position.y = 1.75;
            roof.castShadow = true;

            const windowMat = new THREE.MeshStandardMaterial({
                color: 0xffd166,
                emissive: 0xffb703,
                emissiveIntensity: 0.8,
            });
            const winFront = new THREE.Mesh(new THREE.PlaneGeometry(0.95, 0.48), windowMat);
            winFront.position.set(0, 0.78, 0.735);
            const crossBadge = new THREE.Mesh(
                new THREE.BoxGeometry(0.28, 0.28, 0.06),
                new THREE.MeshStandardMaterial({ color: 0xef4444 })
            );
            crossBadge.position.set(0, 1.22, 0.73);

            loadGroup.add(wall, roof, winFront, crossBadge);
            this.scene.add(loadGroup);
            this.batteryRefs.windowMat = windowMat;

            this.registerInspectable('posyandu_load', {
                title: 'Beban Kritis: Posyandu & Rantai Dingin Vaksin',
                shortLabel: 'POSYANDU',
                badge: 'BEBAN DESA',
                categoryColor: '#e11d48',
                spec: 'Kulkas Vaksin + Lampu Klinik (50–350 W)',
                desc: 'Fasilitas kesehatan desa bergantung penuh pada pasokan baterai di malam hari. Jika SoC turun di bawah 10%, lampu Posyandu padam (blackout).',
                camPos: [7.6, 3.3, 4.4],
                camTarget: [4.8, 0.9, 0.1],
            }, loadGroup, new THREE.Vector3(0, 2.25, 0));
        }

        // =========================================================================
        // POINTER INTERACTION (HOVER HIGHLIGHT + CLICK TO INSPECT)
        // =========================================================================
        bindPointerAndResizeEvents() {
            const dom = this.renderer.domElement;
            dom.style.touchAction = 'none';

            const getHitKey = (clientX, clientY) => {
                const rect = dom.getBoundingClientRect();
                if (!rect.width || !rect.height) return null;
                this._mouse.set(
                    ((clientX - rect.left) / rect.width) * 2 - 1,
                    -((clientY - rect.top) / rect.height) * 2 + 1
                );
                this._raycaster.setFromCamera(this._mouse, this.camera);
                const hits = this._raycaster.intersectObjects(this.raycastTargets, false);
                if (hits.length > 0) {
                    return hits[0].object.userData.inspectKey || null;
                }
                return null;
            };

            const onPointerMove = (e) => {
                if (this.controls && this.controls.isDragging) {
                    const dx = e.clientX - this.controls.lastPos.x;
                    const dy = e.clientY - this.controls.lastPos.y;
                    this.controls.lastPos = { x: e.clientX, y: e.clientY };
                    if (Math.hypot(e.clientX - this.pointerDownPos.x, e.clientY - this.pointerDownPos.y) > 4) {
                        this.camAnim = null;
                    }
                    this.controls.targetSpherical.theta -= dx * 0.0075;
                    this.controls.targetSpherical.phi = Math.max(
                        this.controls.minPhi,
                        Math.min(this.controls.maxPhi, this.controls.targetSpherical.phi - dy * 0.0075)
                    );
                    dom.style.cursor = 'grabbing';
                    return;
                }
                const key = getHitKey(e.clientX, e.clientY);
                if (key !== this.hoveredKey) {
                    this.setHoveredKey(key);
                }
                dom.style.cursor = key ? 'pointer' : 'grab';
            };

            const onPointerDown = (e) => {
                this.pointerDownPos = { x: e.clientX, y: e.clientY };
                if (this.controls) {
                    this.controls.isDragging = true;
                    this.controls.lastPos = { x: e.clientX, y: e.clientY };
                }
                if (!this.hoveredKey) {
                    dom.style.cursor = 'grabbing';
                }
            };

            const onPointerUp = (e) => {
                if (this.controls) {
                    this.controls.isDragging = false;
                }
                dom.style.cursor = this.hoveredKey ? 'pointer' : 'grab';
                const dx = e.clientX - this.pointerDownPos.x;
                const dy = e.clientY - this.pointerDownPos.y;
                if (Math.hypot(dx, dy) < 6) {
                    const key = getHitKey(e.clientX, e.clientY);
                    if (key) {
                        this.focusByKey(key);
                    }
                }
            };

            const onPointerCancel = () => {
                if (this.controls) {
                    this.controls.isDragging = false;
                }
                this.setHoveredKey(null);
                dom.style.cursor = 'grab';
            };

            const onWindowPointerUp = () => {
                if (this.controls && this.controls.isDragging) {
                    this.controls.isDragging = false;
                    dom.style.cursor = 'grab';
                }
            };

            const onPointerLeave = () => {
                if (this.controls) {
                    this.controls.isDragging = false;
                }
                if (this.hoveredKey) {
                    this.setHoveredKey(null);
                }
            };

            const onVisibilityChange = () => {
                this._pausedByVisibility = document.hidden;
                if (!document.hidden && this.clock) {
                    this.clock.getDelta();
                }
            };

            const onWheel = (e) => {
                if (!this.controls) {
                    return;
                }
                e.preventDefault();
                this.camAnim = null;
                this.controls.targetSpherical.radius = Math.max(
                    this.controls.minDistance,
                    Math.min(this.controls.maxDistance, this.controls.targetSpherical.radius + e.deltaY * 0.01)
                );
            };

            dom.addEventListener('pointermove', onPointerMove);
            dom.addEventListener('pointerdown', onPointerDown);
            dom.addEventListener('pointerup', onPointerUp);
            dom.addEventListener('pointercancel', onPointerCancel);
            dom.addEventListener('pointerleave', onPointerLeave);
            dom.addEventListener('wheel', onWheel, { passive: false });
            window.addEventListener('pointerup', onWindowPointerUp);
            document.addEventListener('visibilitychange', onVisibilityChange);

            this.boundHandlers = { dom, onPointerMove, onPointerDown, onPointerUp, onPointerCancel, onPointerLeave, onWheel, onWindowPointerUp, onVisibilityChange };

            this.resizeObserver = new ResizeObserver(() => this.handleResize());
            this.resizeObserver.observe(this.container);
        }

        handleResize() {
            if (!this.container || !this.renderer || !this.camera) {
                return;
            }
            const width = Math.max(320, this.container.clientWidth);
            const height = Math.max(320, this.container.clientHeight);
            this.camera.aspect = width / height;
            this.camera.updateProjectionMatrix();
            this.renderer.setSize(width, height);
            this.pushProjectedAnchors(true);
        }

        setHoveredKey(key) {
            this.hoveredKey = key;
            Object.values(this.inspectables).forEach((item) => {
                const isActive = item.key === key || item.key === this.selectedKey;
                item.meshes.forEach((m) => {
                    if (m.material && m.material.emissive) {
                        if (isActive) {
                            m.material.emissive.setHex(item.key === this.selectedKey ? 0xe66858 : 0xf4b942);
                            m.material.emissiveIntensity = item.key === this.selectedKey ? 0.38 : 0.25;
                        } else {
                            m.material.emissive.setHex(m.userData.baseEmissive || 0x000000);
                            m.material.emissiveIntensity = m.userData.baseEmissiveIntensity || 0;
                        }
                    }
                });
            });
        }

        focusByKey(key) {
            const item = this.inspectables[key];
            if (!item) {
                return;
            }
            this.selectedKey = key;
            this.setHoveredKey(this.hoveredKey);

            // Place pulsing selection ring around inspected component
            const worldPos = item.group.getWorldPosition(new THREE.Vector3());
            this.selectionRing.position.set(worldPos.x, 0.035, worldPos.z);
            this.selectionRing.visible = true;

            this.camAnim = {
                targetPos: new THREE.Vector3(...item.camPos),
                targetLook: new THREE.Vector3(...item.camTarget),
                progress: 0,
            };

            if (window.NyakolaAudio && typeof window.NyakolaAudio.playClick === 'function') {
                window.NyakolaAudio.playClick();
            }

            if (this.onInspectCb) {
                this.onInspectCb({
                    key: item.key,
                    title: item.title,
                    shortLabel: item.shortLabel,
                    badge: item.badge,
                    categoryColor: item.categoryColor,
                    spec: item.spec,
                    desc: item.desc,
                });
            }
        }

        clearInspection() {
            this.selectedKey = null;
            this.selectionRing.visible = false;
            this.setHoveredKey(this.hoveredKey);
        }

        setCameraPreset(preset) {
            const presets = {
                isometrik: { pos: [9.8, 6.6, 10.6], look: [0.3, 1.35, 0] },
                atas: { pos: [0.3, 14.2, 2.2], look: [0.3, 0.5, 0] },
                komponen: { pos: [-4.6, 3.6, 5.4], look: [-1.4, 1.7, 0] },
                sirkuit: { pos: [3.4, 3.2, 6.2], look: [1.8, 0.95, 0] },
            };
            const p = presets[preset] || presets.isometrik;
            this.camAnim = {
                targetPos: new THREE.Vector3(...p.pos),
                targetLook: new THREE.Vector3(...p.look),
                progress: 0,
            };
        }

        // =========================================================================
        // STATE UPDATE (PHYSICS -> VISUALS & LIVE LCD TEXTURES)
        // =========================================================================
        updateState(newState = {}) {
            this.state = { ...this.state, ...newState };
            if (!this.scene) {
                return;
            }

            if (this.engineType === 'battery_ess_3d') {
                const isNight = this.state.timeMode === 'malam';
                const targetBg = new THREE.Color(isNight ? 0x102030 : 0xf3ede0);
                this.scene.background.copy(targetBg);
                this.scene.fog.color.copy(targetBg);
                if (this.dirLight) {
                    this.dirLight.intensity = isNight ? 0.35 : 1.35;
                    this.hemiLight.intensity = isNight ? 0.42 : 0.92;
                }
                if (this.groundMesh) {
                    this.groundMesh.material.color.setHex(isNight ? 0x1e3448 : 0xeae3cf);
                }

                // Liquid battery level + semantic color
                const soc = Math.max(3, Math.min(100, this.state.soc ?? 50));
                if (this.batteryRefs.liquidCore) {
                    this.batteryRefs.liquidCore.scale.y = soc / 100;
                    const colorHex = soc <= 15 ? 0xef4444 : soc >= 94 ? 0xf59e0b : 0x22c55e;
                    this.batteryRefs.liquidCore.material.color.setHex(colorHex);
                    this.batteryRefs.liquidCore.material.emissive.setHex(colorHex);
                }

                // Posyandu window glow: critical dim-amber warning at soc <= 12 & high load, blackout at soc <= 10 at night
                if (this.batteryRefs.windowMat) {
                    const rawSoc = this.state.soc ?? 50;
                    const blackout = rawSoc <= 10 && isNight;
                    const blackoutRisk = rawSoc <= 15 && isNight && (this.state.activeLoads ?? 0) >= 240;
                    if (blackout) {
                        this.batteryRefs.windowMat.emissiveIntensity = 0.0;
                        this.batteryRefs.windowMat.color.setHex(0x1e293b);
                    } else if (blackoutRisk) {
                        this.batteryRefs.windowMat.emissiveIntensity = 0.45;
                        this.batteryRefs.windowMat.color.setHex(0xf87171);
                    } else {
                        this.batteryRefs.windowMat.emissiveIntensity = isNight ? 1.1 : 0.35;
                        this.batteryRefs.windowMat.color.setHex(0xffd166);
                    }
                }

                const nowLcd = performance.now();
                if (nowLcd - this._lastLcdUpdateAt > 65) {
                    this._lastLcdUpdateAt = nowLcd;
                    this.refreshBatteryLcd();
                }
            } else {
                const tiltRad = ((this.state.tiltAngle ?? 15) * Math.PI) / 180;
                if (this.solarRefs.tiltPivot) {
                    this.solarRefs.tiltPivot.rotation.z = -tiltRad * 0.65;
                }

                const sunHour = this.state.sunHour ?? 12;
                const dayNorm = (sunHour - 7) / 10;
                const angle = Math.PI * (0.15 + dayNorm * 0.7);
                if (this.solarRefs.sunGroup) {
                    this.solarRefs.sunGroup.position.set(
                        Math.cos(angle) * -5.2,
                        2.5 + Math.sin(angle) * 4.5,
                        -1.6
                    );
                }

                const temp = this.state.temperature ?? 25;
                if (this.solarRefs.heatOverlay) {
                    const heatRatio = Math.max(0, Math.min(1, (temp - 35) / 35));
                    this.solarRefs.heatOverlay.material.opacity = heatRatio * 0.42;
                }

                if (this.solarRefs.diodeLed) {
                    this.solarRefs.diodeLed.material.color.setHex(temp > 52 ? 0xf59e0b : 0x22c55e);
                }

                const nowLcd = performance.now();
                if (nowLcd - this._lastLcdUpdateAt > 65) {
                    this._lastLcdUpdateAt = nowLcd;
                    this.refreshSolarLcd();
                }
            }
        }

        refreshSolarLcd() {
            const lcd = this.solarRefs.lcd;
            if (!lcd) {
                return;
            }
            const { ctx, tex } = lcd;
            ctx.fillStyle = '#09241e';
            ctx.fillRect(0, 0, 256, 160);
            ctx.strokeStyle = '#34d399';
            ctx.lineWidth = 4;
            ctx.strokeRect(4, 4, 248, 152);

            ctx.fillStyle = '#9ca3af';
            ctx.font = 'bold 16px monospace';
            ctx.fillText('NYAKOLA MPPT 3.0', 18, 28);

            ctx.fillStyle = '#f4b942';
            ctx.font = 'bold 34px monospace';
            ctx.fillText(`${Number(this.state.powerOutput ?? 0).toFixed(1)} W`, 18, 72);

            ctx.fillStyle = '#e2e8f0';
            ctx.font = '18px monospace';
            ctx.fillText(`Vmp: ${Number(this.state.vmp ?? 0).toFixed(1)} V`, 18, 108);
            ctx.fillText(`Imp: ${Number(this.state.imp ?? 0).toFixed(2)} A`, 18, 134);
            tex.needsUpdate = true;
        }

        refreshBatteryLcd() {
            const lcd = this.batteryRefs.lcd;
            if (!lcd) {
                return;
            }
            const { ctx, tex } = lcd;
            ctx.fillStyle = '#09241e';
            ctx.fillRect(0, 0, 256, 160);
            ctx.strokeStyle = '#fbbf24';
            ctx.lineWidth = 4;
            ctx.strokeRect(4, 4, 248, 152);

            ctx.fillStyle = '#fcd34d';
            ctx.font = 'bold 17px monospace';
            ctx.fillText(`${String(this.state.chargerType || 'mppt').toUpperCase()} | ${String(this.state.chargeStage || 'BULK')}`, 16, 30);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 32px monospace';
            ctx.fillText(`SoC ${Number(this.state.soc ?? 0).toFixed(0)}%`, 16, 76);

            const net = Number(this.state.netCurrent ?? 0);
            ctx.fillStyle = net >= 0 ? '#34d399' : '#f87171';
            ctx.font = 'bold 20px monospace';
            ctx.fillText(`I_net: ${net >= 0 ? '+' : ''}${net.toFixed(1)} A`, 16, 114);
            ctx.fillStyle = '#cbd5e1';
            ctx.font = '15px monospace';
            ctx.fillText(`MODE: ${String(this.state.timeMode || 'siang').toUpperCase()}`, 16, 140);
            tex.needsUpdate = true;
        }

        // =========================================================================
        // ANIMATION LOOP & 3D->2D HOTSPOT PIN PROJECTION
        // =========================================================================
        animate() {
            this.animFrameId = requestAnimationFrame(() => this.animate());
            if (this._pausedByVisibility || !this.renderer || !this.scene || !this.camera) {
                return;
            }

            const dt = Math.min(0.05, this.clock.getDelta());
            const elapsed = this.clock.elapsedTime;
            const camFactor = 1 - Math.exp(-9.5 * dt);

            if (this.camAnim && this.controls) {
                this.camAnim.progress += dt * 3.2;
                const alpha = Math.min(1, this.camAnim.progress);
                this.camera.position.lerp(this.camAnim.targetPos, camFactor);
                this.controls.target.lerp(this.camAnim.targetLook, camFactor);
                this.camera.lookAt(this.controls.target);
                this.controls.syncFromCamera();
                if (alpha >= 1 && this.camera.position.distanceTo(this.camAnim.targetPos) < 0.08) {
                    this.camera.position.copy(this.camAnim.targetPos);
                    this.controls.target.copy(this.camAnim.targetLook);
                    this.camera.lookAt(this.controls.target);
                    this.controls.syncFromCamera();
                    this.camAnim = null;
                }
            } else if (this.controls) {
                this.controls.update(dt);
            }

            if (this.selectionRing && this.selectionRing.visible) {
                const s = 1 + Math.sin(elapsed * 4.5) * 0.09;
                this.selectionRing.scale.set(s, s, 1);
            }

            if (this.engineType === 'battery_ess_3d') {
                const isDay = this.state.timeMode !== 'malam';
                const net = this.state.netCurrent ?? 0;
                const loads = this.state.activeLoads ?? 0;
                const blackout = (this.state.soc ?? 50) <= 10 && !isDay;

                (this.batteryRefs.pvElectrons || []).forEach((e) => {
                    e.mesh.visible = isDay;
                    if (!isDay) return;
                    e.t = (e.t + dt * 0.45) % 1;
                    e.curve.getPointAt(e.t, e.mesh.position);
                });

                (this.batteryRefs.batElectrons || []).forEach((e) => {
                    const flowing = Math.abs(net) > 0.4 && !blackout;
                    e.mesh.visible = flowing;
                    if (!flowing) return;
                    const dir = net >= 0 ? 1 : -1;
                    e.t = (e.t + dt * Math.min(0.9, Math.abs(net) / 14) * dir + 1) % 1;
                    e.curve.getPointAt(e.t, e.mesh.position);
                });

                (this.batteryRefs.loadElectrons || []).forEach((e) => {
                    const active = loads > 10 && !blackout;
                    e.mesh.visible = active;
                    if (!active) return;
                    e.t = (e.t + dt * Math.min(0.85, loads / 300)) % 1;
                    e.curve.getPointAt(e.t, e.mesh.position);
                });
            } else {
                const irr = this.state.irradiance ?? 0;
                const power = this.state.powerOutput ?? 0;

                if (this.solarRefs.sunHalo) {
                    this.solarRefs.sunHalo.lookAt(this.camera.position);
                    const pulse = 1 + Math.sin(elapsed * 2.5) * 0.05;
                    this.solarRefs.sunHalo.scale.setScalar(pulse);
                }

                const sunPos = this.solarRefs.sunGroup ? this.solarRefs.sunGroup.position : this._defaultSunPos;
                this.photons.forEach((p) => {
                    p.mesh.visible = irr > 60;
                    if (!p.mesh.visible) return;
                    p.progress = (p.progress + dt * (0.3 + irr / 1800)) % 1;
                    p.mesh.position.set(
                        THREE.MathUtils.lerp(sunPos.x, -1.5 + p.offsetX, p.progress),
                        THREE.MathUtils.lerp(sunPos.y, 2.15, p.progress),
                        THREE.MathUtils.lerp(sunPos.z, p.offsetZ, p.progress)
                    );
                });

                const eSpeed = Math.max(0, power / 240) * 0.7;
                this.electrons.forEach((e) => {
                    e.mesh.visible = eSpeed > 0.03;
                    if (!e.mesh.visible) return;
                    e.t = (e.t + dt * eSpeed) % 1;
                    e.curve.getPointAt(e.t, e.mesh.position);
                });

                if (this.solarRefs.pumpRotor) {
                    this.solarRefs.pumpRotor.rotation.y += dt * (power / 35);
                }
            }

            this.renderer.render(this.scene, this.camera);

            const now = performance.now();
            if (now - this.lastAnchorPush > 75) {
                this.lastAnchorPush = now;
                this.pushProjectedAnchors(false);
            }
        }

        pushProjectedAnchors(force = true) {
            if (!this.onAnchorsCb || !this.camera || !this.container) {
                return;
            }
            const pins = [];
            let sig = '';

            Object.values(this.inspectables).forEach((item) => {
                item.group.getWorldPosition(this._anchorVec);
                this._anchorVec.add(item.anchorLocal);

                this._projVec.copy(this._anchorVec).project(this.camera);
                const visible = this._projVec.z > -1 && this._projVec.z < 1;
                const xPct = (this._projVec.x * 0.5 + 0.5) * 100;
                const yPct = (-this._projVec.y * 0.5 + 0.5) * 100;

                if (visible && xPct > 4 && xPct < 94 && yPct > 8 && yPct < 88) {
                    const rx = Number(xPct.toFixed(1));
                    const ry = Number(yPct.toFixed(1));
                    const sel = this.selectedKey === item.key;
                    const hov = this.hoveredKey === item.key;
                    sig += `${item.key}:${rx},${ry},${sel ? 1 : 0},${hov ? 1 : 0}|`;
                    pins.push({
                        key: item.key,
                        title: item.title,
                        shortLabel: item.shortLabel,
                        categoryColor: item.categoryColor,
                        xPct: rx,
                        yPct: ry,
                        selected: sel,
                        hovered: hov,
                    });
                }
            });

            if (force || sig !== this._lastPinSig) {
                this._lastPinSig = sig;
                this.onAnchorsCb(pins);
            }
        }

        // =========================================================================
        // 2D TELEMETRY CURVE PLOTTER (HiDPI SHARP I-V/P-V, DIAGRAM, & LIVE BATTERY ESS)
        // =========================================================================
        drawCurve(canvasId, engineType, sim) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) {
                return;
            }
            const cssW = Math.max(260, Math.round(canvas.clientWidth || 350));
            const cssH = Math.max(145, Math.round(canvas.clientHeight || 165));
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            if (canvas.width !== Math.round(cssW * dpr) || canvas.height !== Math.round(cssH * dpr)) {
                canvas.width = Math.round(cssW * dpr);
                canvas.height = Math.round(cssH * dpr);
            }
            const ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const w = cssW;
            const h = cssH;

            ctx.fillStyle = '#FAF6EC';
            ctx.fillRect(0, 0, w, h);

            const padL = 34;
            const padR = 14;
            const padT = 26;
            const padB = 24;
            const plotW = w - padL - padR;
            const plotH = h - padT - padB;

            ctx.strokeStyle = 'rgba(19, 64, 53, 0.1)';
            ctx.lineWidth = 1;
            for (let i = 1; i <= 4; i++) {
                const gx = padL + (plotW * i) / 4;
                ctx.beginPath();
                ctx.moveTo(gx, padT);
                ctx.lineTo(gx, h - padB);
                ctx.stroke();
            }
            for (let j = 1; j <= 3; j++) {
                const gy = padT + (plotH * j) / 4;
                ctx.beginPath();
                ctx.moveTo(padL, gy);
                ctx.lineTo(w - padR, gy);
                ctx.stroke();
            }

            ctx.strokeStyle = '#134035';
            ctx.lineWidth = 1.4;
            ctx.beginPath();
            ctx.moveTo(padL, padT - 4);
            ctx.lineTo(padL, h - padB);
            ctx.lineTo(w - padR, h - padB);
            ctx.stroke();

            if (engineType === 'solar_pv_3d') {
                const voc = Math.max(10, Number(sim.voc ?? 42));
                const isc = Math.max(0.5, Number(sim.isc ?? 8));
                const vmp = Number(sim.vmp ?? 33);
                const pwr = Number(sim.powerOutput ?? 180);
                const temp = Number(sim.temperature ?? 25);
                const tempDerate = Math.max(0.65, 1 - (temp - 25) * 0.0045);

                // I-V Curve (Coral Red)
                ctx.strokeStyle = '#E66858';
                ctx.lineWidth = 2.3;
                ctx.beginPath();
                for (let i = 0; i <= 50; i++) {
                    const vFrac = i / 50;
                    const v = vFrac * voc;
                    const cur = isc * (1 - Math.pow(vFrac, 6.2));
                    const x = padL + Math.min(1, v / 48) * plotW;
                    const y = (h - padB) - Math.min(1, cur / 12) * plotH;
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.stroke();

                // P-V Curve (Forest Teal) — includes tempDerate so MPP dot sits directly on curve peak
                ctx.strokeStyle = '#134035';
                ctx.lineWidth = 2.4;
                ctx.beginPath();
                let peakV = vmp;
                let peakP = pwr;
                let maxSampleP = 0;
                for (let i = 0; i <= 50; i++) {
                    const vFrac = i / 50;
                    const v = vFrac * voc;
                    const cur = isc * (1 - Math.pow(vFrac, 6.2));
                    const p = v * cur * tempDerate;
                    if (p > maxSampleP) {
                        maxSampleP = p;
                        peakV = v;
                        peakP = p;
                    }
                    const x = padL + Math.min(1, v / 48) * plotW;
                    const y = (h - padB) - Math.min(1, p / 300) * plotH;
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.stroke();

                const mppX = padL + Math.min(plotW, (peakV / 48) * plotW);
                const mppY = (h - padB) - Math.min(plotH, (peakP / 300) * plotH);
                ctx.fillStyle = '#F4B942';
                ctx.beginPath();
                ctx.arc(mppX, mppY, 5, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#134035';
                ctx.lineWidth = 1.6;
                ctx.stroke();

                ctx.fillStyle = '#E66858';
                ctx.font = 'bold 10px sans-serif';
                ctx.fillText('— I-V (A)', padL + 4, 15);
                ctx.fillStyle = '#134035';
                ctx.fillText('— P-V (W)', padL + 66, 15);
                ctx.fillText(`MPP: ${pwr.toFixed(0)}W`, w - padR - 66, 15);
                ctx.fillText('Tegangan V (0 - 48V)', padL + plotW / 2 - 48, h - 7);
            } else if (engineType === 'interactive_diagram' && sim._diagramMeta) {
                const meta = sim._diagramMeta;
                const primaryIn = meta.primaryInput || { key: 'Q', label: 'Masukan', min: 0, max: 100 };
                const primaryOut = meta.primaryOutput || { key: 'OUT', label: 'Keluaran', formula: '0', unit: '' };
                const minV = Number(primaryIn.min ?? 0);
                const maxV = Math.max(minV + 1, Number(primaryIn.max ?? 100));
                const samples = [];
                let maxOut = 10;
                for (let i = 0; i <= 40; i++) {
                    const v = minV + (maxV - minV) * (i / 40);
                    const vars = { ...sim, [primaryIn.key]: v };
                    const yVal = window.NyakolaSafeMath ? window.NyakolaSafeMath.eval(primaryOut.formula, vars) : 0;
                    const clampedY = Math.max(0, yVal);
                    if (clampedY > maxOut) maxOut = clampedY;
                    samples.push({ v, yVal: clampedY });
                }
                maxOut *= 1.15;

                ctx.strokeStyle = '#398B60';
                ctx.lineWidth = 2.4;
                ctx.beginPath();
                samples.forEach((pt, idx) => {
                    const x = padL + ((pt.v - minV) / (maxV - minV)) * plotW;
                    const y = (h - padB) - (pt.yVal / maxOut) * plotH;
                    if (idx === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                });
                ctx.stroke();

                const curIn = Math.max(minV, Math.min(maxV, Number(sim[primaryIn.key] ?? minV)));
                const curOut = Math.max(0, Number(meta.currentOut ?? 0));
                const dotX = padL + ((curIn - minV) / (maxV - minV)) * plotW;
                const dotY = (h - padB) - Math.min(1, curOut / maxOut) * plotH;
                ctx.fillStyle = '#FED13A';
                ctx.beginPath();
                ctx.arc(dotX, dotY, 5, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#123F30';
                ctx.lineWidth = 1.6;
                ctx.stroke();

                ctx.fillStyle = '#134035';
                ctx.font = 'bold 10px sans-serif';
                ctx.fillText(`${primaryOut.label} vs ${primaryIn.label}`, padL + 4, 15);
                ctx.fillText(`${primaryIn.key}: ${curIn.toFixed(1)} -> ${curOut.toFixed(1)} ${primaryOut.unit || ''}`, padL + 4, h - 7);
            } else {
                // Live Reactive Battery ESS Curve: Net Battery Current (A) vs SoC (0-100%)
                const soc = Math.max(0, Math.min(100, Number(sim.soc ?? 50)));
                const isDay = sim.timeMode !== 'malam';
                const isMppt = String(sim.chargerType || 'mppt').toLowerCase() === 'mppt';
                const loadW = Math.max(0, Number(sim.activeLoads ?? 140));
                const pvW = isDay ? 340 * (isMppt ? 0.96 : 0.74) : 0;

                // Healthy SoC Window (20% - 90%) vertical band
                ctx.fillStyle = 'rgba(34, 197, 94, 0.11)';
                ctx.fillRect(padL + 0.2 * plotW, padT, 0.7 * plotW, plotH);

                // Zero-current horizontal baseline (I_net = 0A)
                const minI = -10;
                const maxI = 10;
                const zeroY = (h - padB) - ((0 - minI) / (maxI - minI)) * plotH;
                ctx.strokeStyle = 'rgba(19, 64, 53, 0.35)';
                ctx.setLineDash([4, 4]);
                ctx.beginPath();
                ctx.moveTo(padL, zeroY);
                ctx.lineTo(w - padR, zeroY);
                ctx.stroke();
                ctx.setLineDash([]);

                const computeNetI = (s) => {
                    let chargeW = pvW;
                    if (isDay && s > 80) {
                        const taper = Math.max(0.12, 1 - ((s - 80) / 20) * 0.85);
                        chargeW = pvW * taper;
                    }
                    return (chargeW - loadW) / 48;
                };

                ctx.strokeStyle = isDay ? (isMppt ? '#0F766E' : '#D97706') : '#E66858';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                for (let i = 0; i <= 50; i++) {
                    const sVal = i * 2;
                    const iNet = Math.max(minI, Math.min(maxI, computeNetI(sVal)));
                    const x = padL + (sVal / 100) * plotW;
                    const y = (h - padB) - ((iNet - minI) / (maxI - minI)) * plotH;
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.stroke();

                const liveI = Math.max(minI, Math.min(maxI, computeNetI(soc)));
                const dotX = padL + (soc / 100) * plotW;
                const dotY = (h - padB) - ((liveI - minI) / (maxI - minI)) * plotH;
                ctx.fillStyle = '#F4B942';
                ctx.beginPath();
                ctx.arc(dotX, dotY, 5.2, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#134035';
                ctx.lineWidth = 1.6;
                ctx.stroke();

                ctx.fillStyle = '#134035';
                ctx.font = 'bold 10px sans-serif';
                ctx.fillText(`I_net (${isMppt ? 'MPPT' : 'PWM'}, ${isDay ? 'Siang' : 'Malam'})`, padL + 4, 15);
                ctx.fillText(`SoC ${soc.toFixed(0)}% | ${liveI >= 0 ? '+' : ''}${liveI.toFixed(1)}A`, w - padR - 102, 15);
                ctx.fillText('SoC Baterai (0% - 100% | Zona Hijau 20-90%)', padL + 12, h - 7);
            }
        }

        dispose() {
            if (this.animFrameId) {
                cancelAnimationFrame(this.animFrameId);
                this.animFrameId = null;
            }
            if (this.resizeObserver) {
                this.resizeObserver.disconnect();
                this.resizeObserver = null;
            }
            if (this.boundHandlers && this.boundHandlers.dom) {
                const { dom, onPointerMove, onPointerDown, onPointerUp, onPointerCancel, onPointerLeave, onWheel, onWindowPointerUp, onVisibilityChange } = this.boundHandlers;
                dom.removeEventListener('pointermove', onPointerMove);
                dom.removeEventListener('pointerdown', onPointerDown);
                dom.removeEventListener('pointerup', onPointerUp);
                dom.removeEventListener('pointercancel', onPointerCancel);
                dom.removeEventListener('pointerleave', onPointerLeave);
                dom.removeEventListener('wheel', onWheel);
                window.removeEventListener('pointerup', onWindowPointerUp);
                document.removeEventListener('visibilitychange', onVisibilityChange);
                this.boundHandlers = {};
            }
            if (this.scene) {
                this.scene.traverse((obj) => {
                    if (obj.geometry) obj.geometry.dispose();
                    if (obj.material) {
                        const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
                        mats.forEach((m) => {
                            if (m.map) m.map.dispose();
                            m.dispose();
                        });
                    }
                });
            }
            if (this.renderer) {
                this.renderer.dispose();
                this.renderer = null;
            }
            if (this.controls && typeof this.controls.dispose === 'function') {
                this.controls.dispose();
                this.controls = null;
            }
            this.scene = null;
            this.camera = null;
        }
    }

    window.NyakolaStudio = new NyakolaStudio3DEngine();
})();
