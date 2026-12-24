/*
 * Gaya Studio NYAKOLA untuk semua adegan Three.js: paket modul (disisipkan PackagePlayerController di <head>)
 * dan studio modul bab (dimuat simulation.blade.php setelah three.js). Satu berkas, satu tampilan:
 *  - bahan standar/Lambert/Phong diganti MeshToonMaterial tiga tingkat (DESIGN.md bagian 4);
 *  - benda padat mendapat kontur forest dengan tebal yang sama;
 *  - window.NYAKOLA_STUDIO.label(induk, teks, [x, y, z]) membuat label bagian seperti di studio lama.
 * Paket tidak perlu diubah. Bila three.js belum ada saat skrip ini jalan, penggantian dilakukan tepat
 * setelah skrip three.js selesai dimuat, sebelum skrip paket membuat adegannya.
 */
(function () {
    'use strict';
    var FOREST = 0x123f30;
    var KEEP = ['color', 'map', 'alphaMap', 'aoMap', 'aoMapIntensity', 'lightMap', 'lightMapIntensity', 'emissive', 'emissiveIntensity', 'emissiveMap',
        'opacity', 'transparent', 'side', 'vertexColors', 'wireframe', 'depthTest', 'depthWrite', 'alphaTest', 'visible', 'name', 'fog',
        'polygonOffset', 'polygonOffsetFactor', 'polygonOffsetUnits', 'toneMapped', 'normalMap', 'bumpMap', 'displacementMap'];

    function patch(T) {
        if (!T || !T.MeshToonMaterial || T.__nyakolaLook) return;
        T.__nyakolaLook = true;

        var ramp = new T.DataTexture(new Uint8Array([120, 120, 120, 255, 196, 196, 196, 255, 255, 255, 255, 255]), 3, 1, T.RGBAFormat);
        ramp.minFilter = ramp.magFilter = T.NearestFilter;
        ramp.needsUpdate = true;

        var Toon = T.MeshToonMaterial;
        function filtered(params) {
            var out = { gradientMap: ramp };
            if (params) KEEP.forEach(function (k) { if (params[k] !== undefined) out[k] = params[k]; });
            return out;
        }
        function StudioToon(params) { return new Toon(filtered(params)); }
        StudioToon.prototype = Toon.prototype;
        T.MeshStandardMaterial = StudioToon;
        T.MeshLambertMaterial = StudioToon;
        T.MeshPhongMaterial = StudioToon;
        T.MeshPhysicalMaterial = StudioToon;

        // Kontur: kulit belakang yang digeser searah normal rata-rata (tidak terbelah di sudut kotak).
        var outline = new T.ShaderMaterial({
            uniforms: { color: { value: new T.Color(FOREST) }, width: { value: 0.04 } },
            vertexShader: 'attribute vec3 outlineNormal; uniform float width;'
                + 'void main(){ vec3 p = position + normalize(outlineNormal) * width; gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0); }',
            fragmentShader: 'uniform vec3 color; void main(){ gl_FragColor = vec4(color, 1.0);\n#include <colorspace_fragment>\n}',
            side: T.BackSide,
        });

        function prepare(geometry) {
            if (geometry.getAttribute('outlineNormal')) return true;
            var pos = geometry.getAttribute('position');
            var nor = geometry.getAttribute('normal');
            if (!pos || !nor || pos.count > 6000) return false;
            var sums = new Map();
            var key = function (i) { return pos.getX(i).toFixed(3) + '|' + pos.getY(i).toFixed(3) + '|' + pos.getZ(i).toFixed(3); };
            for (var i = 0; i < pos.count; i++) {
                var k = key(i);
                var sum = sums.get(k) || [0, 0, 0];
                sum[0] += nor.getX(i); sum[1] += nor.getY(i); sum[2] += nor.getZ(i);
                sums.set(k, sum);
            }
            var data = new Float32Array(pos.count * 3);
            for (var j = 0; j < pos.count; j++) {
                var v = sums.get(key(j));
                var len = Math.hypot(v[0], v[1], v[2]) || 1;
                data[j * 3] = v[0] / len; data[j * 3 + 1] = v[1] / len; data[j * 3 + 2] = v[2] / len;
            }
            geometry.setAttribute('outlineNormal', new T.BufferAttribute(data, 3));
            return true;
        }

        var add = T.Object3D.prototype.add;
        function maybeOutline(o) {
            if (!o || !o.isMesh || o.isInstancedMesh || o.isSkinnedMesh || o.userData.nkOutline || o.userData.nkNoOutline) return;
            var m = o.material;
            if (!m || Array.isArray(m) || !m.isMeshToonMaterial || m.transparent || m.wireframe) return;
            var g = o.geometry;
            if (!g || !g.isBufferGeometry) return;
            if (!g.boundingBox) g.computeBoundingBox();
            var size = g.boundingBox.getSize(new T.Vector3());
            // Lempeng tipis (sel surya, garis, kertas) tidak diberi kontur supaya tidak menjadi gumpalan gelap.
            if (Math.min(size.x, size.y, size.z) < 0.08 || !prepare(g)) return;
            var line = new T.Mesh(g, outline);
            line.userData.nkOutline = true;
            line.raycast = function () {};
            line.renderOrder = o.renderOrder;
            add.call(o, line);
        }
        T.Object3D.prototype.add = function () {
            var out = add.apply(this, arguments);
            for (var i = 0; i < arguments.length; i++) maybeOutline(arguments[i]);
            return out;
        };

        // Panggung NYAKOLA: dunia yang sama dengan studio modul bab (tanah krem bundar, garis kontur,
        // pepohonan di belakang, langit krem berkabut). Ukurannya mengikuti besar adegan paket.
        var SKY = 0xf3ede0;
        var strong = !(window.matchMedia && matchMedia('(pointer: coarse)').matches)
            && (navigator.deviceMemory || 8) >= 4 && (navigator.hardwareConcurrency || 4) >= 4;
        var box3 = new T.Box3(), tmp = new T.Box3(), v3 = new T.Vector3(), c3 = new T.Vector3();
        function sceneBox(scene) {
            box3.makeEmpty();
            scene.children.forEach(function (c) {
                if (c.userData.nkStage || c.isLight || c.isCamera || c.isSprite) return;
                tmp.setFromObject(c);
                if (!tmp.isEmpty() && isFinite(tmp.min.x)) box3.union(tmp);
            });
            return box3;
        }
        function buildStage(scene, camera, b) {
            var size = b.getSize(v3), center = b.getCenter(c3).clone();
            var half = Math.max(1, Math.hypot(size.x, size.z) / 2);
            var u = Math.max(half / 7, 0.35);
            var treeR = half * 1.3 + 0.8 * u;
            var R = Math.max(half * 1.9, treeR + 3.2 * u);
            var g = new T.Group();
            g.userData.nkStage = true;
            g.userData.half = half;
            var y0 = b.min.y - 0.012 * u;
            var ground = new T.Mesh(new T.CylinderGeometry(R, R, 0.2 * u, 72), new T.MeshStandardMaterial({ color: 0xeae3cf }));
            ground.position.set(center.x, y0 - 0.1 * u, center.z);
            ground.receiveShadow = true;
            ground.userData.nkSh = 1;
            g.add(ground);
            [0.34, 0.5, 0.66, 0.84].forEach(function (f, i) {
                var ring = new T.Mesh(new T.RingGeometry(R * f, R * f + 0.045 * u, 96),
                    new T.MeshBasicMaterial({ color: i % 2 ? 0xd9d0bc : 0xcfc5ad, transparent: true, opacity: 0.65, side: T.DoubleSide, depthWrite: false }));
                ring.rotation.x = -Math.PI / 2;
                ring.position.set(center.x, y0 + 0.004, center.z);
                g.add(ring);
            });
            var cam = camera ? new T.Vector3(camera.position.x - center.x, 0, camera.position.z - center.z) : new T.Vector3(1, 0, 1);
            if (cam.lengthSq() < 1e-6) cam.set(1, 0, 1);
            cam.normalize();
            var trunk = new T.MeshStandardMaterial({ color: 0x7c5838 }), leaf = new T.MeshStandardMaterial({ color: 0x628b69 });
            for (var i = 0; i < 14; i++) {
                var a = i / 14 * Math.PI * 2 + 0.31;
                var dir = new T.Vector3(Math.cos(a), 0, Math.sin(a));
                var d = dir.dot(cam);
                // Hanya di kiri-kanan dan serong belakang: tidak menutupi alat di depan dan tidak berdiri tepat di belakang grafik.
                if (d > 0.3 || d < -0.8) continue;
                var r = treeR + ((i * 37) % 11) / 11 * 1.6 * u;
                var sc = u * (0.75 + ((i * 53) % 7) / 7 * 0.45);
                var tree = new T.Group();
                var t1 = new T.Mesh(new T.CylinderGeometry(0.11, 0.16, 0.65, 6), trunk); t1.position.y = 0.32; tree.add(t1);
                var k1 = new T.Mesh(new T.ConeGeometry(0.55, 1.0, 6), leaf); k1.position.y = 0.95; tree.add(k1);
                var k2 = new T.Mesh(new T.ConeGeometry(0.42, 0.85, 6), leaf); k2.position.y = 1.48; tree.add(k2);
                tree.position.set(center.x + dir.x * r, y0, center.z + dir.z * r);
                tree.scale.setScalar(sc);
                g.add(tree);
            }
            scene.background = new T.Color(SKY);
            scene.fog = new T.FogExp2(SKY, 0.016 * 9 / Math.max(9, R));
            return g;
        }
        // three.js memasang render() di tiap objek renderer (bukan di prototipe), jadi pembungkusnya dipasang
        // lewat subkelas yang menggantikan WebGLRenderer.
        var BaseRenderer = T.WebGLRenderer;
        class StudioRenderer extends BaseRenderer {
            constructor(params) {
                super(params);
                var self = this, render = this.render;
                this.render = function (scene, camera) {
                    try { stage(self, scene, camera); } catch (e) { /* panggung hanya hiasan; adegan tetap jalan */ }
                    return render.apply(self, arguments);
                };
            }
        }
        T.WebGLRenderer = StudioRenderer;
        function stage(renderer, scene, camera) {
            if (!scene || !scene.isScene || scene.userData.nkNoStage) return;
            // Studio modul bab sudah punya panggungnya sendiri.
            if (window.NyakolaStudio && window.NyakolaStudio.scene === scene) { scene.userData.nkNoStage = true; return; }
            var cur = scene.userData.nkStageGroup;
            scene.updateMatrixWorld();
            var b = sceneBox(scene);
            if (b.isEmpty()) return;
            var half = Math.max(1, Math.hypot(b.max.x - b.min.x, b.max.z - b.min.z) / 2);
            if (!cur || Math.abs(half - cur.userData.half) / cur.userData.half > 0.45) {
                if (cur) scene.remove(cur);
                cur = buildStage(scene, camera, b);
                scene.add(cur);
                scene.userData.nkStageGroup = cur;
                if (strong) {
                    renderer.shadowMap.enabled = true;
                    renderer.shadowMap.type = T.PCFSoftShadowMap;
                    var R = cur.children[0].geometry.parameters.radiusTop;
                    scene.traverse(function (o) {
                        if (o.isDirectionalLight && !o.userData.nkSh) {
                            o.userData.nkSh = 1;
                            o.castShadow = true;
                            o.shadow.mapSize.set(1024, 1024);
                            var cs = o.shadow.camera;
                            cs.left = cs.bottom = -R * 0.7; cs.right = cs.top = R * 0.7; cs.near = 0.5; cs.far = R * 4;
                            cs.updateProjectionMatrix();
                            o.shadow.bias = -0.0005;
                        }
                    });
                }
            }
            if (strong) {
                scene.traverse(function (o) {
                    if (o.isMesh && !o.userData.nkSh && !o.userData.nkOutline && o.material && !o.material.transparent) {
                        o.userData.nkSh = 1;
                        o.castShadow = true;
                        o.receiveShadow = true;
                    }
                });
            }
        }

        // Label bagian: pil forest dengan titik koral, selalu terbaca di atas benda.
        window.NYAKOLA_STUDIO = window.NYAKOLA_STUDIO || {};
        var worldScale = new T.Vector3();
        window.NYAKOLA_STUDIO.label = function (parent, text, at) {
            var c = document.createElement('canvas');
            var ctx = c.getContext('2d');
            var font = '700 30px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.font = font;
            var w = Math.ceil(ctx.measureText(text).width) + 74;
            c.width = w; c.height = 56;
            ctx.font = font;
            ctx.fillStyle = 'rgba(18,63,48,.94)';
            var r = 28;
            ctx.beginPath(); ctx.moveTo(r, 0); ctx.lineTo(w - r, 0); ctx.arc(w - r, r, r, -Math.PI / 2, Math.PI / 2); ctx.lineTo(r, 56); ctx.arc(r, r, r, Math.PI / 2, Math.PI * 1.5); ctx.fill();
            ctx.fillStyle = '#E66858'; ctx.beginPath(); ctx.arc(30, 28, 7, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#FDF4E3'; ctx.textBaseline = 'middle'; ctx.fillText(text, 48, 30);
            var tex = new T.CanvasTexture(c);
            if (T.SRGBColorSpace) tex.colorSpace = T.SRGBColorSpace;
            // Ukuran tetap di layar (tidak mengecil saat kamera menjauh) supaya tetap terbaca di ponsel.
            var sprite = new T.Sprite(new T.SpriteMaterial({ map: tex, depthTest: false, transparent: true, sizeAttenuation: false }));
            sprite.renderOrder = 10;
            sprite.center.set(0.5, 0);
            sprite.scale.set(w / 56 * 0.052, 0.052, 1);
            // Tinggi label tetap ±22 px di kanvas berapa pun ukurannya (ponsel, biasa, layar penuh).
            var ratio = w / 56;
            sprite.onBeforeRender = function (renderer, scene, camera) {
                var h = renderer.domElement.clientHeight || 300;
                var p = camera.projectionMatrix.elements[5] || 2.4;
                var sy = (22 * 2 / h) / p;
                // Induk yang diskalakan (misalnya karung yang membesar) tidak ikut mengubah ukuran label.
                if (sprite.parent) sprite.parent.getWorldScale(worldScale); else worldScale.set(1, 1, 1);
                var sx = sy * ratio / (worldScale.x || 1);
                sy = sy / (worldScale.y || 1);
                if (Math.abs(sy - sprite.scale.y) > 1e-4 || Math.abs(sx - sprite.scale.x) > 1e-4) {
                    sprite.scale.set(sx, sy, 1);
                    sprite.updateMatrixWorld(true);
                    sprite.modelViewMatrix.multiplyMatrices(camera.matrixWorldInverse, sprite.matrixWorld);
                }
            };
            if (at) sprite.position.set(at[0], at[1], at[2]);
            if (parent) parent.add(sprite);
            return sprite;
        };

        // Catatan data (angka sisi, nilai sumbu, peluang): kartu kertas dengan teks forest.
        // Tingginya tetap di layar seperti label bagian, jadi angka tetap terbaca saat kamera menjauh.
        // opts.px mengatur tinggi di layar (bawaan 20 px). opts.color untuk warna teks.
        window.NYAKOLA_STUDIO.note = function (parent, text, at, opts) {
            opts = opts || {};
            text = String(text);
            var c = document.createElement('canvas');
            var ctx = c.getContext('2d');
            if (!ctx) return null;
            var font = '700 30px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.font = font;
            var w = Math.ceil(ctx.measureText(text).width) + 36;
            c.width = w; c.height = 50;
            ctx.font = font;
            var r = 12;
            ctx.fillStyle = 'rgba(255,253,248,.96)';
            ctx.strokeStyle = 'rgba(18,63,48,.28)';
            ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(r, 2); ctx.lineTo(w - r, 2); ctx.arcTo(w - 2, 2, w - 2, r, r - 2); ctx.lineTo(w - 2, 48 - r); ctx.arcTo(w - 2, 48, w - r, 48, r - 2); ctx.lineTo(r, 48); ctx.arcTo(2, 48, 2, 48 - r, r - 2); ctx.lineTo(2, r); ctx.arcTo(2, 2, r, 2, r - 2); ctx.closePath();
            ctx.fill(); ctx.stroke();
            ctx.fillStyle = opts.color || '#123F30'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(text, w / 2, 27);
            var tex = new T.CanvasTexture(c);
            if (T.SRGBColorSpace) tex.colorSpace = T.SRGBColorSpace;
            var sprite = new T.Sprite(new T.SpriteMaterial({ map: tex, depthTest: false, depthWrite: false, transparent: true, sizeAttenuation: false }));
            sprite.renderOrder = 20;
            var px = opts.px || 20;
            var ratio = w / 50;
            sprite.scale.set(ratio * 0.05, 0.05, 1);
            sprite.onBeforeRender = function (renderer, scene, camera) {
                var h = renderer.domElement.clientHeight || 300;
                var p = camera.projectionMatrix.elements[5] || 2.4;
                var sy = (px * 2 / h) / p;
                if (sprite.parent) sprite.parent.getWorldScale(worldScale); else worldScale.set(1, 1, 1);
                var sx = sy * ratio / (worldScale.x || 1);
                sy = sy / (worldScale.y || 1);
                if (Math.abs(sy - sprite.scale.y) > 1e-4 || Math.abs(sx - sprite.scale.x) > 1e-4) {
                    sprite.scale.set(sx, sy, 1);
                    sprite.updateMatrixWorld(true);
                    sprite.modelViewMatrix.multiplyMatrices(camera.matrixWorldInverse, sprite.matrixWorld);
                }
            };
            if (at) sprite.position.set(at[0], at[1], at[2]);
            if (parent) parent.add(sprite);
            return sprite;
        };
    }

    if (window.THREE) {
        patch(window.THREE);
    } else {
        // Pustaka UMD menulis window.THREE = {} lalu mengisinya; penggantian dijalankan setelah skrip itu selesai.
        var value;
        Object.defineProperty(window, 'THREE', {
            configurable: true,
            get: function () { return value; },
            set: function (v) { value = v; Promise.resolve().then(function () { patch(value); }); },
        });
    }
})();
