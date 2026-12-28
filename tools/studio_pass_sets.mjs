// Himpunan nilai lulus misi untuk paket modul resmi.
//
// Misi bernilai (penggeser) dinilai server, bukan browser (AGENTS.md aturan 2). Alat ini membuka
// setiap paket di Chrome headless, menjalankan fungsi penilai misi milik paket itu sendiri
// (mis. EngineeringModel.evaluateMission) untuk setiap nilai di grid penggeser, lalu menulis
// nilai yang lulus ke resources/<folder>/studio/<berkas>.json. App\Services\MissionCheck membaca berkas itu.
//
// Pemakaian:  node tools/studio_pass_sets.mjs [folder ...]
//             tanpa argumen: semua folder resources/nyakola-* (kecuali nyakola-native)
//             --periksa: hanya membandingkan dengan berkas yang ada, tanpa menulis; gagal bila berbeda
// Chrome:     variabel CHROME_PATH, atau lokasi bawaan Windows/macOS/Linux.
//
// Jalankan ulang setiap kali rumus atau rentang misi di paket berubah, lalu jalankan
// php artisan test --filter=TopicMissionTest.

import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const PORT = 9400 + Math.floor(Math.random() * 400);
const CHROMES = [
    process.env.CHROME_PATH,
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    '/usr/bin/google-chrome',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
].filter(Boolean);

const chromePath = CHROMES.find((p) => existsSync(p));
if (!chromePath) {
    console.error('Chrome tidak ditemukan. Isi variabel CHROME_PATH dengan lokasi chrome.');
    process.exit(1);
}

const checkOnly = process.argv.includes('--periksa');
const named = process.argv.slice(2).filter((a) => !a.startsWith('--'));
const folders = named.length
    ? named.map((f) => resolve(ROOT, f))
    : readdirSync(join(ROOT, 'resources'))
        .filter((d) => d.startsWith('nyakola-') && d !== 'nyakola-native')
        .map((d) => join(ROOT, 'resources', d));

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const profile = mkdtempSync(join(tmpdir(), 'nyakola-pass-'));
const chrome = spawn(chromePath, ['--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`,
    '--no-first-run', '--disable-gpu', 'about:blank'], { stdio: 'ignore' });

let ws;
let id = 0;
const pending = new Map();
const send = (method, params = {}, sessionId) => new Promise((ok, fail) => {
    const msg = { id: ++id, method, params };
    if (sessionId) msg.sessionId = sessionId;
    pending.set(msg.id, { ok, fail });
    ws.send(JSON.stringify(msg));
});

// Dijalankan di dalam halaman paket. Grid mengikuti PackageContent::rangeControl (LESSONS[k].mission).
const probe = (model) => `(() => {
    const M = ${model};
    return LESSONS.map((lesson, k) => {
        const m = lesson.mission || {};
        // Misi keputusan per baris (mission.rows + mission.choices): semua kombinasi keputusan dicoba.
        if (Array.isArray(m.rows) && Array.isArray(m.choices)) {
            const passes = [];
            for (let n = 0; n < m.choices.length ** m.rows.length; n++) {
                const v = m.rows.map((_, j) => Math.floor(n / m.choices.length ** j) % m.choices.length);
                if ((M.evaluateMission(k, v) || {}).ok) passes.push(v);
            }
            return { control: { type: 'custom', kind: 'tuple', distinct: false }, passes };
        }
        if (![m.min, m.max, m.step].every(Number.isFinite) || m.step <= 0 || m.max <= m.min) return null;
        const decimals = Math.max(...[m.min, m.step].map((x) => (String(x).split('.')[1] || '').length));
        const count = Math.round((m.max - m.min) / m.step);
        const passes = [];
        for (let i = 0; i <= count; i++) {
            const v = Number((m.min + i * m.step).toFixed(decimals));
            let ok = false;
            try { ok = !!(M.evaluateMission(k, v) || {}).ok; } catch (e) { ok = false; }
            if (ok) passes.push(v);
        }
        return { control: { min: m.min, max: m.max, step: m.step }, passes };
    });
})()`;

// Misi pilihan (paket Teknologi): pengatur misi dibuat oleh controls(k, t) milik paket, dan putusannya oleh
// model(k, 'mission', nilai). Semua pilihan yang ditawarkan pengatur dicoba satu per satu.
//   number  penggeser bilangan bulat (input range)          nilai: angka
//   set     kotak centang; urutan klik tidak penting        nilai: larik indeks, disimpan terurut
//   tuple   daftar pilihan atau sakelar per posisi          nilai: larik indeks per posisi
const choiceProbe = `(() => {
    const out = [];
    for (let k = 0; k < LESSONS.length; k++) {
        s.k = k;
        const t = s.topics[k];
        const box = document.createElement('div');
        box.innerHTML = controls(k, t);
        let kind = null, space = [];
        const range = box.querySelector('input[type=range]');
        const checks = box.querySelectorAll('input[type=checkbox]');
        if (range) {
            kind = 'number';
            const min = Number(range.min), max = Number(range.max), step = Number(range.step || 1);
            for (let v = min; v <= max + 1e-9; v += step) space.push(Number(v.toFixed(6)));
        } else if (checks.length) {
            kind = 'set';
            for (let mask = 0; mask < (1 << checks.length); mask++) {
                const v = [];
                for (let i = 0; i < checks.length; i++) if (mask & (1 << i)) v.push(i);
                space.push(v);
            }
        } else {
            kind = 'tuple';
            const sizes = (t.missionVal || []).map(() => 0);
            box.querySelectorAll('select').forEach((el) => {
                const m = /choose\\((\\d+)/.exec(el.getAttribute('onchange') || '');
                if (m) sizes[+m[1]] = el.options.length;
            });
            box.querySelectorAll('button[onclick]').forEach((el) => {
                const m = /choose\\((\\d+)/.exec(el.getAttribute('onclick') || '');
                if (m) sizes[+m[1]] = Math.max(sizes[+m[1]], 2);
            });
            if (!sizes.length || sizes.some((n) => !n)) { out.push(null); continue; }
            space = [[]];
            for (const n of sizes) {
                const next = [];
                for (const head of space) for (let j = 0; j < n; j++) next.push(head.concat(j));
                space = next;
                if (space.length > 20000) break;
            }
        }
        const passes = [];
        for (const v of space) {
            // Misi aturan lampu: riwayat uji dihapus saat aturan diganti, jadi lulus berarti aturan itu
            // cocok pada keempat kombinasi sensor. Riwayat uji diisi seperti siswa yang menguji semuanya.
            if (Array.isArray(v) && typeof gate === 'function' && typeof bits !== 'undefined') {
                t.tests = Object.fromEntries(bits.map((x) => [x, gate(v[0], x)]));
            }
            let ok = false;
            try { ok = !!(model(k, 'mission', Array.isArray(v) ? v.slice() : v) || {}).ok; } catch (e) { ok = false; }
            if (ok) passes.push(v);
        }
        t.tests = {};
        // Pengatur yang menukar posisi (choose: v[v.indexOf(x)] = v[i]) selalu menghasilkan langkah berbeda.
        // Model paket tidak memeriksa itu, jadi larik berulang yang tidak bisa dibuat siswa dibuang.
        const swaps = [...String(typeof choose === 'function' ? choose : '').matchAll(/id\\(\\)===(\\d+)\\)v\\[v\\.indexOf\\(x\\)\\]/g)].map((m) => +m[1]);
        const distinct = kind === 'tuple' && typeof id === 'function' && swaps.includes(id());
        out.push({ control: { type: 'custom', kind, distinct }, passes: distinct ? passes.filter((v) => new Set(v).size === v.length) : passes });
    }
    s.k = 0;
    return out;
})()`;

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
    });
    const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
    const { sessionId } = await send('Target.attachToTarget', { targetId, flatten: true });
    await send('Page.enable', {}, sessionId);
    const evaluate = async (expression) => {
        const out = await send('Runtime.evaluate', { expression, returnByValue: true }, sessionId);
        if (out.exceptionDetails) throw new Error(out.exceptionDetails.exception?.description || out.exceptionDetails.text);
        return out.result.value;
    };

    let problems = 0;
    for (const folder of folders) {
        for (const file of readdirSync(folder).filter((f) => f.endsWith('.html') && f !== 'index.html').sort()) {
            const html = readFileSync(join(folder, file), 'utf8');
            const evaluator = (html.match(/([A-Za-z_$][\w$]*)\.evaluateMission\(/) || [])[1];
            const choice = !evaluator && /function model\(k,m,v\)/.test(html) && /function controls\(k,t\)/.test(html);
            const model = evaluator || (choice ? 'model' : null);
            const label = `${basename(folder)}/${file}`;
            if (!model) {
                console.log(`- ${label}: tidak ada misi bernilai (misi khusus dinilai lewat putusan adegan)`);
                continue;
            }
            await send('Page.navigate', { url: pathToFileURL(join(folder, file)).href }, sessionId);
            for (let i = 0; i < 80; i++) {
                await sleep(100);
                if (await evaluate(`document.readyState === 'complete' && typeof ${model} !== 'undefined' && typeof LESSONS !== 'undefined'`)) break;
            }
            const topics = await evaluate(choice ? choiceProbe : probe(model));
            const empty = topics.map((t, k) => (t && !t.passes.length ? k + 1 : null)).filter(Boolean);
            if (empty.length) {
                problems++;
                console.error(`! ${label}: topik ${empty.join(', ')} tidak punya nilai lulus di grid penggesernya.`);
            }
            const out = join(folder, 'studio', `${basename(file, '.html')}.json`);
            const json = JSON.stringify({ generated_by: 'tools/studio_pass_sets.mjs', model, topics }, null, 2) + '\n';
            if (checkOnly) {
                const same = existsSync(out) && readFileSync(out, 'utf8').replace(/\r\n/g, '\n') === json;
                if (!same) {
                    problems++;
                    console.error(`! ${label}: nilai lulus di berkas berbeda dari rumus paketnya. Jalankan ulang tanpa --periksa.`);
                    continue;
                }
            } else {
                mkdirSync(dirname(out), { recursive: true });
                writeFileSync(out, json);
            }
            console.log(`✓ ${label}: ${topics.map((t) => (t ? t.passes.length : '–')).join(' / ')} nilai lulus`);
        }
    }

    return problems;
}

main()
    .then((problems) => { cleanup(); process.exit(problems ? 1 : 0); })
    .catch((e) => { console.error(e.message); cleanup(); process.exit(1); });

function cleanup() {
    try { ws?.close(); } catch {}
    chrome.kill();
    setTimeout(() => { try { rmSync(profile, { recursive: true, force: true }); } catch {} }, 300);
}
