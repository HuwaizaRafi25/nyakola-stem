/*
 * Studio NYAKOLA untuk modul topik (learn/topic-studio.blade.php).
 *
 * Kerangka studio ada di halaman: langkah, penilaian, data, Bara. Adegan paket tampil di iframe mode adegan
 * (resources/js/package-scene.js) dan dikendalikan lewat postMessage {nk:'scene', cmd}. Setiap langkah dinilai
 * server (TopicStepController); halaman ini tidak pernah memegang kunci jawaban sebelum siswa menjawab.
 */
(function () {
    'use strict';

    var STEPS = ['amati', 'A', 'B', 'bandingkan', 'misi', 'refleksi'];
    var MODE = { amati: 'story', A: 'A', B: 'B', bandingkan: 'B', misi: 'mission', refleksi: 'mission' };
    var LABEL = { amati: 'Amati', A: 'Coba', B: 'Coba', bandingkan: 'Bandingkan', misi: 'Misi', refleksi: 'Refleksi', baca: 'Baca dulu' };

    function isNum(v) { return v !== null && v !== '' && !isNaN(Number(v)); }
    function csrf() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }
    function reducedMotion() {
        try {
            var saved = JSON.parse(localStorage.getItem('nyakola_a11y') || '{}');
            if (saved.reducedMotion) return true;
        } catch (e) {}
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }
    /**
     * Mode ringan (gambar datar, bukan 3D): pilihan siswa disimpan di perangkat. Tanpa pilihan, mode ringan
     * dinyalakan sendiri saat hemat data aktif atau memori perangkat ≤ 2 GB.
     */
    function lightPreference() {
        try {
            var saved = localStorage.getItem('nyakola_studio_light');
            if (saved === '1') return true;
            if (saved === '0') return false;
        } catch (e) {}
        var c = navigator.connection;
        return !!((c && c.saveData) || (navigator.deviceMemory && navigator.deviceMemory <= 2));
    }
    /** Ringkasan uji yang tersimpan di server ({label: nilai}) menjadi bacaan yang sama bentuknya dengan hasil adegan. */
    function storedReading(summary) {
        if (!summary || typeof summary !== 'object') return null;
        var clean = {};
        Object.keys(summary).forEach(function (key) {
            if (key !== 'selesai') clean[key] = summary[key];
        });
        return { read: '', summary: clean };
    }

    window.nyakolaTopicStudio = function (cfg) {
        var s0 = cfg.state || {};
        var fb = cfg.feedback || {};
        var control = cfg.control || { type: 'custom' };
        var start = control.type === 'range'
            ? (isNum(s0.missionVal) ? Number(s0.missionVal) : Number(control.start))
            : null;

        return {
            cfg: cfg,
            tab: 'langkah',
            a11yOpen: false,
            step: 'amati',
            ready: false,
            busy: false,
            flat: false,
            lightAvailable: false,
            lightOn: false,
            custom: false,
            big: false,
            saving: false,
            sceneMode: null,
            sceneError: '',
            stepError: '',
            overlayBottom: 12,
            videoOpen: false,
            videoIdx: 0,
            t: {
                pred: s0.pred,
                trialA: s0.trialA,
                trialB: s0.trialB,
                cmpChecked: !!s0.cmpChecked,
                missionPassed: !!s0.missionPassed,
                missionTries: Number(s0.missionTries || 0),
                refChecked: !!s0.refChecked
            },
            feedback: {
                tests: { A: (fb.tests && fb.tests.A) || null, B: (fb.tests && fb.tests.B) || null },
                cmp: fb.cmp || null,
                ref: fb.ref || null
            },
            readings: { A: storedReading(s0.trialA), B: storedReading(s0.trialB), mission: null },
            log: [],
            predChoice: isNum(s0.pred) ? Number(s0.pred) : null,
            cmpChoice: fb.cmp ? fb.cmp.choice : null,
            refChoice: fb.ref ? fb.ref.choice : null,
            missionValue: start,
            missionMessage: '',
            pendingRun: null,
            pendingGuide: false,

            init: function () {
                var self = this;
                this.step = cfg.mustRead ? 'baca' : this.firstOpen();
                if (this.t.missionPassed) this.missionMessage = 'Misi topik ini sudah berhasil.';

                window.addEventListener('message', function (e) { self.onMessage(e); });
                var previousSync = window.nyakolaSyncMotion;
                window.nyakolaSyncMotion = function (reduced) {
                    if (typeof previousSync === 'function') previousSync(reduced);
                    self.post({ cmd: 'prefs', reduced: !!reduced });
                };
                document.addEventListener('visibilitychange', function () {
                    if (document.hidden) self.post({ cmd: 'stop' });
                });
                window.addEventListener('pagehide', function () {
                    self.post({ cmd: 'stop' });
                    try { window.speechSynthesis.cancel(); } catch (err) {}
                });

                // Bara membaca keadaan studio siswa saat ini.
                window.getNyakolaSimSnapshot = function () {
                    return {
                        modul: cfg.code,
                        topik: cfg.topic,
                        judul_topik: cfg.topicTitle,
                        langkah: LABEL[self.step] || self.step,
                        tebakan: self.predChoice,
                        uji_a: self.readings.A,
                        uji_b: self.readings.B,
                        misi_nilai: self.missionValue,
                        misi_berhasil: self.t.missionPassed,
                        misi_percobaan: self.t.missionTries
                    };
                };

                // Iframe yang gagal dimuat tidak boleh menjadi jalan buntu.
                setTimeout(function () {
                    if (!self.ready && !self.sceneError) {
                        self.sceneError = 'Studio belum termuat. Periksa koneksi, lalu muat ulang studio.';
                    }
                }, 25000);
            },

            /* ---------- Langkah ---------- */
            firstOpen: function () {
                if (!this.t.trialA) return 'amati';
                if (!this.t.trialB) return 'B';
                if (!this.isDone('bandingkan')) return 'bandingkan';
                if (!this.t.missionPassed) return 'misi';
                return 'refleksi';
            },
            isDone: function (step) {
                switch (step) {
                    case 'amati': return !!this.t.trialA;
                    case 'A': return !!this.t.trialA;
                    case 'B': return !!this.t.trialB;
                    case 'bandingkan': return this.t.cmpChecked || !!this.feedback.cmp;
                    case 'misi': return this.t.missionPassed;
                    case 'refleksi': return this.t.refChecked || !!this.feedback.ref;
                }
                return false;
            },
            canOpen: function (step) {
                if (cfg.mustRead) return false;
                if (cfg.preview) return true;
                var open = this.firstOpen();
                if (step === 'A' && open === 'amati') return true;
                return STEPS.indexOf(step) <= STEPS.indexOf(open);
            },
            go: function (step) {
                if (!this.canOpen(step)) return;
                this.step = step;
                this.stepError = '';
                this.tab = 'langkah';
                this.enterScene();
                if (this.$refs.panel) this.$refs.panel.scrollTop = 0;
            },
            get goalLabel() { return LABEL[this.step] || 'Studio'; },
            get goalText() {
                if (this.step === 'baca') return 'Baca materi topik ini dulu, lalu buktikan di studio.';
                if (this.step === 'refleksi' && this.isDone('refleksi')) return cfg.goals.selesai;
                return cfg.goals[this.step] || '';
            },
            get predLocked() { return !!this.t.trialA; },

            /* ---------- Adegan ---------- */
            post: function (msg) {
                var frame = this.$refs.scene;
                if (!frame || !frame.contentWindow) return;
                msg.nk = 'scene';
                // Iframe bersandbox tanpa allow-same-origin beroriginkan "null", jadi alamat tujuan tidak bisa dipersempit.
                frame.contentWindow.postMessage(msg, '*');
            },
            enterScene: function () {
                if (!this.ready || this.step === 'baca') return;
                var mode = MODE[this.step] || 'story';
                if (mode !== this.sceneMode) this.post({ cmd: 'enter', k: cfg.topic - 1, mode: mode });
                else if (mode === 'mission') this.sendValue();
            },
            onMessage: function (e) {
                var frame = this.$refs.scene;
                if (!frame || e.source !== frame.contentWindow) return;
                var d = e.data;
                if (!d || d.nk !== 'scene') return;
                if (d.ev === 'ready') {
                    var first = !this.ready;
                    this.ready = true;
                    this.sceneError = '';
                    this.sceneMode = d.mode;
                    this.flat = !!d.flat;
                    this.custom = !!d.custom;
                    if (first) this.post({ cmd: 'prefs', reduced: reducedMotion() });
                    if (d.mode === 'mission') this.sendValue();
                    if (this.pendingRun && d.mode === this.pendingRun) {
                        this.pendingRun = null;
                        this.post({ cmd: 'run' });
                    } else if (this.pendingGuide && d.mode === 'story') {
                        this.pendingGuide = false;
                        this.post({ cmd: 'guide' });
                    } else if (d.mode !== (MODE[this.step] || 'story') && this.step !== 'baca') {
                        this.enterScene();
                    }
                } else if (d.ev === 'light') {
                    this.lightAvailable = !!d.available;
                    this.lightOn = !!d.on;
                    if (this.lightAvailable && lightPreference() !== this.lightOn) this.post({ cmd: 'light', on: lightPreference() });
                } else if (d.ev === 'busy') {
                    this.busy = !!d.on;
                } else if (d.ev === 'layout') {
                    this.overlayBottom = Math.max(12, Math.round(Number(d.bottom) || 0) + 52);
                } else if (d.ev === 'result') {
                    this.onResult(d);
                } else if (d.ev === 'error') {
                    this.busy = false;
                    if (this.ready) this.stepError = d.message || 'Studio mengalami kendala. Coba jalankan sekali lagi.';
                    else this.sceneError = d.message || 'Studio tidak bisa dimuat.';
                }
            },
            // Di ponsel, grafik 2D lebih pendek dari panggung: Bara ditaruh di ruang kosong di atas grafik
            // supaya tidak menutupi sumbu. Di adegan 3D dan layar lebar, Bara tetap di atas baris angka.
            baraStyle: function () {
                var wrap = this.$refs.bara, scene = this.$refs.scene;
                if (this.flat && window.innerWidth < 1024 && wrap && wrap.offsetParent && scene) {
                    var top = scene.getBoundingClientRect().top - wrap.offsetParent.getBoundingClientRect().top;
                    return 'top: ' + Math.round(top + 92) + 'px; bottom: auto';
                }
                return 'bottom: ' + this.overlayBottom + 'px';
            },
            reloadScene: function () {
                this.ready = false;
                this.sceneError = '';
                this.sceneMode = null;
                var frame = this.$refs.scene;
                if (frame) frame.src = cfg.sceneUrl;
            },
            showStage: function () {
                if (window.innerWidth >= 1024 || !this.$refs.stage) return;
                this.$refs.stage.scrollIntoView({ behavior: reducedMotion() ? 'auto' : 'smooth', block: 'start' });
            },

            /* ---------- Amati dan tebak ---------- */
            startTrials: function () {
                var self = this;
                if (this.predChoice !== null && !this.predLocked && this.predChoice !== this.t.pred) {
                    this.send(cfg.urls.predict, { choice: this.predChoice }).then(function (res) {
                        if (res && res.ok) self.t.pred = self.predChoice;
                    });
                }
                this.step = 'A';
                this.stepError = '';
                this.enterScene();
            },

            /* ---------- Uji A dan B ---------- */
            trialDone: function (which) { return !!this.t['trial' + which]; },
            runTrial: function (which) {
                if (this.busy || !this.ready) return;
                this.stepError = '';
                if (this.sceneMode !== which) {
                    this.post({ cmd: 'enter', k: cfg.topic - 1, mode: which });
                    this.pendingRun = which;
                } else {
                    this.post({ cmd: 'run' });
                }
                this.showStage();
            },

            /* ---------- Misi ---------- */
            formatValue: function (v) {
                if (!isNum(v)) return '–';
                var step = Number(control.step || 1);
                var decimals = step % 1 === 0 ? 0 : Math.min(3, String(step).split('.')[1].length);
                return Number(v).toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
            },
            sendValue: function () {
                if (control.type !== 'range' || !isNum(this.missionValue)) return;
                if (this.sceneMode === 'mission') this.post({ cmd: 'set', value: Number(this.missionValue) });
            },
            runMission: function () {
                if (this.busy || !this.ready || this.t.missionPassed) return;
                this.stepError = '';
                if (this.sceneMode !== 'mission') {
                    this.post({ cmd: 'enter', k: cfg.topic - 1, mode: 'mission' });
                    this.pendingRun = 'mission';
                } else {
                    this.sendValue();
                    this.post({ cmd: 'run' });
                }
                this.showStage();
            },

            /* ---------- Hasil dari adegan ---------- */
            onResult: function (d) {
                var self = this;
                var reading = { read: d.read || '', summary: d.summary || {} };
                if (d.mode === 'A' || d.mode === 'B') {
                    var which = d.mode;
                    this.readings[which] = reading;
                    this.log.push({ key: 'u' + which + this.log.length, label: 'Uji ' + which, read: reading.read, detail: reading.read ? '' : this.detail(reading.summary) });
                    this.send(which === 'A' ? cfg.urls.trialA : cfg.urls.trialB, { summary: reading.summary }).then(function (res) {
                        if (!res || !res.ok) return;
                        self.t['trial' + which] = Object.keys(reading.summary).length ? reading.summary : { selesai: '1' };
                        self.feedback.tests[which] = res.data.result || null;
                    });
                } else if (d.mode === 'mission') {
                    this.readings.mission = reading;
                    var value = control.type === 'range' ? Number(this.missionValue) : (d.value === undefined ? null : d.value);
                    // Misi pilihan mengirim larik pilihannya; server mencocokkannya dengan pilihan lulus (MissionCheck).
                    var sent = Array.isArray(value) ? value : (typeof value === 'object' ? null : value);
                    this.send(cfg.urls.mission, { value: sent, device_ok: !!d.ok }).then(function (res) {
                        if (!res || !res.ok) return;
                        var data = res.data;
                        self.t.missionPassed = self.t.missionPassed || !!data.passed;
                        self.t.missionTries = data.tries || self.t.missionTries + 1;
                        self.missionMessage = data.message || '';
                        self.log.push({
                            key: 'm' + self.log.length,
                            label: 'Misi ' + self.t.missionTries,
                            read: (control.type === 'range' ? self.formatValue(value) + ' ' + (control.unit || '') + ' · ' : '') + (data.passed ? 'berhasil' : 'belum'),
                            detail: reading.read
                        });
                    });
                }
            },
            detail: function (summary) {
                return Object.keys(summary || {}).map(function (key) { return key + ': ' + summary[key]; }).join(' · ');
            },
            get tableRows() {
                var rows = [];
                var self = this;
                ['A', 'B'].forEach(function (which) {
                    var r = self.readings[which];
                    if (r && !self.log.some(function (row) { return row.label === 'Uji ' + which; })) {
                        rows.push({ key: 'saved' + which, label: 'Uji ' + which, read: r.read, detail: r.read ? '' : self.detail(r.summary) });
                    }
                });
                return rows.concat(this.log);
            },

            /* ---------- Bandingkan dan refleksi ---------- */
            optionClass: function (part, i) {
                var f = this.feedback[part];
                var chosen = part === 'cmp' ? this.cmpChoice : this.refChoice;
                if (f) {
                    if (i === f.answer) return 'border-nyakola-fresh bg-nyakola-mint';
                    if (i === f.choice) return 'border-nyakola-coral bg-[#FDECE8]';
                    return 'border-nyakola-forest/10 opacity-70';
                }
                return chosen === i ? 'border-nyakola-forest bg-nyakola-mint' : 'border-nyakola-forest/10 hover:bg-[#FAF6EC]';
            },
            checkChoice: function (part) {
                var self = this;
                var choice = part === 'cmp' ? this.cmpChoice : this.refChoice;
                if (choice === null || this.saving) return;
                this.send(part === 'cmp' ? cfg.urls.compare : cfg.urls.reflect, { choice: choice }).then(function (res) {
                    if (!res || !res.ok) return;
                    self.feedback[part] = Object.assign({ choice: choice }, res.data);
                    if (part === 'cmp') self.t.cmpChecked = true; else self.t.refChecked = true;
                });
            },

            /* ---------- Server ---------- */
            send: function (url, body) {
                var self = this;
                this.saving = true;
                this.stepError = '';
                return fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify(body)
                }).then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (data) {
                        if (!r.ok) {
                            self.stepError = r.status === 419
                                ? 'Sesimu sudah berakhir. Muat ulang halaman, lalu coba lagi.'
                                : (data.message || 'Gagal menyimpan. Periksa koneksi lalu coba lagi.');
                            return { ok: false, data: data };
                        }
                        return { ok: true, data: data };
                    });
                }).catch(function () {
                    self.stepError = 'Gagal menyimpan. Periksa koneksi lalu coba lagi.';
                    return { ok: false, data: {} };
                }).finally(function () {
                    self.saving = false;
                });
            },

            /* ---------- Panduan Aru, video, perbesar ---------- */
            startGuide: function () {
                if (cfg.mustRead) return;
                this.step = 'amati';
                this.tab = 'langkah';
                if (this.sceneMode !== 'story') {
                    this.post({ cmd: 'enter', k: cfg.topic - 1, mode: 'story' });
                    this.pendingGuide = true;
                } else {
                    this.post({ cmd: 'guide' });
                }
                this.showStage();
            },
            get currentVideo() { return (cfg.videos || [])[this.videoIdx] || {}; },
            toggleVideo: function () {
                this.videoOpen = !this.videoOpen;
                var video = this.$refs.video;
                if (!video) return;
                if (this.videoOpen) {
                    this.post({ cmd: 'prefs', muted: true });
                    this.$nextTick(function () { try { video.play(); } catch (e) {} });
                } else {
                    video.pause();
                }
            },
            toggleLight: function () {
                var on = !this.lightOn;
                try { localStorage.setItem('nyakola_studio_light', on ? '1' : '0'); } catch (e) {}
                this.post({ cmd: 'light', on: on });
            },
            toggleBig: function () {
                this.big = !this.big;
                document.documentElement.style.overflow = this.big ? 'hidden' : '';
            },
            exitBig: function () {
                if (!this.big) return;
                this.big = false;
                document.documentElement.style.overflow = '';
            }
        };
    };
})();
