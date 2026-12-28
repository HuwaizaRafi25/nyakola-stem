@extends('layouts.app')


@section('content')
@php
    $roman = ['I', 'II', 'III', 'IV', 'V', 'VI'];
    $k = $topicNumber - 1;
    $topicLabel = 'Topik ' . ($roman[$k] ?? $topicNumber);
    $topicTitle = $titles[$k] ?? '';
    $pred = $studio['pred'] ?? ['q' => '', 'opts' => []];
    $tests = $studio['tests'] ?? [];
    $cmp = $studio['cmp'] ?? ['q' => '', 'opts' => []];
    $ref = $studio['ref'] ?? ['q' => '', 'opts' => []];
    $mission = $studio['mission'] ?? ['title' => '', 'task' => '', 'control' => ['type' => 'custom']];
    $control = $mission['control'] ?? ['type' => 'custom'];
    $isGuest = $user === null;
    $mustRead = $writes && empty($state['learnDone']);
    $chapterUrl = route('learn.chapter', [$module->slug, $topicNumber]);
    $quizUrl = $chapterUrl . '#latihan';
    $nextTopicUrl = $topicNumber < count($titles) ? route('learn.chapter', [$module->slug, $topicNumber + 1]) : null;
    $evaluationUrl = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
    if (! ($statuses[$k]['complete'] ?? false)) {
        $after = ['url' => $quizUrl, 'label' => 'Kerjakan latihan ' . $topicLabel . ' →'];
    } elseif ($nextTopicUrl && ($statuses[$k + 1]['locked'] ?? null) !== null) {
        $after = ['url' => route('learn.overview', $module->slug), 'label' => 'Lihat langkah berikutnya →'];
    } elseif ($nextTopicUrl) {
        $after = ['url' => $nextTopicUrl, 'label' => 'Lanjut ke Topik ' . ($roman[$k + 1] ?? $topicNumber + 1) . ' →'];
    } else {
        $after = ['url' => $evaluationUrl, 'label' => 'Kerjakan evaluasi →'];
    }
    $rawStory = \App\Support\SafeText::plain($content['story'] ?? '');
    $observe = trim((string) ($studio['observe'] ?? '')) !== '' ? $studio['observe'] : ($content['story'] ?? '');
    $stepNames = ['amati' => 'Amati', 'A' => 'Uji A', 'B' => 'Uji B', 'bandingkan' => 'Bandingkan', 'misi' => 'Misi', 'refleksi' => 'Refleksi'];
    $baraChips = [
        'Jelaskan inti ' . $topicLabel . ' dengan perumpamaan sederhana.',
        'Kenapa hasil Uji A dan Uji B-ku berbeda?',
        'Aku bingung di misi ini. Apa yang perlu kuperhatikan dulu?',
    ];
@endphp

<div id="nyakola-studio-root"
     x-data="nyakolaTopicStudio(@js($cfg))"
     @keydown.window.escape="a11yOpen = false; exitBig()"
     class="min-h-screen lg:h-screen lg:overflow-hidden bg-[#F3EDE0] text-nyakola-forest flex flex-col lg:flex-row relative">

    @include('learn.partials.studio-rail', ['readUrl' => $chapterUrl, 'readLabel' => 'Baca materi ' . $topicLabel])

    <div class="flex-1 flex flex-col min-w-0 lg:h-full relative">
        <div class="flex-1 flex flex-col lg:flex-row min-h-0 relative">

            {{-- PANGGUNG: adegan paket memenuhi panggung, kerangka NYAKOLA di atasnya.
                 Di bawah 1024 px kepala studio berada di atas adegan (tidak menimpa), adegan tetap ±80% tinggi layar. --}}
            <div id="tour-studio-canvas" x-ref="stage"
                 :class="big ? 'fixed inset-0 z-[60] h-[100svh] flex flex-col lg:block' : 'relative shrink-0 flex flex-col lg:block lg:shrink lg:flex-1 lg:h-auto lg:min-h-0'"
                 class="overflow-hidden bg-[#F3EDE0] hc-panel">
                <iframe x-ref="scene"
                        src="{{ $cfg['sceneUrl'] }}"
                        title="Studio {{ $topicLabel }}: {{ $topicTitle }}"
                        sandbox="allow-scripts allow-modals"
                        allow="autoplay"
                        loading="eager"
                        :class="big ? 'flex-1 min-h-0' : (flat ? 'h-[64svh] min-h-[480px] max-h-[640px]' : 'h-[80svh] min-h-[540px] max-h-[760px]')"
                        class="order-2 relative w-full border-0 bg-[#F3EDE0] lg:absolute lg:inset-0 lg:h-full lg:min-h-0 lg:max-h-none"></iframe>

                {{-- Selubung saat adegan dimuat --}}
                <div x-show="!ready && !sceneError" x-transition.opacity.duration.300ms
                     class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-[#F3EDE0] text-center px-6">
                    <x-nyakola-art name="aru-teaching" alt="" class="w-20 h-20 object-contain" />
                    <p class="font-display font-bold text-nyakola-forest hc-ink">Menyiapkan studio {{ $topicLabel }}…</p>
                    <p class="text-xs text-nyakola-forest/70 max-w-xs hc-muted">Di jaringan lambat, adegan 3D butuh beberapa detik. Kalau perangkatmu tidak mendukung 3D, studio memakai gambar ringan.</p>
                </div>
                <div x-show="sceneError" x-cloak
                     class="absolute inset-x-3 top-24 z-30 mx-auto max-w-md rounded-2xl bg-nyakola-paper border border-nyakola-coral/40 shadow-lg p-3 text-sm text-nyakola-forest hc-panel">
                    <p class="font-bold text-nyakola-coral">Studio mengalami kendala</p>
                    <p class="mt-0.5 hc-ink" x-text="sceneError"></p>
                    <button type="button" @click="reloadScene()" class="mt-2 px-3 py-1.5 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold">Muat ulang studio</button>
                </div>

                {{-- Judul dan pengendali studio --}}
                <div class="order-1 relative px-3 pt-3 pb-2 lg:p-0 lg:absolute lg:top-3 lg:left-3 lg:right-3 flex flex-col items-start gap-2 pointer-events-none z-20">
                    <div class="w-full flex flex-wrap items-start justify-between gap-2">
                    <div class="pointer-events-auto flex items-center gap-2.5 bg-nyakola-paper/95 px-3.5 py-2 rounded-2xl border border-nyakola-forest/15 shadow-sm max-w-full hc-panel">
                        <x-nyakola-art name="logo-mark" alt="NYAKOLA" class="w-8 h-8 object-contain shrink-0" />
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-extrabold uppercase tracking-widest px-1.5 py-0.5 rounded bg-nyakola-forest text-nyakola-yellow">{{ $module->code }}</span>
                                @if($isPreviewMode)
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-nyakola-mint text-nyakola-forest">Pratinjau {{ $user?->isAdmin() ? 'admin' : 'mentor' }}</span>
                                @else
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Studio 3D · {{ $topicLabel }}</span>
                                @endif
                            </div>
                            <h1 class="font-display font-bold text-sm sm:text-base leading-tight text-nyakola-forest truncate hc-ink">{{ $topicTitle }}</h1>
                        </div>
                    </div>

                    <div class="pointer-events-auto flex flex-wrap items-center justify-end gap-2">
                        @if(count($videos))
                            <button type="button" @click="toggleVideo()"
                                    :class="videoOpen ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-cream hover:bg-nyakola-fresh'"
                                    class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-extrabold shadow-sm transition">
                                <span x-text="videoOpen ? '■ Tutup video' : '▶ Video pengiring'"></span>
                            </button>
                        @else
                            <button type="button" @click="startGuide()"
                                    class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-extrabold shadow-sm transition bg-nyakola-forest text-nyakola-cream hover:bg-nyakola-fresh">
                                ▶ Panduan Aru
                            </button>
                        @endif
                        <button type="button" @click="toggleBig()"
                                class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-full text-xs font-bold shadow-sm transition bg-nyakola-paper/95 text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint hc-panel hc-ink">
                            <span x-text="big ? '⤡ Kecilkan studio' : '⤢ Perbesar studio'"></span>
                        </button>
                    </div>
                    </div>

                    {{-- Bar tujuan: label koral dan satu kalimat tujuan langkah aktif --}}
                    <div class="pointer-events-auto w-full flex items-start gap-2 max-w-xl bg-nyakola-paper/95 rounded-2xl border border-nyakola-forest/15 shadow-sm px-3 py-2 hc-panel" role="status">
                        <span class="shrink-0 mt-0.5 text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-nyakola-coral text-white" x-text="goalLabel"></span>
                        <p class="text-xs sm:text-sm font-semibold text-nyakola-forest leading-snug line-clamp-2 hc-ink" x-text="goalText"></p>
                    </div>
                </div>

                {{-- Uji sedang berjalan --}}
                <div x-show="busy" x-cloak class="absolute left-1/2 -translate-x-1/2 top-52 lg:top-36 z-20 px-3 py-1.5 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold shadow">
                    Sedang menguji…
                </div>

                {{-- Video pengiring per topik --}}
                @if(count($videos))
                    <div x-show="videoOpen" x-cloak x-transition
                         :style="`bottom: ${overlayBottom}px`"
                         class="absolute left-3 z-30 w-[min(360px,calc(100%-1.5rem))] rounded-2xl overflow-hidden border-2 border-nyakola-yellow/75 bg-[#0C2C22] text-nyakola-paper shadow-2xl">
                        <div class="flex items-center justify-between gap-2 px-3 py-2 bg-[#082018]">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-yellow truncate" x-text="currentVideo.title"></span>
                            <button type="button" @click="toggleVideo()" class="min-w-[32px] min-h-[32px] rounded-lg bg-nyakola-coral text-white text-xs font-extrabold" aria-label="Tutup video">✕</button>
                        </div>
                        <video x-ref="video" :src="currentVideo.src" playsinline preload="metadata" controls class="w-full aspect-video bg-black"></video>
                        <div class="px-3 py-2 text-[11px] leading-snug text-white/85 space-y-1">
                            <p x-show="currentVideo.caption" x-text="currentVideo.caption"></p>
                            <p class="text-white/60">Angka di video bisa sedikit berbeda dari studiomu. Yang penting polanya.<span x-show="currentVideo.by" x-text="' Video oleh ' + currentVideo.by + '.'"></span></p>
                        </div>
                    </div>
                @endif

                {{-- Bara di panggung, di atas baris angka adegan --}}
                <div x-ref="bara" :style="baraStyle()" class="absolute right-3 z-30">
                    <x-bara-ai-drawer :module="$module" :chatLogs="$chatLogs" :anchoredInStage="true" :chips="$baraChips" />
                </div>
            </div>

            {{-- PANEL KANAN: Langkah | Kendali & data | Tips & alat --}}
            <aside id="tour-studio-panel" class="lg:w-[410px] xl:w-[435px] shrink-0 p-3 flex flex-col min-h-0 bg-[#E8DFCB]/80 border-t lg:border-t-0 lg:border-l border-nyakola-forest/15 z-20 hc-panel">
                <div class="bg-nyakola-paper rounded-2xl border border-nyakola-forest/15 shadow-lg flex-1 flex flex-col min-h-0 overflow-hidden hc-panel">
                    <div class="grid grid-cols-3 border-b border-nyakola-forest/10 bg-[#FAF6EC] shrink-0 hc-panel" role="tablist">
                        @foreach(['langkah' => 'Langkah', 'data' => 'Kendali & data', 'tips' => 'Tips & alat'] as $tabKey => $tabLabel)
                            <button type="button" role="tab" @click="tab = '{{ $tabKey }}'" :aria-selected="tab === '{{ $tabKey }}'"
                                    :class="tab === '{{ $tabKey }}' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                    class="min-h-[44px] py-3 text-[11px] font-extrabold uppercase tracking-wider transition">{{ $tabLabel }}</button>
                        @endforeach
                    </div>

                    <div class="flex-1 overflow-y-auto p-3.5 space-y-3 text-sm" x-ref="panel">

                        {{-- ============ TAB LANGKAH ============ --}}
                        <div x-show="tab === 'langkah'" class="space-y-3">
                            @if($isPreviewMode)
                                <p class="rounded-xl bg-nyakola-mint border border-nyakola-fresh/25 px-3 py-2 text-xs text-nyakola-forest leading-relaxed hc-panel hc-ink">
                                    Pratinjau {{ $user?->isAdmin() ? 'admin' : 'mentor' }}: semua langkah terbuka dan dinilai seperti untuk siswa, tetapi tidak ada progres atau tetes yang tercatat.
                                </p>
                            @elseif($isGuest)
                                <p class="rounded-xl bg-nyakola-cream border border-nyakola-forest/15 px-3 py-2 text-xs text-nyakola-forest leading-relaxed hc-panel hc-ink">
                                    Sebagai tamu, langkahmu hanya diingat sementara di perangkat ini. Supaya tersimpan permanen, <a href="{{ route('login') }}" class="font-bold underline">masuk</a> atau <a href="{{ route('register') }}" class="font-bold underline">daftar gratis</a>.
                                </p>
                            @endif

                            {{-- Jalur langkah studio --}}
                            <ol class="grid grid-cols-3 gap-1.5" aria-label="Langkah studio">
                                @foreach($stepNames as $stepKey => $stepLabel)
                                    <li>
                                        <button type="button" @click="go('{{ $stepKey }}')" :disabled="!canOpen('{{ $stepKey }}')"
                                                :aria-current="step === '{{ $stepKey }}' ? 'step' : null"
                                                :class="step === '{{ $stepKey }}' ? 'bg-nyakola-forest text-nyakola-cream border-nyakola-forest' : (isDone('{{ $stepKey }}') ? 'bg-nyakola-mint text-nyakola-forest border-nyakola-fresh/30' : 'bg-white text-nyakola-forest/55 border-nyakola-forest/10')"
                                                class="w-full min-h-[44px] px-2 py-1.5 rounded-xl border text-[11px] font-bold flex items-center gap-1.5 transition disabled:cursor-not-allowed hc-panel">
                                            <span class="w-5 h-5 rounded-full grid place-items-center text-[10px] font-extrabold shrink-0"
                                                  :class="isDone('{{ $stepKey }}') && step !== '{{ $stepKey }}' ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-forest/10'"
                                                  x-text="isDone('{{ $stepKey }}') && step !== '{{ $stepKey }}' ? '✓' : '{{ $loop->iteration }}'"></span>
                                            <span class="truncate">{{ $stepLabel }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ol>

                            @if($mustRead)
                                <div class="rounded-2xl border border-nyakola-forest/15 bg-white p-4 space-y-2 hc-panel">
                                    <x-nyakola-art name="raka-teaching" alt="" class="w-14 h-14 object-contain" />
                                    <h2 class="font-display font-bold text-base text-nyakola-forest hc-ink">Baca materi {{ $topicLabel }} dulu</h2>
                                    <p class="text-xs text-nyakola-forest/80 leading-relaxed hc-muted">Studio membuktikan materi yang sudah kamu baca. Setelah membaca, kamu kembali ke sini dan langkahnya terbuka.</p>
                                    <a href="{{ $chapterUrl }}" class="nyakola-btn-primary inline-flex items-center justify-center w-full min-h-[44px] rounded-full font-bold text-sm">Baca {{ $topicLabel }} →</a>
                                </div>
                            @endif

                            {{-- 1. Amati dan tebak --}}
                            <section x-show="step === 'amati'" class="space-y-3" @if($mustRead) x-cloak @endif>
                                <div class="rounded-2xl border border-nyakola-forest/15 bg-white p-3.5 space-y-2 hc-panel">
                                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-fresh">Amati</p>
                                    @if(! empty($content['story_title']))
                                        <h2 class="font-display font-bold text-base text-nyakola-forest leading-snug hc-ink">{!! $content['story_title'] !!}</h2>
                                    @endif
                                    <div class="text-xs text-nyakola-forest/85 leading-relaxed space-y-1 hc-muted">{!! $observe !!}</div>
                                    <dl class="grid gap-1.5 text-xs">
                                        @foreach(['A', 'B'] as $which)
                                            @if(! empty($tests[$which]['desc']))
                                                <div class="rounded-xl bg-[#FAF6EC] px-2.5 py-2 hc-panel">
                                                    <dt class="font-bold text-nyakola-forest hc-ink">Uji {{ $which }}</dt>
                                                    <dd class="text-nyakola-forest/80 leading-relaxed hc-muted">{!! $tests[$which]['desc'] !!}</dd>
                                                </div>
                                            @endif
                                        @endforeach
                                    </dl>
                                    <p class="text-[11px] text-nyakola-forest/65 hc-muted">Tekan <b>▶ Panduan Aru</b> di atas adegan bila ingin melihat demonya dulu.</p>
                                </div>

                                @if(count($pred['opts'] ?? []))
                                    <fieldset class="rounded-2xl border border-nyakola-forest/15 bg-white p-3.5 space-y-2 hc-panel" :disabled="predLocked">
                                        <legend class="px-1 text-[10px] font-extrabold uppercase tracking-widest text-nyakola-forest/70 hc-muted">Tebakanmu · tidak dinilai</legend>
                                        <p class="text-sm font-semibold text-nyakola-forest leading-snug hc-ink">{!! $pred['q'] !!}</p>
                                        @foreach($pred['opts'] as $i => $opt)
                                            <label class="flex items-start gap-2 rounded-xl border px-2.5 py-2 text-xs cursor-pointer min-h-[44px] transition hc-panel"
                                                   :class="predChoice === {{ $i }} ? 'border-nyakola-forest bg-nyakola-mint' : 'border-nyakola-forest/10 hover:bg-[#FAF6EC]'">
                                                <input type="radio" name="pred" value="{{ $i }}" x-model.number="predChoice" class="mt-0.5 accent-nyakola-forest">
                                                <span class="text-nyakola-forest leading-snug hc-ink">{!! $opt !!}</span>
                                            </label>
                                        @endforeach
                                        <p x-show="predLocked" x-cloak class="text-[11px] text-nyakola-forest/65 hc-muted">Tebakan terkunci setelah Uji A dijalankan.</p>
                                    </fieldset>
                                @endif

                                <button type="button" @click="startTrials()" :disabled="saving"
                                        class="nyakola-btn-primary w-full min-h-[44px] rounded-full font-bold text-sm">Mulai Uji A →</button>
                            </section>

                            {{-- 2–3. Uji A dan Uji B --}}
                            @foreach(['A', 'B'] as $which)
                                <section x-show="step === '{{ $which }}'" x-cloak class="space-y-3">
                                    <div class="rounded-2xl border border-nyakola-forest/15 bg-white p-3.5 space-y-2 hc-panel">
                                        <p class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-fresh">Uji {{ $which }} · percobaanmu</p>
                                        <h2 class="font-display font-bold text-base text-nyakola-forest leading-snug hc-ink">{!! $tests[$which]['title'] ?? 'Uji ' . $which !!}</h2>
                                        <div class="text-xs text-nyakola-forest/85 leading-relaxed hc-muted">{!! $tests[$which]['desc'] ?? '' !!}</div>
                                        <button type="button" @click="runTrial('{{ $which }}')" :disabled="busy || saving || !ready"
                                                class="w-full min-h-[44px] rounded-full bg-nyakola-forest text-nyakola-cream font-bold text-sm hover:bg-nyakola-fresh disabled:opacity-50 transition"
                                                x-text="trialDone('{{ $which }}') ? '↺ Ulangi Uji {{ $which }}' : '▶ Jalankan Uji {{ $which }}'"></button>
                                    </div>

                                    <div x-show="trialDone('{{ $which }}')" x-cloak class="rounded-2xl border border-nyakola-fresh/30 bg-nyakola-mint/70 p-3.5 space-y-2 hc-panel">
                                        <p class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-fresh">Hasil Uji {{ $which }}</p>
                                        <p x-show="readings.{{ $which }}?.read" class="text-sm font-bold text-nyakola-forest hc-ink" x-text="readings.{{ $which }}?.read"></p>
                                        <dl class="grid grid-cols-2 gap-1.5 text-xs" x-show="Object.keys(readings.{{ $which }}?.summary || {}).length">
                                            <template x-for="(value, label) in (readings.{{ $which }}?.summary || {})" :key="label">
                                                <div class="rounded-lg bg-white px-2 py-1.5 hc-panel">
                                                    <dt class="text-[10px] text-nyakola-forest/65 hc-muted" x-text="label"></dt>
                                                    <dd class="font-bold text-nyakola-forest hc-ink" x-text="value"></dd>
                                                </div>
                                            </template>
                                        </dl>
                                        <div x-show="feedback.tests.{{ $which }}" class="text-xs text-nyakola-forest/85 leading-relaxed border-t border-nyakola-forest/10 pt-2 hc-ink">
                                            <span class="font-bold">Yang perlu kamu perhatikan: </span><span x-html="feedback.tests.{{ $which }}"></span>
                                        </div>
                                    </div>

                                    <button type="button" x-show="trialDone('{{ $which }}')" x-cloak
                                            @click="go('{{ $which === 'A' ? 'B' : 'bandingkan' }}')"
                                            class="nyakola-btn-primary w-full min-h-[44px] rounded-full font-bold text-sm">{{ $which === 'A' ? 'Lanjut ke Uji B →' : 'Bandingkan A dan B →' }}</button>
                                </section>
                            @endforeach

                            {{-- 4. Bandingkan --}}
                            <section x-show="step === 'bandingkan'" x-cloak class="space-y-3">
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach(['A', 'B'] as $which)
                                        <div class="rounded-xl border border-nyakola-forest/15 bg-white p-2.5 space-y-1 hc-panel">
                                            <p class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-fresh">Uji {{ $which }}</p>
                                            <p class="text-xs font-bold text-nyakola-forest leading-snug hc-ink" x-text="readings.{{ $which }}?.read || 'Sudah dijalankan'"></p>
                                            <template x-for="(value, label) in (readings.{{ $which }}?.summary || {})" :key="label">
                                                <p class="text-[11px] text-nyakola-forest/75 hc-muted"><span x-text="label"></span>: <b x-text="value"></b></p>
                                            </template>
                                        </div>
                                    @endforeach
                                </div>

                                <fieldset class="rounded-2xl border border-nyakola-forest/15 bg-white p-3.5 space-y-2 hc-panel" :disabled="!!feedback.cmp">
                                    <legend class="px-1 text-[10px] font-extrabold uppercase tracking-widest text-nyakola-forest/70 hc-muted">Bandingkan hasilmu</legend>
                                    <p class="text-sm font-semibold text-nyakola-forest leading-snug hc-ink">{!! $cmp['q'] !!}</p>
                                    @foreach($cmp['opts'] ?? [] as $i => $opt)
                                        <label class="flex items-start gap-2 rounded-xl border px-2.5 py-2 text-xs cursor-pointer min-h-[44px] transition hc-panel"
                                               :class="optionClass('cmp', {{ $i }})">
                                            <input type="radio" name="cmp" value="{{ $i }}" x-model.number="cmpChoice" class="mt-0.5 accent-nyakola-forest">
                                            <span class="text-nyakola-forest leading-snug hc-ink">{!! $opt !!}</span>
                                        </label>
                                    @endforeach
                                    <button type="button" x-show="!feedback.cmp" @click="checkChoice('cmp')" :disabled="cmpChoice === null || saving"
                                            class="w-full min-h-[44px] rounded-full bg-nyakola-forest text-nyakola-cream font-bold text-sm hover:bg-nyakola-fresh disabled:opacity-50 transition">Periksa jawabanku</button>
                                </fieldset>

                                <template x-if="feedback.cmp">
                                    <div class="rounded-2xl border p-3.5 space-y-1.5 text-xs leading-relaxed hc-panel"
                                         :class="feedback.cmp.correct ? 'bg-nyakola-mint border-nyakola-fresh/30' : 'bg-[#FDECE8] border-nyakola-coral/30'">
                                        <p class="font-bold text-sm" :class="feedback.cmp.correct ? 'text-nyakola-fresh' : 'text-nyakola-coral'" x-text="feedback.cmp.correct ? '✓ Tepat.' : 'Belum tepat.'"></p>
                                        <p x-show="feedback.cmp.why" class="text-nyakola-forest hc-ink" x-html="feedback.cmp.why"></p>
                                        <p class="text-nyakola-forest hc-ink" x-html="feedback.cmp.explanation"></p>
                                        <p x-show="feedback.cmp.prediction && feedback.cmp.prediction.correct !== null" class="text-nyakola-forest/75 hc-muted"
                                           x-text="feedback.cmp.prediction?.correct ? 'Tebakanmu di awal juga tepat.' : 'Tebakanmu di awal berbeda dari hasil uji. Itu wajar: uji ada untuk memeriksa tebakan.'"></p>
                                    </div>
                                </template>

                                <button type="button" x-show="feedback.cmp" x-cloak @click="go('misi')"
                                        class="nyakola-btn-primary w-full min-h-[44px] rounded-full font-bold text-sm">Lanjut ke misi →</button>
                            </section>

                            {{-- 5. Misi mandiri --}}
                            <section x-show="step === 'misi'" x-cloak class="space-y-3">
                                <div class="rounded-2xl border border-nyakola-forest/15 bg-white p-3.5 space-y-2 hc-panel">
                                    <div class="flex items-center gap-2">
                                        <x-nyakola-art name="raka-celebrate" alt="" class="w-10 h-10 object-contain shrink-0" />
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-fresh">Misi mandiri<span x-show="t.missionTries" x-text="' · percobaan ' + t.missionTries"></span></p>
                                            <h2 class="font-display font-bold text-base text-nyakola-forest leading-snug hc-ink">{!! $mission['title'] ?: 'Misi ' . $topicLabel !!}</h2>
                                        </div>
                                    </div>
                                    <div class="text-xs text-nyakola-forest/85 leading-relaxed hc-muted">{!! $mission['task'] ?? '' !!}</div>

                                    @if(($control['type'] ?? '') === 'range')
                                        <div class="rounded-xl bg-[#FAF6EC] border border-nyakola-forest/10 p-2.5 space-y-1.5 hc-panel">
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <label for="nk-mission-range" class="font-bold text-nyakola-forest hc-ink">{{ $control['label'] ?: 'Nilai pilihanmu' }}</label>
                                                <output for="nk-mission-range" class="font-mono font-bold text-nyakola-forest bg-white px-2 py-0.5 rounded-lg border border-nyakola-forest/10 hc-panel hc-ink"
                                                        x-text="formatValue(missionValue) + ' {{ $control['unit'] }}'"></output>
                                            </div>
                                            <input id="nk-mission-range" type="range" min="{{ $control['min'] }}" max="{{ $control['max'] }}" step="{{ $control['step'] }}"
                                                   x-model.number="missionValue" @input="sendValue()" :disabled="busy || t.missionPassed"
                                                   class="w-full h-8 accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                            <div class="flex justify-between text-[10px] text-nyakola-forest/60 font-mono hc-muted">
                                                <span>{{ $control['min'] }} {{ $control['unit'] }}</span><span>{{ $control['max'] }} {{ $control['unit'] }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="rounded-xl bg-[#FAF6EC] border border-nyakola-forest/10 px-2.5 py-2 text-xs text-nyakola-forest leading-relaxed hc-panel hc-ink">
                                            Atur pilihanmu langsung di bawah adegan, lalu periksa di sini.
                                        </p>
                                    @endif

                                    <button type="button" x-show="!t.missionPassed" @click="runMission()" :disabled="busy || saving || !ready"
                                            class="w-full min-h-[44px] rounded-full bg-nyakola-forest text-nyakola-cream font-bold text-sm hover:bg-nyakola-fresh disabled:opacity-50 transition">Periksa misiku</button>
                                </div>

                                <div x-show="missionMessage" x-cloak class="rounded-2xl border p-3.5 text-xs leading-relaxed hc-panel"
                                     :class="t.missionPassed ? 'bg-nyakola-mint border-nyakola-fresh/30' : 'bg-[#FDECE8] border-nyakola-coral/30'">
                                    <p class="font-bold text-sm" :class="t.missionPassed ? 'text-nyakola-fresh' : 'text-nyakola-coral'" x-text="t.missionPassed ? '✓ Misi berhasil' : 'Belum berhasil'"></p>
                                    <p x-show="readings.mission?.read" class="text-nyakola-forest font-semibold mt-1 hc-ink" x-text="readings.mission?.read"></p>
                                    <p class="text-nyakola-forest mt-1 hc-ink" x-html="missionMessage"></p>
                                </div>

                                <button type="button" x-show="t.missionPassed" x-cloak @click="go('refleksi')"
                                        class="nyakola-btn-primary w-full min-h-[44px] rounded-full font-bold text-sm">Lanjut ke refleksi →</button>
                            </section>

                            {{-- 6. Refleksi --}}
                            <section x-show="step === 'refleksi'" x-cloak class="space-y-3">
                                <fieldset class="rounded-2xl border border-nyakola-forest/15 bg-white p-3.5 space-y-2 hc-panel" :disabled="!!feedback.ref">
                                    <legend class="px-1 text-[10px] font-extrabold uppercase tracking-widest text-nyakola-forest/70 hc-muted">Refleksi setelah misi</legend>
                                    <p class="text-sm font-semibold text-nyakola-forest leading-snug hc-ink">{!! $ref['q'] !!}</p>
                                    @foreach($ref['opts'] ?? [] as $i => $opt)
                                        <label class="flex items-start gap-2 rounded-xl border px-2.5 py-2 text-xs cursor-pointer min-h-[44px] transition hc-panel"
                                               :class="optionClass('ref', {{ $i }})">
                                            <input type="radio" name="ref" value="{{ $i }}" x-model.number="refChoice" class="mt-0.5 accent-nyakola-forest">
                                            <span class="text-nyakola-forest leading-snug hc-ink">{!! $opt !!}</span>
                                        </label>
                                    @endforeach
                                    <button type="button" x-show="!feedback.ref" @click="checkChoice('ref')" :disabled="refChoice === null || saving"
                                            class="w-full min-h-[44px] rounded-full bg-nyakola-forest text-nyakola-cream font-bold text-sm hover:bg-nyakola-fresh disabled:opacity-50 transition">Periksa jawabanku</button>
                                </fieldset>

                                <template x-if="feedback.ref">
                                    <div class="rounded-2xl border p-3.5 space-y-1.5 text-xs leading-relaxed hc-panel"
                                         :class="feedback.ref.correct ? 'bg-nyakola-mint border-nyakola-fresh/30' : 'bg-[#FDECE8] border-nyakola-coral/30'">
                                        <p class="font-bold text-sm" :class="feedback.ref.correct ? 'text-nyakola-fresh' : 'text-nyakola-coral'" x-text="feedback.ref.correct ? '✓ Tepat.' : 'Belum tepat.'"></p>
                                        <p x-show="feedback.ref.why" class="text-nyakola-forest hc-ink" x-html="feedback.ref.why"></p>
                                        <p class="text-nyakola-forest hc-ink" x-html="feedback.ref.explanation"></p>
                                    </div>
                                </template>

                                <a x-show="feedback.ref" x-cloak href="{{ $after['url'] }}"
                                   class="nyakola-btn-primary flex items-center justify-center w-full min-h-[44px] rounded-full font-bold text-sm">{{ $after['label'] }}</a>
                            </section>

                            <p x-show="stepError" x-cloak class="rounded-xl bg-[#FDECE8] border border-nyakola-coral/30 px-3 py-2 text-xs font-semibold text-nyakola-coral" role="alert" x-text="stepError"></p>
                        </div>

                        {{-- ============ TAB KENDALI & DATA ============ --}}
                        <div x-show="tab === 'data'" x-cloak class="space-y-3">
                            @if(($control['type'] ?? '') === 'range')
                                <div class="rounded-xl border border-nyakola-forest/15 bg-white p-3 space-y-1.5 hc-panel">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-bold text-nyakola-forest hc-ink">{{ $control['label'] ?: 'Nilai pilihanmu' }}</span>
                                        <span class="font-mono font-bold text-nyakola-forest hc-ink" x-text="formatValue(missionValue) + ' {{ $control['unit'] }}'"></span>
                                    </div>
                                    <input type="range" min="{{ $control['min'] }}" max="{{ $control['max'] }}" step="{{ $control['step'] }}" aria-label="{{ $control['label'] ?: 'Nilai pilihanmu' }}"
                                           x-model.number="missionValue" @input="sendValue()" :disabled="step !== 'misi' || busy || t.missionPassed"
                                           class="w-full h-8 accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed disabled:opacity-50">
                                    <p class="text-[11px] text-nyakola-forest/65 hc-muted" x-text="step === 'misi' ? 'Geser untuk melihat angkanya berubah di adegan.' : 'Pengatur ini aktif di langkah Misi.'"></p>
                                </div>
                            @endif

                            <div class="rounded-xl border border-nyakola-forest/15 bg-[#FAF6EC] p-3 space-y-2 hc-panel">
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/80 hc-ink">Tabel percobaanmu</p>
                                <table class="w-full text-xs">
                                    <thead class="text-left text-[10px] uppercase tracking-wider text-nyakola-forest/60 hc-muted">
                                        <tr><th class="py-1 pr-2 font-bold">Uji</th><th class="py-1 font-bold">Hasil</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-nyakola-forest/10">
                                        <template x-for="row in tableRows" :key="row.key">
                                            <tr class="align-top">
                                                <td class="py-1.5 pr-2 font-bold text-nyakola-forest whitespace-nowrap hc-ink" x-text="row.label"></td>
                                                <td class="py-1.5 text-nyakola-forest/85 hc-muted">
                                                    <span x-show="row.read" class="block font-semibold text-nyakola-forest hc-ink" x-text="row.read"></span>
                                                    <span x-text="row.detail"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <p x-show="!tableRows.length" class="text-xs text-nyakola-forest/70 hc-muted">Belum ada percobaan. Jalankan Uji A di tab Langkah, angkanya akan tercatat di sini.</p>
                            </div>

                            <p class="text-[11px] text-nyakola-forest/65 leading-relaxed hc-muted">Angka langsung tampil di bawah adegan. Angka yang ditandai panel hijau tua adalah angka yang dicari.</p>
                        </div>

                        {{-- ============ TAB TIPS & ALAT ============ --}}
                        <div x-show="tab === 'tips'" x-cloak class="space-y-3">
                            @if(! empty($content['formula']))
                                <div class="rounded-xl bg-white border border-nyakola-forest/15 p-3 space-y-1.5 hc-panel">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Rumus kunci</p>
                                    <p class="font-display font-bold text-lg text-nyakola-forest hc-ink">{!! $content['formula'] !!}</p>
                                    @if(! empty($content['formula_desc']))
                                        <p class="text-xs text-nyakola-forest/80 leading-relaxed hc-muted">{!! $content['formula_desc'] !!}</p>
                                    @endif
                                </div>
                            @endif

                            @if(! empty($content['misconception']))
                                <x-maskot-bicara art="bara-observing" name="Bara" label="Hati-hati salah paham">{!! $content['misconception'] !!}</x-maskot-bicara>
                            @endif

                            @if(! empty($content['limit']))
                                <p class="rounded-xl bg-nyakola-mint border border-nyakola-forest/10 px-3 py-2 text-xs text-nyakola-forest leading-relaxed hc-panel hc-ink">
                                    <b>Batas berlakunya.</b> {!! $content['limit'] !!}
                                </p>
                            @endif

                            @if(! empty($content['glossary']))
                                <div class="space-y-1.5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Istilah di topik ini</p>
                                    <dl class="space-y-1.5">
                                        @foreach($content['glossary'] as [$term, $meaning])
                                            <div class="rounded-xl bg-white border border-nyakola-forest/10 px-3 py-2 text-xs hc-panel">
                                                <dt class="font-bold text-nyakola-forest hc-ink">{!! $term !!}</dt>
                                                <dd class="text-nyakola-forest/80 leading-relaxed hc-muted">{!! $meaning !!}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endif

                            <div class="rounded-xl bg-[#FAF6EC] border border-nyakola-forest/10 p-3 space-y-1 text-xs text-nyakola-forest/85 leading-relaxed hc-panel hc-muted">
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70">Alat di studio</p>
                                <p>Seret adegan untuk memutar sudut pandang, cubit atau gulir untuk mendekat.</p>
                                <p><b>Mode ringan</b> mengganti adegan 3D dengan gambar datar bila perangkatmu terasa berat. Semua langkah tetap bisa diselesaikan.</p>
                                <button type="button" x-show="lightAvailable" x-cloak @click="toggleLight()" :aria-pressed="lightOn ? 'true' : 'false'"
                                        class="mt-1 inline-flex items-center gap-2 min-h-[44px] px-4 rounded-full text-xs font-bold border transition"
                                        :class="lightOn ? 'bg-nyakola-forest text-nyakola-cream border-nyakola-forest' : 'bg-nyakola-paper text-nyakola-forest border-nyakola-forest/20 hover:bg-nyakola-mint hc-panel hc-ink'">
                                    <span x-text="lightOn ? '✓ Mode ringan aktif · kembali ke 3D' : 'Pakai mode ringan'"></span>
                                </button>
                                <p><b>Perbesar studio</b> memenuhi layar. Tekan Esc atau tombol yang sama untuk kembali.</p>
                            </div>

                            @if(! empty($content['takeaway']))
                                <p class="rounded-xl bg-nyakola-forest text-nyakola-cream px-3 py-2.5 text-xs leading-relaxed"><b class="text-nyakola-yellow">Intisari.</b> {!! $content['takeaway'] !!}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        {{-- BAWAH: pilihan topik modul --}}
        <footer class="lg:h-20 bg-[#FAF6EC] border-t border-nyakola-forest/15 px-3 sm:px-5 py-2 flex flex-col lg:flex-row lg:items-center gap-2 lg:gap-3 shrink-0 z-20 hc-panel" aria-label="Topik modul">
            <div class="hidden lg:flex flex-col shrink-0 pr-3 border-r border-nyakola-forest/15">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-forest/70 hc-muted">Topik modul ini</span>
                <span class="font-display font-bold text-xs text-nyakola-forest hc-ink">{{ count($titles) }} topik</span>
            </div>
            <div class="flex items-center gap-2 min-w-0 overflow-x-auto p-1 -m-1 lg:flex-1">
                @foreach($titles as $i => $topicName)
                    @php
                        $st = $statuses[$i] ?? ['read' => false, 'studio' => false, 'done' => false];
                        $isHere = $i === $k;
                        // Topik yang materinya belum dibaca dibuka lewat materinya dulu, bukan langsung ke studionya.
                        $toStudio = $isHere || $isPreviewMode || $st['read'] || $st['done'];
                        $lockedText = $isHere ? null : ($st['locked'] ?? null);
                        $note = $isHere ? 'Sedang dibuka' : ($st['done'] ? 'Selesai' : ($st['studio'] ? 'Latihan menunggu' : ($toStudio ? 'Buka studionya' : 'Baca materi dulu')));
                    @endphp
                    @if($lockedText !== null)
                        <x-lock-tip :id="'strip-lock-'.($i + 1)" :text="\App\Services\TopicFlow::topicLabel($i).' masih terkunci. '.$lockedText" class="shrink-0">
                        <button type="button" aria-disabled="true" aria-describedby="strip-lock-{{ $i + 1 }}"
                                class="flex items-center gap-2 px-2.5 py-1.5 min-h-[44px] rounded-xl border border-dashed border-nyakola-forest/25 bg-transparent text-left min-w-[175px] max-w-[240px] shrink-0 cursor-not-allowed hc-panel">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 bg-nyakola-forest/10 text-nyakola-forest/65"><x-lock-icon class="w-3.5 h-3.5" /></span>
                            <span class="min-w-0">
                                <span class="block text-[11px] font-bold text-nyakola-forest/65 truncate hc-muted">{{ $topicName }}</span>
                                <span class="block text-[10px] text-nyakola-forest/65 truncate hc-muted">Terkunci</span>
                            </span>
                        </button>
                        </x-lock-tip>
                        @continue
                    @endif
                    <a href="{{ $toStudio ? route('learn.simulation', ['slug' => $module->slug, 'topik' => $i + 1]) : route('learn.chapter', [$module->slug, $i + 1]) }}"
                       @if($isHere) aria-current="page" @endif
                       class="flex items-center gap-2 px-2.5 py-1.5 min-h-[44px] rounded-xl border text-left transition min-w-[175px] max-w-[240px] shrink-0 {{ $isHere ? 'bg-white border-nyakola-coral ring-2 ring-nyakola-coral/25 shadow-sm' : 'bg-nyakola-paper/80 border-nyakola-forest/15 hover:bg-white' }} hc-panel">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-extrabold shrink-0 {{ $st['done'] ? 'bg-nyakola-fresh text-white' : ($isHere ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-yellow') }}">{{ $st['done'] ? '✓' : ($roman[$i] ?? $i + 1) }}</span>
                        <span class="min-w-0">
                            <span class="block text-[11px] font-bold text-nyakola-forest truncate hc-ink">{{ $topicName }}</span>
                            <span class="block text-[10px] text-nyakola-ink/70 truncate hc-muted">{{ $note }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                {{-- Setelah misi berhasil, tombol ini langsung menuju 5 soal latihan di halaman materi. --}}
                <a href="{{ $chapterUrl }}" :href="t.missionPassed ? @js($quizUrl) : @js($chapterUrl)" class="inline-flex items-center px-4 min-h-[44px] rounded-xl text-xs font-extrabold bg-nyakola-forest text-nyakola-cream hover:bg-nyakola-fresh transition">← Kembali ke materi {{ $topicLabel }}</a>
                <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex lg:hidden xl:inline-flex items-center px-3.5 min-h-[44px] rounded-xl text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">Ringkasan modul</a>
            </div>
        </footer>
    </div>
</div>

{{-- Tidak terbuka sendiri: pengguna baru cukup melihat satu panduan, yaitu cara belajar di Cek awal. --}}
<x-page-guide key="studio-topik" :auto="false"
    title="Cara memakai studio"
    :steps="[
        ['title' => 'Bar tujuan', 'body' => 'Kalimat di atas adegan selalu menyebut apa yang sedang kamu cari di langkah ini.'],
        ['title' => 'Langkah di panel kanan', 'body' => 'Amati dan tebak, jalankan Uji A dan Uji B, bandingkan hasilnya, selesaikan misi, lalu refleksi. Tombol kuning membawamu ke langkah berikutnya.'],
        ['title' => 'Angka langsung', 'body' => 'Angka di bawah adegan berubah saat kamu mencoba. Semua percobaanmu tercatat di tab Kendali & data.'],
        ['title' => 'Aru dan Bara', 'body' => 'Panduan Aru memperagakan langkah Amati. Bara di pojok kanan bawah menjawab pertanyaanmu tentang topik ini.'],
    ]" />
@endsection

@push('scripts')
<script src="{{ asset('js/nyakola-topic-studio.js') }}?v={{ filemtime(public_path('js/nyakola-topic-studio.js')) }}"></script>
<script>
    // Tombol "?" di rel memanggil fungsi ini; panduannya komponen x-page-guide.
    window.startNyakolaStudioTour = () => window.dispatchEvent(new CustomEvent('nyakola-guide'));
</script>
@endpush
