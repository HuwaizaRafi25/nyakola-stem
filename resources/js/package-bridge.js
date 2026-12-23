/*
 * Jembatan paket modul NYAKOLA.
 * Disisipkan di awal paket HTML saat disajikan. Paket berjalan di iframe ber-sandbox
 * (origin terisolasi), jadi localStorage aslinya tidak tersedia. Jembatan ini:
 *  1. menyediakan localStorage pengganti yang berisi progres siswa dari akunnya;
 *  2. mengirim setiap perubahan progres ke halaman NYAKOLA lewat postMessage,
 *     beserta "langkah sekarang" yang dihitung dari progres itu;
 *  3. menerima perintah dari halaman NYAKOLA (ke langkah berikutnya, ulangi modul, panduan);
 *  4. memainkan nada pendek untuk aksi penting (uji, misi, soal) bila siswa mengizinkan.
 * Parameter __CONFIG__ diisi server; __STATE__ diisi halaman pemutar.
 *
 * Kontrak paket (lihat resources/module-kit): state global `s` dengan diag, post, topics[3]
 * (learnDone, pred, trialA, trialB, cmpChecked, missionPassed, refChecked, quizChecked),
 * serta LESSONS, TITLES, goMain(), openTopic(), confirmResetAll(), render().
 */
(function () {
    var CONFIG = /*__CONFIG__*/ {};
    var INITIAL = /*__STATE__*/ null;
    window.NYAKOLA_FLOW = { staff: !!CONFIG.staff, art: CONFIG.art || '' }; // dibaca package-flow.js
    var KEY = CONFIG.storeKey;
    var mem = Object.create(null);

    // Langkah lebih pelan untuk siswa yang memilih "ingin pelan-pelan" saat pendaftaran:
    // petunjuk misi muncul setelah 1 percobaan (bukan 2) dan suara Aru sedikit lebih lambat.
    window.NYAKOLA_SLOW = !!CONFIG.slow;

    if (INITIAL && KEY) {
        try { mem[KEY] = JSON.stringify(INITIAL); } catch (e) {}
    }

    function post(msg) {
        try { window.parent.postMessage(Object.assign({ source: 'nyakola-package' }, msg), '*'); } catch (e) {}
    }

    /* ---------- Langkah sekarang ---------- */
    function lessons() { try { return LESSONS; } catch (e) { return null; } } // eslint-disable-line no-undef
    function titles() { try { return TITLES; } catch (e) { return ['Topik 1', 'Topik 2', 'Topik 3']; } } // eslint-disable-line no-undef
    var ROMAN = ['I', 'II', 'III'];

    function quizIds(k) {
        var L = lessons();
        return L && L[k] && L[k].quiz ? L[k].quiz.map(function (q) { return q.id; }) : [];
    }

    // Urutan langkah di dalam satu topik, sama persis dengan urutan sub-tab paket.
    var TOPIC_STEPS = [
        ['learn', function (t) { return !!t.learnDone; }, 'Baca materinya sampai akhir'],
        ['story', function (t) { return t.pred !== null && t.pred !== undefined; }, 'Tebak dulu apa yang akan terjadi'],
        ['A', function (t) { return !!t.trialA; }, 'Jalankan Uji A di studio'],
        ['B', function (t) { return !!t.trialB; }, 'Jalankan Uji B di studio'],
        ['compare', function (t) { return !!t.cmpChecked; }, 'Bandingkan hasil Uji A dan B'],
        ['mission', function (t) { return !!t.missionPassed; }, 'Selesaikan misi mandiri'],
        ['mission', function (t) { return !!t.refChecked; }, 'Jawab pertanyaan refleksi misi'],
        ['quiz', function (t, k) { return quizIds(k).every(function (id) { return t.quizChecked && t.quizChecked[id]; }); }, 'Kerjakan 5 soal latihan topik ini']
    ];

    function evalPost(st) {
        try {
            var res = evalPhase(POST_Q, st.post); // eslint-disable-line no-undef
            var missions = st.topics.every(function (t) { return t.missionPassed; });
            return { pct: res.pct, cbm: res.cbm, critical: res.criticalTags.length, passed: res.pct >= 70 && res.cbm >= 85 && res.criticalTags.length === 0 && missions, missions: missions };
        } catch (e) { return null; }
    }

    function guide(st) {
        if (!st || !st.topics) return null;
        var units = 0, total = 2 + 3 * TOPIC_STEPS.length, next = null;
        var T = titles();
        if ((st.diag && st.diag.done) || (st.opened && st.opened.diag)) units++;
        else next = { go: 'diag', text: 'Kerjakan cek awal: 5 soal singkat, tidak dinilai.' };

        st.topics.forEach(function (t, k) {
            TOPIC_STEPS.forEach(function (step) {
                if (step[1](t, k)) { units++; return; }
                if (!next) next = { go: 'topic', k: k, mode: step[0], text: step[2] + ' — Topik ' + ROMAN[k] + ', ' + T[k] + '.' };
            });
        });

        var result = st.post && st.post.done ? evalPost(st) : null;
        if (result) units++;
        if (!next) {
            if (!result) next = { go: 'post', text: 'Kerjakan Evaluasi: 10 soal dari ketiga topik.' };
            else if (!result.passed) next = { go: 'summary', text: 'Evaluasi belum mencapai syarat Paham. Lihat bagian yang keliru, pelajari lagi, lalu ulangi Evaluasi.' };
            else next = { go: 'exam', text: 'Kamu sudah Paham modul ini. Langkah berikutnya: Ujian Ketuntasan.' };
        }
        return { next: next, pct: Math.round(units / total * 100), passed: !!(result && result.passed), post: result, stage: st.mainStage || 0 };
    }

    function current() {
        try { return JSON.parse(mem[KEY]); } catch (e) { return null; }
    }

    function goTo(n) {
        try {
            if (!n) return;
            if (n.go === 'diag') goMain(1); // eslint-disable-line no-undef
            else if (n.go === 'topic') {
                openTopic(n.k, n.mode); // eslint-disable-line no-undef
            } else if (n.go === 'post') goMain(3); // eslint-disable-line no-undef
            else goMain(4); // eslint-disable-line no-undef
        } catch (e) {}
    }

    // Tombol utama di halaman awal paket memakai ini: langsung ke langkah yang belum selesai.
    window.NYAKOLA_NEXT = function () { var g = guide(current()); goTo(g && g.next); };

    /* ---------- Nada aksi ---------- */
    var soundOn = CONFIG.sound !== false;
    var actx = null;
    function audio() {
        if (!actx) { try { actx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { return null; } }
        if (actx.state === 'suspended') { try { actx.resume(); } catch (e) {} }
        return actx;
    }
    document.addEventListener('pointerdown', function () { if (soundOn) audio(); }, true);
    var SFX = {
        tap: [[660, 0, 0.07]],
        trial: [[523, 0, 0.09], [659, 0.07, 0.12]],
        ok: [[659, 0, 0.1], [880, 0.08, 0.18]],
        no: [[392, 0, 0.12, 'triangle'], [330, 0.1, 0.2, 'triangle']],
        done: [[523, 0, 0.1], [659, 0.09, 0.1], [784, 0.18, 0.26]],
        big: [[523, 0, 0.12], [659, 0.11, 0.12], [784, 0.22, 0.12], [1047, 0.33, 0.4]]
    };
    function play(name) {
        if (!soundOn || !SFX[name]) return;
        var c = audio(); if (!c) return;
        var t0 = c.currentTime + 0.01;
        SFX[name].forEach(function (n) {
            var o = c.createOscillator(), g = c.createGain();
            o.type = n[3] || 'sine';
            o.frequency.value = n[0];
            g.gain.setValueAtTime(0.0001, t0 + n[1]);
            g.gain.exponentialRampToValueAtTime(0.07, t0 + n[1] + 0.015);
            g.gain.exponentialRampToValueAtTime(0.0001, t0 + n[1] + n[2]);
            o.connect(g); g.connect(c.destination);
            o.start(t0 + n[1]); o.stop(t0 + n[1] + n[2] + 0.05);
        });
    }
    var RANK = { tap: 1, trial: 2, no: 3, ok: 3, done: 4, big: 5 };
    function soundFor(prev, st) {
        if (!prev || !st || !st.topics || !prev.topics) return null;
        var best = null;
        function pick(n) { if (!best || RANK[n] > RANK[best]) best = n; }
        var L = lessons();
        st.topics.forEach(function (t, k) {
            var p = prev.topics[k] || {};
            if (t.learnDone && !p.learnDone) pick('tap');
            if ((t.trialA && !p.trialA) || (t.trialB && !p.trialB)) pick('trial');
            if (t.cmpChecked && !p.cmpChecked && L && L[k]) pick(t.cmpAns === L[k].cmpAns ? 'ok' : 'no');
            if ((t.missionTries || 0) > (p.missionTries || 0)) pick(t.missionPassed && !p.missionPassed ? 'ok' : (t.missionPassed ? 'tap' : 'no'));
            if (t.refChecked && !p.refChecked) pick('tap');
            if (L && L[k] && L[k].quiz) {
                L[k].quiz.forEach(function (q) {
                    if (t.quizChecked && t.quizChecked[q.id] && !(p.quizChecked && p.quizChecked[q.id])) pick(t.quizAns[q.id] === q.ans ? 'ok' : 'no');
                });
            }
            try { if (topicComplete(k) && !wasComplete[k]) pick('done'); } catch (e) {} // eslint-disable-line no-undef
        });
        var pa = prev.diag ? Object.keys(prev.diag.answers || {}).length : 0;
        var na = st.diag ? Object.keys(st.diag.answers || {}).length : 0;
        if (na > pa) pick('tap');
        if (st.diag && st.diag.done && !(prev.diag && prev.diag.done)) pick('done');
        if (st.post && st.post.done && !(prev.post && prev.post.done)) {
            var r = evalPost(st);
            pick(r && r.passed ? 'big' : 'done');
        }
        return best;
    }
    var wasComplete = [false, false, false];
    function snapshotComplete() {
        try { wasComplete = [0, 1, 2].map(function (k) { return !!topicComplete(k); }); } catch (e) {} // eslint-disable-line no-undef
    }

    /* ---------- localStorage pengganti ---------- */
    var timer = null;
    var firstWrite = true; // paket selalu menyimpan sekali saat pertama dirender; itu bukan kegiatan belajar
    var prevState = INITIAL;
    function scheduleSync() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var st = current();
            if (st) post({ type: 'state', state: st, guide: guide(st) });
        }, 700);
    }
    function onStateWrite() {
        var st = current();
        var snd = soundFor(prevState, st);
        if (snd) play(snd);
        prevState = st;
        snapshotComplete();
        post({ type: 'guide', guide: guide(st) });
    }

    var shim = {
        getItem: function (k) { return Object.prototype.hasOwnProperty.call(mem, k) ? mem[k] : null; },
        setItem: function (k, v) {
            var value = String(v);
            if (k !== KEY && value.length > 200000) return; // gambar unggahan pengembang tidak disimpan
            if (k === KEY && firstWrite && !INITIAL && CONFIG.slow) {
                try { var o = JSON.parse(value); if (o && o.a11y && o.a11y.speed === 1) { o.a11y.speed = 0.85; value = JSON.stringify(o); try { s.a11y.speed = 0.85; } catch (e) {} } } catch (e) {} // eslint-disable-line no-undef
            }
            var changed = mem[k] !== value;
            mem[k] = value;
            if (k !== KEY) return;
            if (firstWrite) {
                firstWrite = false;
                prevState = current();
                snapshotComplete();
                post({ type: 'guide', guide: guide(prevState) });
                if (INITIAL) return;
            }
            if (changed) { onStateWrite(); scheduleSync(); }
        },
        removeItem: function (k) { delete mem[k]; },
        clear: function () { mem = Object.create(null); },
        key: function (i) { return Object.keys(mem)[i] || null; },
        get length() { return Object.keys(mem).length; }
    };
    try { Object.defineProperty(window, 'localStorage', { value: shim, configurable: true }); } catch (e) {}

    /* ---------- Perintah dari halaman NYAKOLA ---------- */
    var savedLabel = CONFIG.signedIn ? 'Progres tersimpan di akunmu' : 'Progres tersimpan di perangkat ini. Masuk agar tersimpan di akunmu.';
    window.addEventListener('message', function (ev) {
        if (ev.source !== window.parent || !ev.data || ev.data.source !== 'nyakola-shell') return;
        var d = ev.data;
        if (d.type === 'saved') {
            var el = document.getElementById('storageInfo');
            if (el) el.textContent = savedLabel;
        } else if (d.type === 'sound') {
            soundOn = !!d.on;
            if (soundOn && d.preview) play('ok');
        } else if (d.type === 'next') {
            var g = guide(current());
            goTo(g && g.next);
        } else if (d.type === 'stage') {
            try { goMain(d.stage); } catch (e) {} // eslint-disable-line no-undef
        } else if (d.type === 'a11y') {
            // Kontrolnya ada di widget aksesibilitas pemutar; kotak centang paket (tersembunyi) tetap menjadi pengubah aslinya.
            [['optReduce', d.reduced], ['optHC', d.hc], ['optDys', d.dys]].forEach(function (o) {
                var box = document.getElementById(o[0]);
                if (!box || box.checked === !!o[1]) return;
                box.checked = !!o[1];
                box.dispatchEvent(new Event('change'));
            });
            var main = document.querySelector('main');
            if (main) main.style.zoom = d.scale && d.scale !== 1 ? d.scale : '';
        } else if (d.type === 'text') {
            var content = document.getElementById('content');
            post({ type: 'text', text: content ? content.innerText : '' });
        } else if (d.type === 'reset') {
            try { confirmResetAll(); } catch (e) {} // eslint-disable-line no-undef
        }
    });

    function tidy() {
        var info = document.getElementById('storageInfo');
        if (info) info.textContent = savedLabel;
        post({ type: 'ready', guide: guide(current()) });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tidy);
    else tidy();
    window.addEventListener('load', function () { post({ type: 'guide', guide: guide(current()) }); });
})();
