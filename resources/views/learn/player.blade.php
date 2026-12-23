<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#123F30">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/nyakola.css') }}?v={{ filemtime(public_path('css/nyakola.css')) }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <style>
        html, body { height: 100%; }
        body { margin: 0; display: flex; flex-direction: column; background: #FDF4E3; }
        #pkg-frame { flex: 1; width: 100%; border: 0; display: block; background: #FDF4E3; }
        #menu-panel[hidden], #guide[hidden] { display: none; }
        body.high-contrast .hc-player-btn:hover { background: rgba(254, 209, 58, .18); }
        .step-bar { transition: width .5s ease; }
    </style>
</head>
@php
    $backUrl = $user?->isStudent() ? route('dashboard') : ($user ? route('learn.overview', $module->slug) : route('modules.index'));
    $backLabel = $user?->isStudent() ? 'Dasbor' : 'Ringkasan modul';
    $examUrl = $tracksProgress ? route('assess.start', [$module->slug, 'mastery']) : null;
@endphp
<body
    x-data="nyakolaPlayerA11y()"
    x-init="loadPrefs()"
    x-effect="window.nyakolaPlayer.prefs({ ...prefs })"
    :class="{
        'high-contrast': prefs.highContrast,
        'dyslexia-mode': prefs.dyslexia,
        'reduced-motion': prefs.reducedMotion
    }"
    class="font-sans text-nyakola-forest antialiased"
>
    <header class="shrink-0 bg-nyakola-paper border-b border-nyakola-forest/10 relative z-20 hc-panel">
        <div class="px-3 sm:px-5 py-2 flex items-center gap-2 sm:gap-4">
            <a href="{{ $backUrl }}" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-full text-sm font-semibold hover:bg-nyakola-mint transition hc-player-btn" aria-label="Kembali ke {{ $backLabel }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
                <span class="hidden sm:inline">{{ $backLabel }}</span>
            </a>

            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh truncate hc-muted">{{ $module->code }} · {{ $module->placementLabel() }}</p>
                <h1 class="font-display font-bold text-base sm:text-lg leading-tight truncate">{{ $module->title }}</h1>
            </div>

            <p id="save-status" class="hidden md:block shrink-0 text-xs text-nyakola-forest/70 text-right hc-muted" aria-live="polite"></p>

            @if($tracksProgress)
                <a href="{{ $examUrl }}" id="exam-link" @unless($summary['passed']) style="display:none" @endunless class="shrink-0 inline-flex px-4 py-2 rounded-full text-xs font-bold nyakola-btn-primary">Ujian Ketuntasan</a>
            @endif

            <div class="relative shrink-0">
                <button type="button" id="menu-btn" aria-expanded="false" aria-controls="menu-panel" aria-label="Menu modul" class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-full border border-nyakola-forest/20 text-xs font-bold hover:bg-nyakola-mint transition hc-player-btn">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <span class="hidden sm:inline">Menu modul</span>
                </button>
                <div id="menu-panel" hidden class="absolute right-0 mt-2 w-80 max-w-[92vw] rounded-2xl bg-white border border-nyakola-forest/10 shadow-xl p-2 text-sm hc-panel">
                    <button type="button" data-act="guide" class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-nyakola-mint">
                        <span class="font-bold block">Cara memakai modul ini</span>
                        <span class="text-xs text-nyakola-forest/70">Urutan langkah dan arti Paham, Tuntas, Kokoh</span>
                    </button>
                    @if($tracksProgress)
                        <a href="{{ route('assess.start', [$module->slug, 'drill']) }}" class="block px-3 py-2.5 rounded-xl hover:bg-nyakola-mint">
                            <span class="font-bold block">Latihan Asah</span>
                            <span class="text-xs text-nyakola-forest/70">Soal latihan acak dari modul ini, kapan saja. Tidak memengaruhi status.</span>
                        </a>
                        <a href="{{ $examUrl }}" class="block px-3 py-2.5 rounded-xl hover:bg-nyakola-mint">
                            <span class="font-bold block">Ujian Ketuntasan</span>
                            <span class="text-xs text-nyakola-forest/70" id="exam-hint">{{ $summary['passed'] ? 'Kamu sudah Paham. Buktikan Tuntas dengan soal yang berbeda.' : 'Paling baik dikerjakan setelah status Paham.' }}</span>
                        </a>
                    @endif
                    @auth
                        <a href="{{ route('forum.index', ['tanya' => $module->slug]) }}" class="block px-3 py-2.5 rounded-xl hover:bg-nyakola-mint">
                            <span class="font-bold block">Tanya di Balai Karsa</span>
                            <span class="text-xs text-nyakola-forest/70">Ada bagian yang belum jelas? Tanyakan ke teman dan mentor.</span>
                        </a>
                    @endauth
                    <label class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-nyakola-mint cursor-pointer">
                        <span><span class="font-bold block">Nada aksi</span><span class="text-xs text-nyakola-forest/70">Bunyi pendek saat uji, misi, dan soal</span></span>
                        <input type="checkbox" id="sound-toggle" class="w-5 h-5 accent-[#398B60]">
                    </label>
                    <div class="border-t border-nyakola-forest/10 my-1"></div>
                    <button type="button" data-act="reset" class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-nyakola-coral/10 text-nyakola-forest/80">
                        <span class="font-bold block">Ulangi modul dari awal</span>
                        <span class="text-xs">Progres di dalam modul ini dihapus. Tetes yang sudah didapat tetap.</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Satu kalimat: apa yang harus dilakukan sekarang. Dihitung dari progres di dalam modul. --}}
        <div class="px-3 sm:px-5 pb-2.5">
            <div class="flex items-center gap-3 rounded-2xl bg-nyakola-mint/70 border border-nyakola-forest/10 px-3 sm:px-4 py-2 hc-panel">
                <div class="hidden sm:flex shrink-0 flex-col items-center w-12">
                    <span id="step-pct" class="font-display font-extrabold text-sm leading-none">0%</span>
                    <span class="w-full h-1.5 rounded-full bg-white mt-1 overflow-hidden"><span id="step-bar" class="step-bar block h-full bg-nyakola-fresh" style="width:0%"></span></span>
                </div>
                <p class="min-w-0 flex-1 text-sm leading-snug">
                    <span class="font-bold text-nyakola-fresh hc-ink">Langkah sekarang:</span>
                    <span id="step-text">Memuat modul…</span>
                </p>
                <button type="button" id="step-go" class="hidden shrink-0 px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold hover:opacity-90">Ke sana →</button>
                <a id="step-exam" href="{{ $examUrl ?? route('register') }}" class="hidden shrink-0 px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold hover:opacity-90">{{ $tracksProgress ? 'Mulai ujian →' : 'Daftar untuk ujian →' }}</a>
            </div>
        </div>

        @guest
            <div class="px-4 sm:px-5 py-2 bg-nyakola-yellow/25 border-t border-nyakola-yellow/50 text-xs sm:text-sm flex flex-wrap items-center gap-x-3 gap-y-1 hc-panel">
                <span>Kamu sedang mencoba tanpa akun. Progres hanya tersimpan di perangkat ini.</span>
                <a href="{{ route('register') }}" class="font-bold underline underline-offset-4">Daftar gratis agar progres, latihan, dan ujianmu tersimpan</a>
            </div>
        @endguest
        @if($user && $user->isStaff())
            <div class="px-4 sm:px-5 py-2 bg-nyakola-mint border-t border-nyakola-forest/10 text-xs sm:text-sm hc-panel">
                Mode pratinjau {{ $user->isAdmin() ? 'admin' : 'mentor' }}: semua tahap terbuka untuk ditinjau (bagi siswa, materi dan evaluasi terkunci sampai cek awal selesai). Progresmu tidak dicatat.
            </div>
        @endif
    </header>

    <iframe
        id="pkg-frame"
        title="{{ $module->code }} {{ $module->title }}: materi, studio, dan latihan"
        sandbox="allow-scripts allow-modals"
        allow="autoplay"
    ></iframe>

    <x-a11y-dock />

    {{-- Panduan: muncul otomatis saat pertama kali membuka modul, dan kapan saja dari Menu modul. --}}
    <div id="guide" hidden class="fixed inset-0 z-50 bg-nyakola-forest/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="guide-title">
        <div class="w-full sm:max-w-2xl max-h-[92vh] overflow-y-auto bg-nyakola-paper rounded-t-3xl sm:rounded-3xl shadow-2xl">
            <div class="p-6 sm:p-8">
                <p class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">{{ $module->code }} · {{ $module->title }}</p>
                <h2 id="guide-title" class="font-display font-extrabold text-2xl sm:text-3xl mt-1">Cara memakai modul ini</h2>
                <p class="mt-2 text-sm text-nyakola-forest/80">Kamu tidak perlu menghafal urutan ini. Bilah <b>Langkah sekarang</b> di atas selalu memberi tahu langkah berikutnya, dan tombol <b>Ke sana</b> membawamu langsung ke tempatnya.</p>

                <ol class="mt-6 space-y-3">
                    <li class="flex gap-4 rounded-2xl bg-white border border-nyakola-forest/10 p-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-nyakola-mint grid place-items-center font-display font-extrabold">1</span>
                        <div><p class="font-bold">Cek awal</p><p class="text-sm text-nyakola-forest/75">5 soal singkat, tidak dinilai. Jawab sejujurnya lalu pilih seberapa yakin kamu. Setelah selesai, semua topik dan Evaluasi terbuka.</p></div>
                    </li>
                    <li class="flex gap-4 rounded-2xl bg-white border border-nyakola-forest/10 p-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-nyakola-mint grid place-items-center font-display font-extrabold">2</span>
                        <div>
                            <p class="font-bold">Belajar 3 topik</p>
                            <p class="text-sm text-nyakola-forest/75">Setiap topik punya urutan yang sama:</p>
                            <p class="mt-2 flex flex-wrap gap-1.5 text-xs font-semibold">
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-cream">Baca materi</span><span aria-hidden="true">→</span>
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-cream">Tebak dulu</span><span aria-hidden="true">→</span>
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-cream">Uji A & B di studio</span><span aria-hidden="true">→</span>
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-cream">Bandingkan</span><span aria-hidden="true">→</span>
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-cream">Misi mandiri</span><span aria-hidden="true">→</span>
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-cream">5 soal</span>
                            </p>
                            <p class="text-sm text-nyakola-forest/75 mt-2">Di studio, kamu menggeser dan menjalankan percobaan sendiri. Aru menjelaskan sambil memperagakan. Misi mandiri adalah soal nyata yang kamu selesaikan dengan alat di studio.</p>
                        </div>
                    </li>
                    <li class="flex gap-4 rounded-2xl bg-white border border-nyakola-forest/10 p-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-nyakola-yellow grid place-items-center font-display font-extrabold">3</span>
                        <div><p class="font-bold">Evaluasi → status <span class="text-nyakola-fresh">Paham</span></p><p class="text-sm text-nyakola-forest/75">10 soal baru dari ketiga topik. Paham berarti skor minimal 70%, tidak ada jawaban yang kamu yakini padahal keliru, dan ketiga misi berhasil.</p></div>
                    </li>
                    <li class="flex gap-4 rounded-2xl bg-white border border-nyakola-forest/10 p-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-nyakola-forest text-nyakola-yellow grid place-items-center font-display font-extrabold">4</span>
                        <div><p class="font-bold">Ujian Ketuntasan → <span class="text-nyakola-fresh">Tuntas</span>, lalu uji ulang → <span class="text-nyakola-fresh">Kokoh</span></p><p class="text-sm text-nyakola-forest/75">Ujian memakai soal acak dari bank soal yang besar, jadi tidak bisa dihafal. Beberapa hari setelah Tuntas, NYAKOLA mengajakmu uji ulang dengan soal lain. Kalau masih benar, pemahamanmu Kokoh.</p></div>
                    </li>
                </ol>

                <div class="mt-6 rounded-2xl bg-nyakola-mint p-4 text-sm">
                    <p class="font-bold">Kenapa ada pilihan "seberapa yakin"?</p>
                    <p class="text-nyakola-forest/80 mt-1">Menjawab benar sambil ragu artinya perlu dimantapkan. Menjawab salah sambil yakin artinya ada salah paham yang perlu diluruskan. Jujur memilih "ragu" tidak pernah merugikanmu.</p>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                    <button type="button" data-act="guide-close" class="px-6 py-3 rounded-full nyakola-btn-primary text-sm">Mengerti, mulai belajar</button>
                </div>
            </div>
        </div>
    </div>

    <noscript><p class="p-6">Modul interaktif ini membutuhkan JavaScript.</p></noscript>

    <script>
    (function () {
        var frame = document.getElementById('pkg-frame');
        var statusEl = document.getElementById('save-status');
        var tracks = @json($tracksProgress);
        var slug = @json($module->slug);
        var guestKey = 'nyakola_pkg_' + slug;
        var saveUrl = @json(route('learn.player.save', $module->slug));
        var token = document.querySelector('meta[name="csrf-token"]').content;
        var initial = @json($savedState);
        var startStage = @json($startStage);

        // Tamu menyimpan progres di perangkat. Setelah mendaftar/masuk, progres itu dipindahkan ke akun.
        var adoptGuestState = false;
        if (!initial) {
            try { initial = JSON.parse(localStorage.getItem(guestKey) || 'null'); } catch (e) { initial = null; }
            adoptGuestState = tracks && !!initial;
        }

        function send(msg) {
            try { frame.contentWindow.postMessage(Object.assign({ source: 'nyakola-shell' }, msg), '*'); } catch (e) {}
        }
        function setStatus(text) { if (statusEl) statusEl.textContent = text; }
        setStatus(tracks ? (initial ? 'Melanjutkan progresmu' : 'Progres otomatis tersimpan') : '');

        /* ---- Langkah sekarang ---- */
        var stepText = document.getElementById('step-text');
        var stepGo = document.getElementById('step-go');
        var stepExam = document.getElementById('step-exam');
        var examLink = document.getElementById('exam-link');
        var examHint = document.getElementById('exam-hint');
        function renderGuide(g) {
            if (!g || !g.next) return;
            stepText.textContent = g.next.text;
            document.getElementById('step-pct').textContent = g.pct + '%';
            document.getElementById('step-bar').style.width = g.pct + '%';
            var isExam = g.next.go === 'exam';
            stepGo.classList.toggle('hidden', isExam);
            stepExam.classList.toggle('hidden', !isExam);
            if (g.passed) {
                if (examLink) examLink.style.display = '';
                if (examHint) examHint.textContent = 'Kamu sudah Paham. Buktikan Tuntas dengan soal yang berbeda.';
            }
        }
        stepGo.addEventListener('click', function () { send({ type: 'next' }); frame.focus(); });

        /* ---- Menu ---- */
        var menuBtn = document.getElementById('menu-btn');
        var menu = document.getElementById('menu-panel');
        function toggleMenu(open) {
            menu.hidden = !open;
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        menuBtn.addEventListener('click', function (e) { e.stopPropagation(); toggleMenu(menu.hidden); });
        document.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target)) toggleMenu(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { toggleMenu(false); closeGuide(); } });
        // Klik di dalam modul (iframe) tidak sampai ke halaman ini, jadi menu dan widget ditutup dari sini.
        window.addEventListener('blur', function () { setTimeout(function () { if (document.activeElement === frame) document.body.click(); }); });

        /* ---- Aksesibilitas: widget bersama di pojok kanan bawah, pilihannya diteruskan ke modul ---- */
        var prefs = null;
        try {
            var saved = initial && initial.a11y;
            // Belum pernah diatur di halaman lain: pakai pilihan yang tersimpan di progres modul.
            if (saved && (saved.hc || saved.dys || saved.reduced) && !localStorage.getItem('nyakola_a11y')) {
                localStorage.setItem('nyakola_a11y', JSON.stringify({ fontScale: 1, highContrast: !!saved.hc, dyslexia: !!saved.dys, reducedMotion: !!saved.reduced }));
            }
        } catch (e) {}
        function applyA11y() {
            if (!prefs) return;
            send({
                type: 'a11y', hc: !!prefs.highContrast, dys: !!prefs.dyslexia, scale: prefs.fontScale || 1,
                reduced: !!prefs.reducedMotion || matchMedia('(prefers-reduced-motion: reduce)').matches
            });
        }
        window.nyakolaPlayer = {
            prefs: function (p) { prefs = p; applyA11y(); },
            onText: null,
            readText: function (cb) { this.onText = cb; send({ type: 'text' }); }
        };

        var guide = document.getElementById('guide');
        var guideSeenKey = 'nyakola_guide_seen';
        function openGuide() { toggleMenu(false); guide.hidden = false; guide.querySelector('[data-act="guide-close"]').focus(); }
        function closeGuide() {
            if (guide.hidden) return;
            guide.hidden = true;
        }
        document.querySelectorAll('[data-act]').forEach(function (el) {
            el.addEventListener('click', function () {
                var act = el.dataset.act;
                if (act === 'guide') openGuide();
                if (act === 'guide-close') closeGuide();
                if (act === 'reset') { toggleMenu(false); send({ type: 'reset' }); }
            });
        });
        guide.addEventListener('click', function (e) { if (e.target === guide) closeGuide(); });
        // Otomatis hanya sekali: per akun (dicatat server) atau per perangkat untuk tamu.
        var autoGuide = @json($autoGuide) && !initial;
        if (!@json($user !== null)) {
            try { autoGuide = autoGuide && !localStorage.getItem(guideSeenKey); } catch (e) { autoGuide = false; }
        }
        if (autoGuide) {
            openGuide();
            if (tracks) {
                fetch(@json(route('learn.guide-seen')), { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token } }).catch(function () {});
            } else {
                try { localStorage.setItem(guideSeenKey, '1'); } catch (e) {}
            }
        }

        /* ---- Nada aksi (disimpan di perangkat) ---- */
        var soundKey = 'nyakola_sound';
        var soundToggle = document.getElementById('sound-toggle');
        var soundOn = true;
        try { soundOn = localStorage.getItem(soundKey) !== '0'; } catch (e) {}
        soundToggle.checked = soundOn;
        soundToggle.addEventListener('change', function () {
            soundOn = soundToggle.checked;
            try { localStorage.setItem(soundKey, soundOn ? '1' : '0'); } catch (e) {}
            send({ type: 'sound', on: soundOn, preview: true });
        });

        /* ---- Memuat paket ---- */
        fetch(@json(route('learn.player.package', $module->slug)), { credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
            .then(function (html) {
                var json = JSON.stringify(initial).replace(/</g, '\\u003c');
                frame.srcdoc = html.replace('/*__STATE__*/ null', json);
            })
            .catch(function () {
                stepText.textContent = 'Modul gagal dimuat. Periksa koneksi lalu muat ulang halaman.';
            });

        /* ---- Menyimpan progres ---- */
        var pending = null, inflight = false;
        function flush() {
            if (!pending || inflight) return;
            var state = pending; pending = null; inflight = true;
            setStatus('Menyimpan…');
            fetch(saveUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ state: state })
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
              .then(function (res) {
                  if (!res.ok || res.j.status !== 'ok') throw new Error('save');
                  setStatus('Tersimpan ' + res.j.saved_at);
                  if (res.j.summary && res.j.summary.passed && examLink) examLink.style.display = '';
                  send({ type: 'saved' });
              })
              .catch(function () { setStatus('Belum tersimpan. Mencoba lagi…'); pending = pending || state; setTimeout(flush, 4000); })
              .finally(function () { inflight = false; if (pending) flush(); });
        }

        window.addEventListener('message', function (ev) {
            if (ev.source !== frame.contentWindow || !ev.data || ev.data.source !== 'nyakola-package') return;
            var d = ev.data;
            if (d.guide) renderGuide(d.guide);
            if (d.type === 'text') { if (window.nyakolaPlayer.onText) window.nyakolaPlayer.onText(String(d.text || '')); return; }
            if (d.type === 'ready') {
                send({ type: 'sound', on: soundOn });
                applyA11y();
                if (startStage !== null) { send({ type: 'stage', stage: startStage }); startStage = null; }
                if (adoptGuestState) {
                    adoptGuestState = false;
                    pending = initial;
                    flush();
                    try { localStorage.removeItem(guestKey); } catch (e) {}
                }
                return;
            }
            if (d.type !== 'state' || typeof d.state !== 'object') return;
            if (tracks) {
                pending = d.state;
                flush();
            } else {
                try { localStorage.setItem(guestKey, JSON.stringify(d.state)); } catch (e) {}
                send({ type: 'saved' });
            }
        });

        window.addEventListener('beforeunload', function (e) {
            if (pending || inflight) { e.preventDefault(); e.returnValue = ''; }
        });
    })();
    </script>
    <x-a11y-script />
    <script>
        function nyakolaPlayerA11y() {
            const base = nyakolaA11y();
            return {
                ...base,
                // Isi modul ada di iframe terisolasi, jadi teksnya diminta dulu ke modul.
                speakPage() {
                    if (this.isSpeaking) return base.speakPage.call(this);
                    if ('speechSynthesis' in window) window.nyakolaPlayer.readText((text) => this.speakText(text));
                }
            };
        }
    </script>
</body>
</html>
