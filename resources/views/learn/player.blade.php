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
    <style>
        html, body { height: 100%; }
        body { margin: 0; display: flex; flex-direction: column; background: #f7f6ec; }
        #pkg-frame { flex: 1; width: 100%; border: 0; display: block; background: #f7f6ec; }
    </style>
</head>
@php
    $backUrl = $user?->isStudent() ? route('dashboard') : ($user ? route('learn.overview', $module->slug) : route('modules.index'));
    $backLabel = $user?->isStudent() ? 'Dasbor' : 'Ringkasan modul';
@endphp
<body class="font-sans text-nyakola-forest antialiased">
    <header class="shrink-0 bg-nyakola-paper border-b border-nyakola-forest/10">
        <div class="px-3 sm:px-5 py-2.5 flex items-center gap-3 sm:gap-5">
            <a href="{{ $backUrl }}" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-full text-sm font-semibold hover:bg-nyakola-mint transition" aria-label="Kembali ke {{ $backLabel }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
                <span class="hidden sm:inline">{{ $backLabel }}</span>
            </a>

            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh truncate">{{ $module->code }} · {{ $module->placementLabel() }}</p>
                <h1 class="font-display font-bold text-base sm:text-lg leading-tight truncate">{{ $module->title }}</h1>
            </div>

            <ol class="hidden lg:flex items-center gap-1.5 text-xs font-semibold" aria-label="Kemajuan modul" id="progress-pills">
                <li data-pill="diag" class="px-3 py-1.5 rounded-full bg-nyakola-mint/60"></li>
                <li data-pill="topics" class="px-3 py-1.5 rounded-full bg-nyakola-mint/60"></li>
                <li data-pill="post" class="px-3 py-1.5 rounded-full bg-nyakola-mint/60"></li>
            </ol>

            <p id="save-status" class="hidden md:block shrink-0 text-xs text-nyakola-forest/70 min-w-[7.5rem] text-right" aria-live="polite"></p>

            @if($tracksProgress)
                <div class="shrink-0 flex items-center gap-1.5">
                    <a href="{{ route('assess.start', [$module->slug, 'drill']) }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-full border border-nyakola-forest/20 text-xs font-bold hover:bg-nyakola-mint transition">Latihan Asah</a>
                    <a href="{{ route('assess.start', [$module->slug, 'mastery']) }}" id="exam-link" class="inline-flex px-3.5 py-2 rounded-full text-xs font-bold transition {{ $summary['passed'] ? 'nyakola-btn-primary' : 'border border-nyakola-forest/20 hover:bg-nyakola-mint' }}">Ujian Ketuntasan</a>
                </div>
            @endif
        </div>

        @guest
            <div class="px-4 sm:px-5 py-2 bg-nyakola-yellow/25 border-t border-nyakola-yellow/50 text-xs sm:text-sm flex flex-wrap items-center gap-x-3 gap-y-1">
                <span>Kamu sedang mencoba tanpa akun. Progres hanya tersimpan di perangkat ini.</span>
                <a href="{{ route('register') }}" class="font-bold underline underline-offset-4">Daftar gratis agar progres, latihan, dan ujianmu tersimpan</a>
            </div>
        @endguest
        @if($user && $user->isStaff())
            <div class="px-4 sm:px-5 py-2 bg-nyakola-mint border-t border-nyakola-forest/10 text-xs sm:text-sm">
                Mode pratinjau {{ $user->isAdmin() ? 'admin' : 'mentor' }}: kamu melihat modul persis seperti siswa, tetapi progresmu tidak dicatat.
            </div>
        @endif
    </header>

    <iframe
        id="pkg-frame"
        title="{{ $module->code }} {{ $module->title }}: materi, studio 3D, dan latihan"
        sandbox="allow-scripts allow-modals"
        allow="autoplay"
    ></iframe>

    <noscript><p class="p-6">Modul interaktif ini membutuhkan JavaScript.</p></noscript>

    <script>
    (function () {
        var frame = document.getElementById('pkg-frame');
        var statusEl = document.getElementById('save-status');
        var tracks = @json($tracksProgress);
        var guestKey = 'nyakola_pkg_' + @json($module->slug);
        var saveUrl = @json(route('learn.player.save', $module->slug));
        var summary = @json($summary);
        var token = document.querySelector('meta[name="csrf-token"]').content;
        var initial = @json($savedState);

        // Tamu menyimpan progres di perangkat. Setelah mendaftar/masuk, progres itu dipindahkan ke akun.
        var adoptGuestState = false;
        if (!initial) {
            try { initial = JSON.parse(localStorage.getItem(guestKey) || 'null'); } catch (e) { initial = null; }
            adoptGuestState = tracks && !!initial;
        }

        function setStatus(text) { if (statusEl) statusEl.textContent = text; }
        function renderPills(s) {
            var pills = document.querySelectorAll('#progress-pills [data-pill]');
            pills.forEach(function (el) {
                var k = el.dataset.pill, text = '', done = false;
                if (k === 'diag') { done = s.diag !== null && s.diag !== undefined; text = done ? 'Diagnostik ' + s.diag + '%' : 'Diagnostik'; }
                if (k === 'topics') { done = s.topics_total > 0 && s.topics_done >= s.topics_total; text = 'Topik ' + (s.topics_done || 0) + '/' + (s.topics_total || 3); }
                if (k === 'post') { done = !!s.passed; text = s.post !== null && s.post !== undefined ? 'Evaluasi ' + s.post + '%' + (s.passed ? ' · lulus' : '') : 'Evaluasi'; }
                el.textContent = text;
                el.className = 'px-3 py-1.5 rounded-full ' + (done ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint/60');
            });
        }
        renderPills(summary);
        setStatus(tracks ? (initial ? 'Melanjutkan progresmu' : 'Progres otomatis tersimpan') : '');

        fetch(@json(route('learn.player.package', $module->slug)), { credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
            .then(function (html) {
                var json = JSON.stringify(initial).replace(/</g, '\\u003c');
                frame.srcdoc = html.replace('/*__STATE__*/ null', json);
            })
            .catch(function () {
                setStatus('Modul gagal dimuat. Muat ulang halaman.');
            });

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
                  renderPills(res.j.summary);
                  if (res.j.summary.passed) {
                      var link = document.getElementById('exam-link');
                      if (link) link.className = 'inline-flex px-3.5 py-2 rounded-full text-xs font-bold transition nyakola-btn-primary';
                  }
                  frame.contentWindow && frame.contentWindow.postMessage({ source: 'nyakola-shell', type: 'saved' }, '*');
              })
              .catch(function () { setStatus('Belum tersimpan. Mencoba lagi…'); pending = pending || state; setTimeout(flush, 4000); })
              .finally(function () { inflight = false; if (pending) flush(); });
        }

        window.addEventListener('message', function (ev) {
            if (ev.source !== frame.contentWindow || !ev.data || ev.data.source !== 'nyakola-package') return;
            if (ev.data.type === 'ready' && adoptGuestState) {
                adoptGuestState = false;
                pending = initial;
                flush();
                try { localStorage.removeItem(guestKey); } catch (e) {}
                return;
            }
            if (ev.data.type !== 'state' || typeof ev.data.state !== 'object') return;
            if (tracks) {
                pending = ev.data.state;
                flush();
            } else {
                try { localStorage.setItem(guestKey, JSON.stringify(ev.data.state)); } catch (e) {}
                frame.contentWindow.postMessage({ source: 'nyakola-shell', type: 'saved' }, '*');
            }
        });

        window.addEventListener('beforeunload', function (e) {
            if (pending || inflight) { e.preventDefault(); e.returnValue = ''; }
        });
    })();
    </script>
</body>
</html>
