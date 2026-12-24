// Pemeriksaan tampilan NYAKOLA di Chrome headless, tanpa dependensi selain Node 22+ dan Chrome.
//
// Pemakaian:  node tools/browser_check.mjs langkah.json
//   NYAKOLA_URL   alamat server (bawaan http://127.0.0.1:8000, mis. dari `php artisan serve`)
//   NYAKOLA_SANDI sandi akun contoh (bawaan nyakola2026; akun contoh hanya ada di lokal)
//   CHROME_PATH   lokasi Chrome bila bukan lokasi bawaan
//
// langkah.json berisi daftar langkah, dijalankan berurutan. Profil Chrome baru di setiap jalan,
// jadi selalu mulai sebagai tamu.
//   {"viewport": [390, 844]}                      ukuran layar (di bawah 600 px dianggap ponsel sentuh)
//   {"login": "siswa.baru@nyakola.id"}            masuk lewat formulir /login
//   {"logout": true}
//   {"goto": "/modul/hukum-newton"}               buka halaman, cetak jalur akhir dan judul tab
//   {"wait": 1500}                                tunggu (ms); beri jeda setelah klik, Alpine memperbarui DOM secara asinkron
//   {"click": "button[type=submit]"}              klik elemen pertama yang cocok
//   {"type": ["#email", "isi"]}                   isi kolom dan picu event input
//   {"eval": "document.title", "label": "judul"}  jalankan JS di halaman (boleh async), cetak hasilnya
//   {"shot": "hasil/beranda.png", "full": true}   potret layar; "full" = seluruh halaman (maks 6000 px)
//
// Galat JS dan console.error dari halaman ikut dicetak. Lihat setiap potret layar sendiri:
// tes yang lolos belum membuktikan tampilan benar.

import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';

const BASE = (process.env.NYAKOLA_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const PASSWORD = process.env.NYAKOLA_SANDI || 'nyakola2026';
const PORT = 9500 + Math.floor(Math.random() * 400);
const CHROME = [
    process.env.CHROME_PATH,
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    '/usr/bin/google-chrome',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
].filter(Boolean).find((p) => existsSync(p));

if (!process.argv[2] || !CHROME) {
    console.error(!CHROME ? 'Chrome tidak ditemukan. Isi CHROME_PATH.' : 'Pemakaian: node tools/browser_check.mjs langkah.json');
    process.exit(1);
}

const steps = JSON.parse(readFileSync(process.argv[2], 'utf8'));
const profile = mkdtempSync(join(tmpdir(), 'nyakola-cek-'));
const chrome = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${PORT}`, '--use-angle=swiftshader', '--enable-unsafe-swiftshader',
    '--hide-scrollbars', `--user-data-dir=${profile}`, '--no-first-run', '--window-size=1440,900', 'about:blank'], { stdio: 'ignore' });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws;
let id = 0;
const pending = new Map();
const send = (method, params = {}, sessionId) => new Promise((ok, fail) => {
    const msg = { id: ++id, method, params };
    if (sessionId) msg.sessionId = sessionId;
    pending.set(msg.id, { ok, fail });
    ws.send(JSON.stringify(msg));
});

async function main() {
    let info;
    for (let i = 0; i < 60 && !info; i++) {
        try { info = await (await fetch(`http://127.0.0.1:${PORT}/json/version`)).json(); } catch { await sleep(250); }
    }
    if (!info) throw new Error('Chrome headless tidak merespons.');
    ws = new WebSocket(info.webSocketDebuggerUrl);
    await new Promise((r) => ws.addEventListener('open', r));
    ws.addEventListener('message', (e) => {
        const m = JSON.parse(e.data);
        if (m.id && pending.has(m.id)) {
            const p = pending.get(m.id);
            pending.delete(m.id);
            m.error ? p.fail(new Error(m.error.message)) : p.ok(m.result);
        }
        if (m.method === 'Runtime.exceptionThrown') console.log('  [galat JS]', m.params.exceptionDetails?.exception?.description?.split('\n')[0] || m.params.exceptionDetails?.text);
        if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') console.log('  [console.error]', m.params.args.map((a) => a.value ?? a.description).join(' ').slice(0, 200));
    });

    const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
    const { sessionId: s } = await send('Target.attachToTarget', { targetId, flatten: true });
    await send('Page.enable', {}, s);
    await send('Runtime.enable', {}, s);

    let vw = 1440;
    let vh = 900;
    const setViewport = async (w, h) => {
        vw = w;
        vh = h;
        await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: w < 600 }, s);
        await send('Emulation.setTouchEmulationEnabled', { enabled: w < 600 }, s);
    };
    const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true }, s)).result.value;
    const settle = async () => {
        for (let i = 0; i < 60; i++) {
            await sleep(150);
            if (await evaluate('document.readyState') === 'complete') break;
        }
        await sleep(500);
    };
    const goto = async (url) => {
        await send('Page.navigate', { url: /^https?:/.test(url) ? url : BASE + url }, s);
        await settle();
    };

    await setViewport(1440, 900);
    let failures = 0;
    for (const st of steps) {
        try {
            if (st.viewport) await setViewport(...st.viewport);
            if (st.goto) {
                await goto(st.goto);
                console.log('BUKA', st.goto, '→', await evaluate('location.pathname + " | " + document.title'));
            }
            if (st.logout) {
                await evaluate(`(async () => { const t = document.querySelector('meta[name=csrf-token]')?.content; const f = new FormData(); f.append('_token', t); await fetch('/logout', { method: 'POST', body: f }); })()`);
                console.log('KELUAR');
            }
            if (st.login) {
                await goto('/login');
                await evaluate(`document.querySelector('#email').value = ${JSON.stringify(st.login)}; document.querySelector('#password').value = ${JSON.stringify(PASSWORD)}; document.querySelector('form[action$="/login"]').submit();`);
                await sleep(1500);
                await settle();
                console.log('MASUK', st.login, '→', await evaluate('location.pathname'));
            }
            if (st.click) {
                const found = await evaluate(`(() => { const e = document.querySelector(${JSON.stringify(st.click)}); if (!e) return false; e.scrollIntoView({ block: 'center' }); e.click(); return true; })()`);
                console.log('KLIK', st.click, found ? 'ok' : 'TIDAK DITEMUKAN');
                if (!found) failures++;
                await sleep(st.after ?? 700);
            }
            if (st.type) {
                await evaluate(`(() => { const e = document.querySelector(${JSON.stringify(st.type[0])}); e.focus(); e.value = ${JSON.stringify(st.type[1])}; e.dispatchEvent(new Event('input', { bubbles: true })); })()`);
                await sleep(300);
            }
            if (st.wait) await sleep(st.wait);
            if (st.eval) console.log('EVAL', st.label || '', JSON.stringify(await evaluate(st.eval)));
            if (st.shot) {
                // Pengungkap gulir (data-aos) dibuka dulu supaya potret seluruh halaman tidak kosong di bawah.
                await evaluate(`document.querySelectorAll('[data-aos]').forEach((e) => e.classList.add('nyakola-in-view'))`);
                let h = st.h || vh;
                if (st.full) h = Math.min(st.full === true ? 6000 : st.full, await evaluate('document.documentElement.scrollHeight'));
                if (h !== vh) await send('Emulation.setDeviceMetricsOverride', { width: vw, height: h, deviceScaleFactor: 1, mobile: vw < 600 }, s);
                await sleep(400);
                const { data } = await send('Page.captureScreenshot', { format: 'png' }, s);
                const out = resolve(st.shot);
                mkdirSync(dirname(out), { recursive: true });
                writeFileSync(out, Buffer.from(data, 'base64'));
                if (h !== vh) await setViewport(vw, vh);
                console.log('POTRET', out, `${vw}x${h}`);
            }
        } catch (e) {
            failures++;
            console.log('GAGAL', JSON.stringify(st).slice(0, 120), e.message);
        }
    }

    return failures;
}

function cleanup() {
    try { ws?.close(); } catch {}
    chrome.kill();
    setTimeout(() => { try { rmSync(profile, { recursive: true, force: true }); } catch {} }, 300);
}

main()
    .then((failures) => { cleanup(); setTimeout(() => process.exit(failures ? 1 : 0), 400); })
    .catch((e) => { console.error(e.message); cleanup(); setTimeout(() => process.exit(1), 400); });
