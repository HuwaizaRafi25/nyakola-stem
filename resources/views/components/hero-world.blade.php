@props(['scenes' => []])
{{--
    Panggung beranda: cuplikan studio dari modul yang sudah terbit, bergantian di atas pulau awan megamendung.
    Adegannya digambar public/js/nyakola-hero-world.js. Three.js baru diunduh setelah halaman siap dan panggung terlihat.
    Selagi 3D dimuat, tampil pratinjau 2D dari bingkai pertama adegan pertama (tools/hero_poster.mjs), lalu 3D memudar masuk
    di atasnya. Tanpa WebGL atau dengan mode hemat data, pratinjau itu tetap tampil.
    Kursor hanya memiringkan sudut pandang. Tidak ada seret, jadi gulir dan klik tetap normal di semua perangkat.
    Setiap $scenes berisi: key, code, title, url, question, studio.
--}}
@php
    $first = $scenes[0] ?? null;
    $poster = 'images/nyakola/hero/'.($first['key'] ?? '').'.webp';
    $posterUrl = $first && is_file(public_path($poster)) ? asset($poster).'?v='.filemtime(public_path($poster)) : null;
@endphp
@if($first)
<div data-hero-world
    data-three="https://cdn.jsdelivr.net/npm/three@0.158.0/build/three.min.js"
    data-engine="{{ asset('js/nyakola-hero-world.js') }}?v={{ filemtime(public_path('js/nyakola-hero-world.js')) }}"
    {{ $attributes->merge(['class' => 'relative flex flex-col']) }}>
    <script type="application/json" data-hw="scenes">@json($scenes)</script>

    {{-- Panggung tanpa bingkai: kanvasnya transparan dan menyatu dengan latar halaman. --}}
    <div data-hw="stage" class="hw-stage relative h-[18rem] sm:h-[26rem] lg:h-[32rem] select-none" role="img"
        aria-label="Cuplikan studio 3D dari modul NYAKOLA yang bergantian: {{ collect($scenes)->pluck('studio')->implode(', ') }}.">
        @if($posterUrl)
            <link rel="preload" as="image" href="{{ $posterUrl }}" fetchpriority="high">
            {{-- viewBox adalah bidang pandang kamera 3D (3,75 × 3,3 satuan), jadi ukuran dan letaknya sama di semua lebar layar. --}}
            <svg data-hw="poster" class="hw-poster absolute inset-0 w-full h-full pointer-events-none" viewBox="-3.75 -3.3 7.5 6.6" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                <image href="{{ $posterUrl }}" x="-4.5" y="-3.9" width="9" height="7.8"/>
            </svg>
        @endif
        <div data-hw="canvas" class="hw-canvas absolute inset-0"></div>
    </div>

    {{-- Keterangan adegan: modul asalnya, pertanyaan pemantiknya, dan angka yang berubah langsung di studio. --}}
    <div class="relative z-10 -mt-4 sm:-mt-6 mx-auto w-full max-w-xl flex flex-col gap-4">
        <div class="flex items-start gap-3 sm:gap-4">
            <span class="relative shrink-0 w-12 h-12 sm:w-14 sm:h-14 rounded-full overflow-hidden bg-nyakola-mint ring-2 ring-white hc-panel" aria-hidden="true">
                <img src="{{ asset('images/nyakola/aru_curious.webp') }}" alt="" draggable="false" class="absolute max-w-none w-[210%] -left-[52%] -top-[48%]">
            </span>
            <div class="min-w-0 flex-1 rounded-[1.5rem] rounded-tl-md bg-nyakola-paper border border-nyakola-forest/10 px-5 py-4 hc-panel" aria-live="polite">
                <div data-hw="caption">
                <p class="text-xs font-bold text-nyakola-fresh hc-ink">
                    <span data-hw="studio">{{ $first['studio'] }}</span>
                    <span class="text-nyakola-forest/50 font-semibold"> · <span data-hw="code">{{ $first['code'] }}</span></span>
                </p>
                <p data-hw="question" class="mt-1 min-h-[3.1rem] sm:min-h-[3.45rem] font-display font-bold text-lg sm:text-xl text-nyakola-forest leading-snug text-balance hc-ink">{{ $first['question'] }}</p>
                <p class="mt-2 inline-flex items-center rounded-full bg-nyakola-mint px-3 py-1 text-xs sm:text-sm font-semibold text-nyakola-forest tabular-nums hc-panel hc-ink">
                    <span data-hw="readout" aria-live="off">{{ $first['readout'] ?? '' }}</span>
                </p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-3 sm:pl-18">
            <a data-hw="link" href="{{ $first['url'] }}" class="order-last basis-full sm:order-none sm:basis-auto inline-flex items-center min-h-11 text-sm font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 hc-ink">
                <span>Buka modul <span data-hw="title">{{ $first['title'] }}</span> →</span>
            </a>
            <div class="flex items-center gap-1 -ml-2 sm:ml-0" role="group" aria-label="Pilih cuplikan studio">
                @foreach($scenes as $i => $scene)
                    <button type="button" data-hw-dot="{{ $i }}" aria-label="Tampilkan {{ $scene['studio'] }}" @if($i === 0) aria-current="true" @endif
                        class="hw-dot group grid place-items-center w-8 h-11">
                        <span class="relative block h-1.5 rounded-full bg-nyakola-forest/20 overflow-hidden transition-all duration-300 w-1.5 group-aria-[current=true]:w-6 hc-ink">
                            <span data-hw-bar class="absolute inset-y-0 left-0 w-0 bg-nyakola-forest"></span>
                        </span>
                    </button>
                @endforeach
                <button type="button" data-hw="toggle" aria-label="Jeda cuplikan" class="ml-1 grid place-items-center w-11 h-11 rounded-full text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                    <svg data-hw-icon="pause" class="w-4 h-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="3" y="2" width="3.5" height="12" rx="1"/><rect x="9.5" y="2" width="3.5" height="12" rx="1"/></svg>
                    <svg data-hw-icon="play" class="w-4 h-4" style="display:none" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4 2.6v10.8a1 1 0 0 0 1.5.86l8.6-5.4a1 1 0 0 0 0-1.72L5.5 1.74A1 1 0 0 0 4 2.6Z"/></svg>
                </button>
            </div>
        </div>
    </div>
</div>

@once
<style>
    .hw-canvas { opacity: 0; transition: opacity 700ms ease; }
    .hw-stage.is-live .hw-canvas { opacity: 1; }
    /* Pratinjau tetap utuh di belakang selama 3D memudar masuk, lalu dilepas sebelum 3D mulai bergerak. */
    .hw-stage.is-settled .hw-poster { display: none; }
    [data-hw="caption"] { transition: opacity 260ms ease; }
    [data-hw="caption"].is-swapping { opacity: 0; }
</style>
<script>
    (() => {
        const root = document.querySelector('[data-hero-world]');
        if (!root) return;

        const el = (name) => root.querySelector(`[data-hw="${name}"]`);
        const scenes = JSON.parse(el('scenes').textContent);
        const stage = el('stage');
        const dots = [...root.querySelectorAll('[data-hw-dot]')];
        const media = window.matchMedia('(prefers-reduced-motion: reduce)');
        let world = null;
        let loading = null;
        let onScreen = false;
        let userChoice = null;

        const isReduced = () => {
            if (media.matches || document.body.classList.contains('reduced-motion')) return true;
            try { return Boolean(JSON.parse(localStorage.getItem('nyakola_a11y') || '{}').reducedMotion); } catch (e) { return false; }
        };

        // Keterangan memudar bersama adegannya. Angka langsung ditahan sampai keterangan baru terpasang.
        let shown = 0;
        let swapping = null;
        let lastReadout = null;
        const showReadout = (text) => {
            lastReadout = text;
            if (!swapping) el('readout').textContent = text;
        };
        const changeScene = (index) => {
            if (index === shown && !swapping) return;
            shown = index;
            clearTimeout(swapping);
            const apply = () => {
                swapping = null;
                caption(index);
                if (lastReadout !== null) el('readout').textContent = lastReadout;
                el('caption').classList.remove('is-swapping');
            };
            markDot(index);
            if (!world || !world.isPlaying()) { apply(); return; }
            el('caption').classList.add('is-swapping');
            swapping = setTimeout(apply, 280);
        };
        const markDot = (index) => dots.forEach((dot, i) => {
            dot.toggleAttribute('aria-current', i === index);
            if (i === index) dot.setAttribute('aria-current', 'true');
            dot.querySelector('[data-hw-bar]').style.width = '0';
        });

        const caption = (index) => {
            const scene = scenes[index];
            el('studio').textContent = scene.studio;
            el('code').textContent = scene.code;
            el('question').textContent = scene.question;
            el('title').textContent = scene.title;
            el('link').href = scene.url;
        };

        const setToggle = (playing) => {
            el('toggle').setAttribute('aria-label', playing ? 'Jeda cuplikan' : 'Putar cuplikan');
            root.querySelector('[data-hw-icon="pause"]').style.display = playing ? '' : 'none';
            root.querySelector('[data-hw-icon="play"]').style.display = playing ? 'none' : '';
        };

        const sync = () => {
            if (!world) return;
            // Gerak dikurangi: diam, kecuali pengguna sendiri menekan Putar.
            const run = userChoice === null ? !isReduced() : userChoice;
            if (run && !world.isPlaying()) world.play();
            if (!run && world.isPlaying()) world.pause();
            world.setActive(onScreen && !document.hidden);
            setToggle(run);
        };

        const script = (src) => new Promise((resolve, reject) => {
            const node = document.createElement('script');
            node.src = src;
            node.onload = resolve;
            node.onerror = reject;
            document.head.appendChild(node);
        });

        const mount = async () => {
            const probe = document.createElement('canvas');
            if (!probe.getContext('webgl2') && !probe.getContext('webgl')) throw new Error('WebGL tidak tersedia');
            if (typeof THREE === 'undefined') await script(root.dataset.three);
            if (!window.NyakolaHeroWorld) await script(root.dataset.engine);
            const stageWorld = window.NyakolaHeroWorld.mount(el('canvas'), {
                scenes: scenes.map((scene) => scene.key),
                onScene: changeScene,
                onReadout: showReadout,
                onProgress: (share) => {
                    const dot = dots.find((d) => d.hasAttribute('aria-current'));
                    if (dot) dot.querySelector('[data-hw-bar]').style.width = `${Math.round(share * 100)}%`;
                },
            });
            // 3D memudar masuk di atas pratinjau yang gambarnya sama. Adegan pertama baru bergerak setelah pratinjau dilepas.
            await stageWorld.ready;
            stage.classList.add('is-live');
            await new Promise((resolve) => setTimeout(resolve, 750));
            stage.classList.add('is-settled');
            world = stageWorld;
            if (isReduced()) world.pause();
            sync();
        };

        // Tanpa 3D: pratinjau adegan pertama tetap tampil bersama keterangannya. Pilihan cuplikan lain disembunyikan.
        const fallBack = () => {
            world = null;
            stage.classList.remove('is-live', 'is-settled');
            root.querySelector('[role="group"]').style.display = 'none';
        };
        const load = () => { loading ??= mount().catch(fallBack); };

        dots.forEach((dot, i) => dot.addEventListener('click', () => {
            if (!world) { load(); return; }
            world.show(i);
        }));
        el('toggle').addEventListener('click', () => {
            if (!world) { load(); return; }
            userChoice = !world.isPlaying();
            sync();
        });

        const begin = () => {
            const saveData = navigator.connection && navigator.connection.saveData;
            if (saveData) { fallBack(); return; }
            new IntersectionObserver(([entry]) => {
                onScreen = entry.isIntersecting;
                sync();
                if (onScreen) (window.requestIdleCallback ? requestIdleCallback(load, { timeout: 1200 }) : setTimeout(load, 200));
            }, { rootMargin: '120px 0px' }).observe(stage);
        };
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', begin, { once: true }) : begin();
        document.addEventListener('visibilitychange', sync);
        media.addEventListener('change', sync);
        document.addEventListener('alpine:initialized', () => {
            new MutationObserver(sync).observe(document.body, { attributes: true, attributeFilter: ['class'] });
        });
    })();
</script>
@endonce
@endif
