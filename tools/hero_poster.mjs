/*
 * Membuat pratinjau 2D panggung beranda (public/images/nyakola/hero/<adegan>.webp).
 * Gambarnya digambar oleh public/js/nyakola-hero-world.js sendiri pada bingkai pertamanya, tanpa peramban,
 * jadi isi, komposisi, dan warnanya sama dengan 3D yang menyusul. Jalankan ulang setiap kali adegan, cahaya,
 * atau kamera di berkas itu berubah.
 *
 * Tulisan AND di gerbang logika dan lemparan dadu acak tidak ikut persis; keduanya hanya cadangan bila adegan sebelumnya ditarik.
 *
 * Butuh paket gl, sharp, dan three@0.158.0 di luar repo ini (jangan ditambahkan ke package.json), dan layar virtual:
 *   cd <folder berisi paket itu> && xvfb-run -s "-screen 0 1280x1024x24" node <repo>/tools/hero_poster.mjs <repo>
 */
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';

const need = createRequire(path.join(process.cwd(), 'x.js'));
const createGL = need('gl');
const sharp = need('sharp');
const repo = path.resolve(process.argv[2] || '.');
const out = path.join(repo, 'public/images/nyakola/hero');

// Harus sama dengan VIEW di komponen hero-world: bidang pandang 3,75 × 3,3 ditambah tepi, dalam satuan adegan.
const HALF = { w: 4.5, h: 3.9 };
const SIZE = { w: 1350, h: 1170 };
const SS = 2; // digambar dua kali lebih besar, lalu diperkecil supaya tepinya halus

const element = (extra) => Object.assign({ style: {}, setAttribute() {}, appendChild() {}, addEventListener() {}, removeEventListener() {} }, extra);
const pen = new Proxy({}, { get: () => () => {}, set: () => true });
Object.assign(globalThis, {
    window: globalThis,
    devicePixelRatio: 1,
    matchMedia: () => ({ matches: false }),
    addEventListener() {},
    ResizeObserver: class { observe() {} },
    document: { createElement: () => element({ width: 1, height: 1, getContext: () => pen }) },
});
Object.defineProperty(globalThis, 'navigator', { value: { hardwareConcurrency: 8, deviceMemory: 8 }, configurable: true });

const THREE = need('three');
fs.mkdirSync(out, { recursive: true });

for (const key of ['surya', 'tuas', 'gerak', 'logika', 'dadu']) {
    const w = SIZE.w * SS;
    const h = SIZE.h * SS;
    const gl = createGL(w, h, { antialias: true, alpha: true, preserveDrawingBuffer: true });
    if (!gl) throw new Error('WebGL tanpa layar tidak tersedia. Jalankan lewat xvfb-run.');
    const canvas = element({ width: w, height: h });
    globalThis.THREE = { ...THREE, WebGLRenderer: function (o) { return new THREE.WebGLRenderer({ ...o, canvas, context: gl }); } };
    (0, eval)(fs.readFileSync(path.join(repo, 'public/js/nyakola-hero-world.js'), 'utf8'));
    let text = '';
    await globalThis.NyakolaHeroWorld.mount(element({ clientWidth: w, clientHeight: h }), { scenes: [key], view: HALF, onReadout: (t) => { text = t; } }).ready;

    const pixels = new Uint8Array(w * h * 4);
    gl.readPixels(0, 0, w, h, gl.RGBA, gl.UNSIGNED_BYTE, pixels);
    const file = path.join(out, `${key}.webp`);
    // Kanvas memakai alfa terkali, sedangkan berkas gambar tidak.
    for (let i = 0; i < pixels.length; i += 4) {
        const a = pixels[i + 3];
        if (a && a < 255) for (let c = 0; c < 3; c++) pixels[i + c] = Math.min(255, Math.round((pixels[i + c] * 255) / a));
    }
    await sharp(pixels, { raw: { width: w, height: h, channels: 4 } }).flip().resize(SIZE.w, SIZE.h).webp({ quality: 88, alphaQuality: 90 }).toFile(file);
    console.log(key, `${Math.round(fs.statSync(file).size / 1024)} KB`, text);
    gl.getExtension('STACKGL_destroy_context')?.destroy();
}
process.exit(0);
