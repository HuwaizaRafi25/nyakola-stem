/*
 * Mode adegan paket NYAKOLA.
 *
 * Paket modul topik hanya dipakai untuk adegan studionya: adegan 3D (atau gambar mode ringan), angka langsung,
 * dan demo Aru. Tombol kamera paket disembunyikan (adegan tetap bisa diseret dan dicubit); mode ringan diatur
 * dari Studio NYAKOLA lewat perintah light. Langkah belajar, pengatur misi, catatan percobaan, dan penilaian ada di Studio NYAKOLA
 * (halaman induk). Skrip ini tidak pernah menulis progres; hasil uji hanya dilaporkan ke induk, lalu induk
 * mengirimnya ke server yang memeriksa urutan dan menilai.
 *
 * Induk → adegan  {nk:'scene', cmd:'enter', k, mode}      mode: story | A | B | mission
 *                 {nk:'scene', cmd:'set', value}          nilai misi berbentuk angka
 *                 {nk:'scene', cmd:'run'}                 jalankan uji atau misi yang sedang terbuka
 *                 {nk:'scene', cmd:'stop'}
 *                 {nk:'scene', cmd:'prefs', reduced, muted}
 *                 {nk:'scene', cmd:'light', on}           mode ringan (gambar datar) hidup/mati
 * Adegan → induk  {nk:'scene', ev:'ready', k, mode, flat, custom}
 *                 {nk:'scene', ev:'busy', on}
 *                 {nk:'scene', ev:'light', available, on}
 *                 {nk:'scene', ev:'result', k, mode, ok, read, summary, value}
 *                 {nk:'scene', ev:'error', message}
 *
 * __SCENE__ diisi server: {topic (dari 0), mode, origin}.
 */
(function () {
    'use strict';
    var CFG = /*__SCENE__*/ {};
    var TARGET = CFG.origin || '*';
    var MODES = ['story', 'A', 'B', 'mission'];

    /* Paket berjalan di sandbox tanpa origin, jadi penyimpanan asli tidak ada. Penyimpanan di memori cukup. */
    function memoryStorage() {
        var mem = Object.create(null);
        return {
            getItem: function (k) { return k in mem ? mem[k] : null; },
            setItem: function (k, v) { mem[k] = String(v); },
            removeItem: function (k) { delete mem[k]; },
            clear: function () { mem = Object.create(null); },
            key: function (i) { return Object.keys(mem)[i] || null; },
            get length() { return Object.keys(mem).length; }
        };
    }
    ['localStorage', 'sessionStorage'].forEach(function (name) {
        try { Object.defineProperty(window, name, { value: memoryStorage(), configurable: true }); } catch (e) {}
    });

    function post(msg) {
        msg.nk = 'scene';
        try { window.parent.postMessage(msg, TARGET); } catch (e) {}
    }

    var errors = 0;
    window.addEventListener('error', function (e) {
        var message = String((e && e.message) || 'Adegan mengalami galat.');
        if (/ResizeObserver loop/.test(message)) return; // peringatan peramban yang tidak berbahaya
        if (errors++ < 3) post({ ev: 'error', message: message.slice(0, 200) });
    });

    /* Binding global paket (let/const/function) dibaca lewat typeof supaya paket yang berbeda tidak membuat galat. */
    function state() { try { return typeof s !== 'undefined' ? s : null; } catch (e) { return null; } } // eslint-disable-line no-undef
    function hasFn(name) { return typeof window[name] === 'function'; }
    function customMission() { return !hasFn('onMissionSlide'); }

    function text(v) {
        var d = document.createElement('div');
        d.innerHTML = String(v == null ? '' : v);
        return (d.textContent || '').replace(/\s+/g, ' ').trim();
    }
    function num(v) {
        return typeof v === 'number' && isFinite(v) ? (Math.round(v * 100) / 100).toLocaleString('id-ID') : text(v);
    }
    /* Hasil uji di templat paket berupa objek ({metrics}, {read, detail}) atau kalimat biasa. */
    function readOf(x) {
        if (x == null || x === false) return '';
        if (typeof x !== 'object') return text(x).slice(0, 400);
        var parts = [x.read, x.detail, x.msg, x.message].filter(function (v) { return typeof v === 'string' && v.trim(); });
        if (!parts.length && Array.isArray(x.metrics)) {
            parts.push(x.metrics.map(function (m) { return Array.isArray(m) ? text(m[0]) + ' ' + num(m[1]) + ' ' + text(m[2] || '') : ''; }).join(' · '));
        }
        return text(parts.join(' ')).slice(0, 400);
    }
    function summaryOf(x) {
        var out = {};
        if (x == null || x === false) return out;
        if (typeof x !== 'object') {
            var line = text(x);
            if (line) out.hasil = line.slice(0, 80);
            return out;
        }
        if (Array.isArray(x.metrics)) {
            x.metrics.slice(0, 8).forEach(function (m) {
                if (Array.isArray(m) && m.length >= 2) out[text(m[0]).slice(0, 40)] = (num(m[1]) + ' ' + text(m[2] || '')).trim().slice(0, 80);
            });
        }
        if (!Object.keys(out).length) {
            Object.keys(x).forEach(function (key) {
                var v = x[key];
                if (Object.keys(out).length >= 8 || ['string', 'number', 'boolean'].indexOf(typeof v) < 0) return;
                var shown = typeof v === 'number' ? num(v) : text(v);
                if (shown && shown.length <= 80) out[key.slice(0, 40)] = shown;
            });
        }
        return out;
    }

    /* ---------- Hanya adegan yang tampil ---------- */
    function isolate() {
        var scene = document.querySelector('.scene');
        if (!scene) return null;
        var card = scene.closest('.card') || scene.parentElement;
        var keep = [card];
        var panel = document.getElementById('panelCT');
        if (active && active.mode === 'mission' && customMission() && panel) keep.push(panel);
        Array.prototype.forEach.call(document.querySelectorAll('.nk-off, .nk-path, .nk-card'), function (el) {
            el.classList.remove('nk-off', 'nk-path', 'nk-card');
        });
        keep.forEach(function (el) {
            var node = el;
            while (node && node !== document.body && node.parentElement) {
                var parent = node.parentElement;
                Array.prototype.forEach.call(parent.children, function (sib) {
                    if (sib === node || /^(SCRIPT|STYLE|LINK)$/.test(sib.tagName)) return;
                    if (keep.some(function (k) { return sib === k || sib.contains(k); })) return;
                    sib.classList.add('nk-off');
                });
                if (parent !== document.body) parent.classList.add('nk-path');
                node = parent;
            }
        });
        card.classList.add('nk-card');
        return card;
    }

    /* ---------- Langkah yang sedang dibuka ---------- */
    var active = null;   // {k, mode, sig}
    var running = false;
    var timer = 0;

    function topic() {
        var st = state();
        return st && active && st.topics ? st.topics[active.k] : null;
    }
    function signature(t) {
        return JSON.stringify([t.trialA || null, t.trialB || null, t.missionLast || null, t.missionTries || 0]);
    }
    function idle() {
        running = false;
        clearTimeout(timer);
        post({ ev: 'busy', on: false });
    }
    function check() {
        if (!running || !active) return;
        var t = topic();
        if (!t) return;
        var sig = signature(t);
        if (sig === active.sig) return;
        active.sig = sig;
        var result = null;
        if (active.mode === 'A' || active.mode === 'B') {
            var trial = t['trial' + active.mode];
            if (trial) result = { ok: true, read: readOf(trial), summary: summaryOf(trial) };
        } else if (active.mode === 'mission' && t.missionLast) {
            var ml = t.missionLast;
            result = {
                ok: typeof ml.ok === 'boolean' ? ml.ok : !!t.missionPassed,
                read: readOf(ml),
                summary: summaryOf(ml),
                value: t.missionVal
            };
        }
        if (!result) return;
        idle();
        post(Object.assign({ ev: 'result', k: active.k, mode: active.mode }, result));
    }

    /* ---------- Kamera dan mode ringan ---------- */
    var CAMERA = /\b(world|bench)\??\.(turn|zoom|setPreset|move|front|reset)\(|\btestCT\(/;
    var LIGHT_ON = /manual2d\s*=\s*true|flatMode\s*=\s*true/;
    var LIGHT_OFF = /manual2d\s*=\s*false|flatMode\s*=\s*false/;
    var LIGHT_FLIP = /flat\s*=\s*!flat/;
    var lastLight = '';

    function clickables() {
        return Array.prototype.filter.call(document.querySelectorAll('button[onclick]'), function (b) {
            return b.getAttribute('onclick');
        });
    }
    /** Sembunyikan tombol kamera dan tombol mode ringan milik paket; baris yang jadi kosong ikut disembunyikan. */
    function tidyTools() {
        var rows = [];
        clickables().forEach(function (b) {
            var o = b.getAttribute('onclick');
            if (CAMERA.test(o) || LIGHT_ON.test(o) || LIGHT_OFF.test(o) || LIGHT_FLIP.test(o)) {
                b.classList.add('nk-cam');
                if (b.parentElement && rows.indexOf(b.parentElement) < 0) rows.push(b.parentElement);
            }
        });
        rows.forEach(function (row) {
            var node = row;
            while (node && node !== document.body && !node.classList.contains('scene') && !node.classList.contains('nk-card')) {
                var left = Array.prototype.some.call(node.children, function (c) {
                    return !c.classList.contains('nk-cam') && c.tagName !== 'SMALL' && c.tagName !== 'SCRIPT';
                });
                if (left) break;
                node.classList.add('nk-cam');
                node = node.parentElement;
            }
        });
    }
    function lightState() {
        var list = clickables();
        for (var i = 0; i < list.length; i++) {
            var o = list[i].getAttribute('onclick');
            if (LIGHT_FLIP.test(o)) return { available: true, on: /3D/.test(list[i].textContent), button: list[i] };
            if (LIGHT_OFF.test(o)) return { available: true, on: true, button: list[i] };
            if (LIGHT_ON.test(o)) return { available: true, on: false, button: list[i] };
        }
        return { available: false, on: false, button: null };
    }
    function reportLight() {
        var l = lightState();
        var key = l.available + ':' + l.on;
        if (key === lastLight) return;
        lastLight = key;
        post({ ev: 'light', available: l.available, on: l.on });
    }
    function setLight(on) {
        var l = lightState();
        if (!l.available || l.on === !!on || running) return;
        try { l.button.click(); } catch (e) {}
        afterPaint();
    }
    function afterPaint() {
        tidyTools();
        reportLight();
        reportLayout();
    }

    /**
     * Kartu Aru di paket menghitung keadaan tombol ← dan → hanya saat kartunya digambar, padahal langkahnya berganti
     * tanpa menggambar ulang. Keadaannya diselaraskan di sini supaya siswa selalu bisa mundur satu langkah.
     */
    function syncAru() {
        var label = document.getElementById('aruStepLbl');
        var found = label && /(\d+)\s*\/\s*(\d+)/.exec(label.textContent);
        if (!found) return;
        [['aruStepMove(-1)', 'Langkah sebelumnya', +found[1] <= 1], ['aruStepMove(1)', 'Langkah berikutnya', +found[1] >= +found[2]]].forEach(function (row) {
            var b = document.querySelector('button[onclick="' + row[0] + '"]');
            if (!b) return;
            b.disabled = row[2];
            b.title = row[1];
            b.setAttribute('aria-label', row[1]);
            b.classList.add('nk-aru-step');
        });
    }

    function afterRender() {
        syncAru();
        var card = isolate();
        if (active) document.body.setAttribute('data-nk-mode', active.mode);
        check();
        tidyTools();
        reportLight();
        reportLayout();
        return card;
    }

    function wrap(name, after) {
        var original = window[name];
        if (typeof original !== 'function' || original.nkWrapped) return;
        var wrapped = function () {
            var out = original.apply(this, arguments);
            after();
            return out;
        };
        wrapped.nkWrapped = true;
        window[name] = wrapped;
    }

    function stopMotion() {
        try { if (hasFn('stopAllMotion')) window.stopAllMotion(); } catch (e) {}
    }

    function enter(k, mode) {
        var st = state();
        if (!st || !st.topics || !hasFn('openTopic')) {
            post({ ev: 'error', message: 'Adegan paket ini tidak dikenali.' });
            return;
        }
        if (running) idle();
        stopMotion();
        k = Math.max(0, Math.min(st.topics.length - 1, parseInt(k, 10) || 0));
        mode = MODES.indexOf(mode) >= 0 ? mode : 'story';
        st.topics[k].learnDone = true;
        active = { k: k, mode: mode, sig: '' };
        document.body.setAttribute('data-nk-mode', mode);
        window.openTopic(k, mode);
        var card = afterRender();
        post({
            ev: 'ready',
            k: k,
            mode: mode,
            flat: !(card && card.querySelector('.scene canvas')),
            custom: mode === 'mission' && customMission()
        });
    }

    function runActive() {
        var t = topic();
        if (!t || running || ['A', 'B', 'mission'].indexOf(active.mode) < 0) return;
        if (active.mode === 'mission') t.missionLast = null;
        else t['trial' + active.mode] = null;
        active.sig = signature(t);
        running = true;
        post({ ev: 'busy', on: true });
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (!running) return;
            idle();
            post({ ev: 'error', message: 'Uji belum selesai. Jalankan sekali lagi.' });
        }, 45000);
        try {
            if (hasFn('runStudentTrial')) window.runStudentTrial();
            else if (hasFn('runTrial')) window.runTrial(active.mode);
            else if (hasFn('run')) window.run();
            else throw new Error('Adegan ini tidak punya uji yang bisa dijalankan.');
        } catch (e) {
            idle();
            post({ ev: 'error', message: String(e.message || e).slice(0, 200) });
        }
    }

    function setValue(value) {
        if (!active || active.mode !== 'mission' || running || !hasFn('onMissionSlide')) return;
        var v = Number(value);
        if (isFinite(v)) window.onMissionSlide(v);
    }

    /** Panduan Aru: memutar demo langkah Amati milik paket (templat bab: aruReopen; templat Teknologi: demo). */
    function guide() {
        if (!active || active.mode !== 'story') return;
        try {
            if (hasFn('aruReopen')) window.aruReopen();
            else if (hasFn('demo')) window.demo();
        } catch (e) {
            post({ ev: 'error', message: String(e.message || e).slice(0, 200) });
        }
    }

    /** Tinggi baris kamera dan angka di bawah adegan, supaya Bara dan video di halaman tidak menutupinya. */
    var lastBottom = -1;
    function reportLayout() {
        var scene = document.querySelector('.nk-card > .scene') || document.querySelector('.scene');
        if (!scene) return;
        var bottom = Math.max(0, Math.round(window.innerHeight - scene.getBoundingClientRect().bottom));
        if (bottom === lastBottom) return;
        lastBottom = bottom;
        post({ ev: 'layout', bottom: bottom });
    }

    function prefs(d) {
        var st = state();
        if (!st || !st.a11y) return;
        if ('reduced' in d) st.a11y.reduced = !!d.reduced;
        if ('muted' in d) {
            st.a11y.muted = !!d.muted;
            if (st.a11y.muted) { try { window.speechSynthesis.cancel(); } catch (e) {} }
        }
    }

    window.addEventListener('message', function (e) {
        if (e.source !== window.parent) return;
        var d = e.data;
        if (!d || d.nk !== 'scene' || typeof d.cmd !== 'string') return;
        if (d.cmd === 'enter') enter(d.k, d.mode);
        else if (d.cmd === 'set') setValue(d.value);
        else if (d.cmd === 'run') runActive();
        else if (d.cmd === 'stop') { stopMotion(); if (running) idle(); }
        else if (d.cmd === 'prefs') prefs(d);
        else if (d.cmd === 'guide') guide();
        else if (d.cmd === 'light') setLight(!!d.on);
    });

    function start() {
        document.body.classList.add('nk-scene');
        // Panduan bawaan paket berupa dialog modal yang membuat adegan tidak bisa disentuh. Panduan ada di Studio NYAKOLA.
        if (hasFn('openGuide')) window.openGuide = function () {};
        Array.prototype.forEach.call(document.querySelectorAll('dialog[open]'), function (d) { try { d.close(); } catch (e) {} });
        var st = state();
        if (CFG.slow && st && st.a11y && st.a11y.speed === 1) st.a11y.speed = 0.85;
        wrap('render', afterRender);
        wrap('save', check);
        wrap('paintStage', afterPaint);
        wrap('updateAruDom', syncAru);
        enter(CFG.topic || 0, CFG.mode || 'story');
        window.addEventListener('resize', function () { reportLayout(); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
