@extends('layouts.app')

@section('content')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
    $totalChapters = max(1, $chapters->count());
    $currentPos = $chapters->search(fn($c) => $c->id === $chapter->id) + 1;
    $progressPercent = (int) round(($currentPos / $totalChapters) * 100);
    $paragraphs = array_filter(array_map('trim', preg_split("/\r\n\r\n|\n\n/", $chapter->body_narrative)));
    $workedSteps = $chapter->worked_example_json['steps'] ?? [];
    $showMicrohydroDiagram = $currentPos === 1 && ((($module->simulation_config_json['diagram_style'] ?? '') === 'microhydro_schematic') || str_contains(strtolower($module->slug), 'mikrohidro'));
    // Modul topik (asal paket): bab = topik, dengan studio dan latihan per topik.
    $isTopic = $isTopicModule ?? false;
    $unit = $isTopic ? 'topik' : 'bab';
    $unitLabel = fn ($c) => $isTopic ? \Illuminate\Support\Str::before($c->badge_label, ' ·') : 'Bab '.str_pad($c->order_index, 2, '0', STR_PAD_LEFT);
    $evaluationUrl = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
    if ($isTopic) {
        $studioUrl = route('learn.simulation', ['slug' => $module->slug, 'topik' => $topicNumber]);
        // Sebelum latihan terbuka, studio adalah langkah berikutnya. Setelah latihan selesai, topik berikutnya.
        $studioIsNext = $isPreview || !$quizOpen;
        $nextIsPrimary = false; // tombol lanjut siswa dan tamu diatur gembok ($nextGate)
        $studioSteps = [
            'Uji A' => !empty($topicState['trialA']),
            'Uji B' => !empty($topicState['trialB']),
            'Bandingkan' => !empty($topicState['cmpChecked']),
            'Misi mandiri' => !empty($topicState['missionPassed']),
            'Refleksi' => !empty($topicState['refChecked']),
        ];
    } else {
        $studioUrl = url('/modul/' . $module->slug . '/simulasi');
        $nextIsPrimary = true;
    }
    $isGuest = ($user ?? null) === null;
    $gated = $isTopic && !$isPreview;
    $afterLastUrl = $isTopic ? ($isGuest ? null : $evaluationUrl) : $studioUrl;
    // Materi pendalaman. Modul bab: resources/nyakola-native/extra/<KODE>.json ("chapters").
    // Modul topik: extra/<berkas>.json di samping paketnya ("topics"). Satu entri per bab/topik.
    $extraFile = $isTopic
        ? app(\App\Services\ExtraMaterial::class)->path($module)
        : resource_path('nyakola-native/extra/'.$module->code.'.json');
    $extra = $extraFile && is_file($extraFile)
        ? (json_decode((string) file_get_contents($extraFile), true)[$isTopic ? 'topics' : 'chapters'][$currentPos - 1] ?? null)
        : null;
    // Modul topik: analogi Raka adalah kaitan sehari-hari dari materi pendalaman.
    $analogy = $isTopic ? ($extra['life'] ?? null) : $chapter->local_analogy;
@endphp

<div
    x-data="chapterReader()"
    x-init="initReader()"
    @keydown.window.arrow-left="goPrev()"
    @keydown.window.arrow-right="goNext()"
    @nk-quiz-checked="onQuizChecked()"
    class="max-w-3xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-8"
>
    @if($isPreview)
        @include('learn.partials.preview-strip', ['manageLabel' => 'Ubah bab ini'])
    @endif
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest transition hc-muted">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
            </svg>
            <span>Ringkasan modul</span>
        </a>

        <div class="flex items-center gap-2.5">
            <button
                id="tour-chapter-audio"
                type="button"
                @click="toggleReadAloud()"
                :class="readingAloud ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint'"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold transition hc-panel"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5zM15.54 8.46a5 5 0 010 7.07"/>
                </svg>
                <span x-text="readingAloud ? 'Hentikan suara' : 'Dengarkan bab'"></span>
            </button>

            <div id="tour-chapter-toc" class="relative" x-data="{ tocOpen: false }">
                <button
                    type="button"
                    @click="tocOpen = !tocOpen"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel"
                >
                    <span>Daftar {{ $unit }} ({{ $currentPos }}/{{ $totalChapters }})</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>

                <div
                    x-show="tocOpen"
                    @click.outside="tocOpen = false"
                    x-transition
                    class="absolute right-0 mt-2 w-72 rounded-2xl nyakola-surface p-2 z-40 space-y-1"
                    style="display: none;"
                >
                    @foreach($chapters as $c)
                        @if($lockedText = $topicLocks[$c->order_index] ?? null)
                            <x-lock-tip :id="'toc-lock-'.$c->order_index" :text="$lockedText" class="w-full">
                            <button
                                type="button"
                                aria-disabled="true"
                                aria-describedby="toc-lock-{{ $c->order_index }}"
                                class="w-full text-left flex items-start gap-2.5 min-h-11 px-3.5 py-2.5 rounded-xl text-xs text-nyakola-forest/65 cursor-not-allowed hc-muted"
                            >
                                <x-lock-icon class="w-3.5 h-3.5 mt-0.5" />
                                <span>
                                    <span class="block text-[10px]">{{ $c->badge_label }} · Terkunci</span>
                                    <span class="block mt-0.5 leading-snug">{{ $c->title }}</span>
                                </span>
                            </button>
                            </x-lock-tip>
                            @continue
                        @endif
                        <a
                            href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $c->order_index]) }}"
                            class="block px-3.5 py-2.5 rounded-xl text-xs transition {{ $c->id === $chapter->id ? 'bg-nyakola-forest text-nyakola-yellow font-bold' : 'text-nyakola-forest hover:bg-nyakola-mint hc-ink' }}"
                        >
                            <span class="block text-[10px] opacity-75">{{ $c->badge_label }}</span>
                            <span class="block mt-0.5 leading-snug">{{ $c->title }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-2">
        <div class="w-full h-1.5 rounded-full bg-nyakola-mint overflow-hidden">
            <div class="h-full rounded-full bg-nyakola-fresh transition-all duration-500" style="width: {{ $progressPercent }}%"></div>
        </div>
        <div class="flex items-center justify-between text-[11px] font-semibold text-nyakola-forest/60 hc-muted">
            <span>{{ $chapter->badge_label }}</span>
            <span>Sekitar {{ $chapter->reading_minutes }} menit baca</span>
        </div>
    </div>

    <article id="chapter-reading-body" class="nyakola-surface rounded-[2.25rem] p-7 sm:p-12 space-y-9">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 border-b border-nyakola-forest/10 pb-8">
            <div class="space-y-3">
                <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">{{ $chapter->badge_label }}</span>
                <h1 class="font-display font-extrabold text-2xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">
                    {{ $chapter->title }}
                </h1>
            </div>
            <div class="w-16 h-16 rounded-2xl bg-nyakola-mint/70 border border-nyakola-fresh/15 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="raka-reading" alt="Raka membaca materi" class="w-full h-full" />
            </div>
        </header>

        <div class="space-y-5 text-base sm:text-[1.06rem] text-nyakola-forest/85 leading-[1.85] hc-ink">
            @foreach($paragraphs as $p)
                <p>{{ $p }}</p>
            @endforeach
        </div>

        @if($isTopic)
            @include('learn.partials.topic-content', ['part' => 'awal'])
        @endif

        @if($showMicrohydroDiagram)
            <figure class="rounded-3xl overflow-hidden border border-nyakola-forest/10 bg-[#FDF4E3] p-4 space-y-2">
                <x-nyakola-art name="microhydro-diagram" alt="Skema Pembangkit Listrik Tenaga Mikrohidro (PLTMH)" class="w-full h-auto rounded-2xl" />
                <figcaption class="text-xs text-nyakola-forest/70 text-center">Skema sistem Pembangkit Listrik Tenaga Mikrohidro (PLTMH) dari sumber air hingga rumah warga.</figcaption>
            </figure>
        @endif

        @if(isset($progress) && $progress && !empty($progress->detected_misconceptions_json))
            <x-maskot-bicara art="bara-observing" name="Bara" label="Catatan dari cek awalmu">
                Ada <strong>{{ count($progress->detected_misconceptions_json) }} bagian</strong> yang masih perlu diluruskan. Perhatikan cara kerja dan contoh hitungannya di modul ini, lalu buktikan di studio.
            </x-maskot-bicara>
        @endif

        @if($analogy)
            <x-maskot-bicara art="raka-teaching" name="Raka" label="Analogi dari sekitar kita">{{ $analogy }}</x-maskot-bicara>
        @endif

        @if(!empty($chapter->process_steps_json))
            <section class="space-y-4">
                <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Urutan proses dan konsep kunci</h2>
                <div class="space-y-3">
                    @foreach($chapter->process_steps_json as $idx => $step)
                        <div class="p-5 rounded-2xl bg-nyakola-mint/50 border border-nyakola-fresh/15 flex items-start gap-4 hc-panel">
                            <span class="w-7 h-7 rounded-xl bg-nyakola-forest text-nyakola-yellow font-display font-extrabold text-xs flex items-center justify-center shrink-0 mt-0.5">
                                {{ $idx + 1 }}
                            </span>
                            <p class="text-sm sm:text-base text-nyakola-forest/90 leading-relaxed hc-ink">{{ $step }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if(!empty($chapter->worked_example_json))
            <section class="rounded-3xl bg-nyakola-forest text-nyakola-cream p-6 sm:p-9 space-y-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-yellow">{!! $isTopic && ($topic['worked_title'] ?? '') !== '' ? $topic['worked_title'] : 'Contoh hitungan' !!}</span>
                        @if(!empty($chapter->worked_example_json['formula']))
                            <div class="p-4 rounded-2xl bg-black/25 font-mono text-xs sm:text-sm text-nyakola-yellow overflow-x-auto">
                                {{ $chapter->worked_example_json['formula'] }}
                            </div>
                        @endif
                        @if(!empty($chapter->worked_example_json['case']))
                            <p class="text-sm text-nyakola-mint/90 leading-relaxed pt-1">
                                {{ $chapter->worked_example_json['case'] }}
                            </p>
                        @endif
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-nyakola-cream p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                        <img
                            :src="revealedSteps >= totalWorkedSteps ? @js(asset('images/nyakola/raka_happy.webp')) : @js(asset('images/nyakola/raka_thinking.webp'))"
                            alt="Raka menemani contoh hitungan"
                            class="w-full h-full object-contain select-none"
                        >
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($workedSteps as $sIdx => $wStep)
                        <div
                            x-show="revealedSteps > {{ $sIdx }}"
                            x-transition
                            class="p-4 rounded-2xl bg-white/[0.08] border border-nyakola-mint/15 text-xs sm:text-sm leading-relaxed text-white"
                        >
                            {{ $wStep }}
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                    <button
                        type="button"
                        x-show="revealedSteps < totalWorkedSteps"
                        @click="revealedSteps++"
                        class="min-h-11 px-5 py-2.5 rounded-full bg-nyakola-cream text-nyakola-forest font-bold text-xs hover:bg-white transition"
                    >
                        Buka langkah berikutnya (<span x-text="revealedSteps"></span>/<span x-text="totalWorkedSteps"></span>)
                    </button>

                    @if(!empty($chapter->worked_example_json['conclusion']))
                        <div
                            x-show="revealedSteps >= totalWorkedSteps"
                            class="w-full p-4 rounded-2xl bg-nyakola-yellow/15 border border-nyakola-yellow/40 text-xs sm:text-sm text-nyakola-yellow font-semibold"
                            style="display: none;"
                        >
                            Kesimpulan: {{ $chapter->worked_example_json['conclusion'] }}
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if($isTopic)
            @include('learn.partials.topic-content', ['part' => 'akhir'])
        @endif

        @include('learn.partials.chapter-extra', ['extra' => $extra, 'skipLife' => $isTopic])

        @if($chapter->key_takeaway)
            <x-maskot-bicara art="raka-proud" name="Raka" label="Intisari {{ $unit }} ini"><strong>{{ $chapter->key_takeaway }}</strong></x-maskot-bicara>
        @endif
    </article>

    @if($isTopic)
        @php
            $mission = $topic['studio']['mission'] ?? [];
            $observe = $topic['studio']['observe'] ?? '';
            $storyTitle = $topic['story_title'] ?? '';
        @endphp
        <section id="studio-topik" class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-6 sm:p-9 space-y-5 hc-panel">
            <div class="space-y-2">
                <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-yellow">Studio {{ mb_strtolower($unitLabel($chapter)) }}</span>
                <h2 class="font-display font-extrabold text-xl sm:text-2xl leading-snug">{!! ($mission['title'] ?? '') !== '' ? $mission['title'] : 'Buktikan di studio' !!}</h2>
                @if($storyTitle !== '' || $observe !== '')
                    <p class="text-sm sm:text-base text-nyakola-cream/90 leading-relaxed">@if($storyTitle !== '')<strong class="text-nyakola-cream">{!! $storyTitle !!}.</strong> @endif{!! $observe !!}</p>
                @endif
            </div>
            @if(!$isPreview)
                <ul class="flex flex-wrap gap-2" aria-label="Langkah di studio">
                    @foreach($studioSteps as $label => $done)
                        <li class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold {{ $done ? 'bg-nyakola-fresh text-white' : 'bg-white/10 text-nyakola-cream/80' }}">{{ $done ? '✓ ' : '' }}{{ $label }}</li>
                    @endforeach
                </ul>
            @else
                <p class="text-xs sm:text-sm text-nyakola-cream/75">Uji A, Uji B, bandingkan hasilnya, selesaikan misi mandiri, lalu refleksi singkat.</p>
            @endif
            @php
                $studioBtn = $studioIsNext ? 'nyakola-btn-primary' : 'bg-nyakola-cream text-nyakola-forest hover:bg-white';
                $studioText = $studioIsNext ? 'Lanjut ke studio topik ini' : 'Buka studio lagi';
            @endphp
            @if(!$isPreview)
                <form method="POST" action="{{ route('learn.topic.read', [$module->slug, $topicNumber]) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2.5 min-h-11 px-7 py-3.5 rounded-full text-sm font-bold transition {{ $studioBtn }}">
                        <span>{{ $studioText }}</span><span aria-hidden="true">→</span>
                    </button>
                </form>
            @else
                <a href="{{ $studioUrl }}" class="inline-flex items-center gap-2.5 min-h-11 px-7 py-3.5 rounded-full text-sm font-bold transition {{ $studioBtn }}">
                    <span>{{ $studioText }}</span><span aria-hidden="true">→</span>
                </a>
            @endif
        </section>

        @if($quizItems->isNotEmpty())
            @include('learn.partials.topic-quiz', ['isPreview' => $isPreview])
        @endif
    @endif

    <div class="flex justify-center opacity-70">
        <div class="w-48">
            <x-nyakola-art name="sulur-flora" alt="Sulur Flora" class="w-full h-auto" />
        </div>
    </div>

    <nav class="flex flex-wrap items-center justify-between gap-x-2 gap-y-3 sm:gap-4 pt-2">
        @if($prevChapter)
            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $prevChapter->order_index]) }}" class="inline-flex items-center gap-2 min-h-11 px-4 sm:px-6 py-3.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs sm:text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                </svg>
                <span>{{ $isTopic ? 'Topik sebelumnya' : 'Bab sebelumnya' }}</span>
            </a>
        @elseif($isPreview)
            <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-full text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest transition hc-muted">
                ← Ringkasan modul
            </a>
        @else
            <a href="{{ route('learn.diagnostic', $module->slug) }}" class="inline-flex items-center gap-2 min-h-11 px-4 sm:px-5 py-3 rounded-full text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest transition hc-muted">
                Ulangi cek awal
            </a>
        @endif

        @php
            $navQuiet = 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint font-bold hc-panel';
            $navNext = $nextIsPrimary ? 'nyakola-btn-primary' : $navQuiet;
        @endphp
        @if($gated)
            @php
                $nextLabel = 'Lanjut ke '.($nextChapter ? $unitLabel($nextChapter) : 'Evaluasi');
                $guestFinish = $isGuest && !$nextChapter;
            @endphp
            <div class="ml-auto max-w-full flex items-center justify-end">
                <x-lock-tip id="next-hint" :text="$nextGate['open'] ? '' : $nextGate['hints'][$nextGate['left']]" live="hint" x-show="!gate.open" :style="$nextGate['open'] ? 'display:none' : ''">
                <button type="button" aria-disabled="true" aria-describedby="next-hint" data-next-locked
                    class="inline-flex items-center gap-2.5 min-h-11 px-4 sm:px-7 py-3.5 rounded-full bg-nyakola-forest/10 border border-nyakola-forest/15 text-nyakola-forest/65 text-xs sm:text-sm font-bold cursor-not-allowed hc-panel hc-muted">
                    <x-lock-icon />
                    <span>{{ $nextLabel }} →</span>
                </button>
                </x-lock-tip>
                <div x-show="gate.open" data-next-open @if(!$nextGate['open']) style="display:none" @endif class="flex flex-wrap items-center justify-end gap-3">
                    @if($guestFinish)
                        <a href="{{ route('register') }}" class="inline-flex items-center min-h-11 px-5 rounded-full text-xs sm:text-sm {{ $navQuiet }}">Daftar gratis</a>
                        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 px-7 py-3.5 rounded-full nyakola-btn-primary text-xs sm:text-sm">Masuk untuk ikut Evaluasi →</a>
                    @else
                        <a href="{{ $nextChapter ? route('learn.chapter', ['slug' => $module->slug, 'order' => $nextChapter->order_index]) : $evaluationUrl }}"
                            :class="done ? 'nyakola-btn-primary' : @js($navQuiet)"
                            class="inline-flex items-center gap-2.5 min-h-11 px-7 py-3.5 rounded-full text-xs sm:text-sm">
                            <span>{{ $nextLabel }}</span> <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </div>
                {{-- Pembaca layar diberi tahu saat syaratnya berubah; di layar, syaratnya ada di penjelasan gembok. --}}
                <p role="status" class="sr-only" x-text="gate.changed ? hint : ''"></p>
            </div>
            @if($guestFinish)
                <p x-show="gate.open" @if(!$nextGate['open']) style="display:none" @endif class="basis-full text-xs sm:text-sm text-nyakola-forest/80 leading-relaxed sm:text-right hc-muted">
                    Semua topik selesai. Masuk atau daftar gratis untuk mengikuti Evaluasi dan menyimpan progresmu. Di akunmu, modul ini dimulai lagi dari Cek awal.
                </p>
            @endif
        @elseif($nextChapter)
            <a x-ref="next" href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $nextChapter->order_index]) }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full {{ $navNext }} text-xs sm:text-sm">
                <span>Lanjut ke {{ $unitLabel($nextChapter) }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        @elseif($isTopic)
            <a x-ref="next" href="{{ $evaluationUrl }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full {{ $navNext }} text-xs sm:text-sm">
                <span>Lanjut ke Evaluasi</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        @else
            <a href="{{ $studioUrl }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                <span>{{ $isPreview ? 'Lanjut ke studio' : 'Buktikan di studio →' }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        @endif
    </nav>
</div>
@endsection

@push('scripts')
<script>
    function chapterReader() {
        return {
            revealedSteps: 1,
            totalWorkedSteps: {{ count($workedSteps) }},
            readingAloud: false,
            prevUrl: @js($prevChapter ? route('learn.chapter', ['slug' => $module->slug, 'order' => $prevChapter->order_index]) : null),
            nextUrl: @js($nextChapter ? route('learn.chapter', ['slug' => $module->slug, 'order' => $nextChapter->order_index]) : $afterLastUrl),
            // Gembok tombol lanjut modul topik, dihitung server (TopicFlow::gates). null untuk modul bab dan pratinjau staf.
            gate: @js($gated ? $nextGate + ['changed' => false] : null),
            get done() { return !!this.gate && this.gate.mission && this.gate.left === 0; },
            get hint() {
                if (!this.gate.open) return this.gate.hints[this.gate.left];
                return this.done ? @js($gated ? ($isGuest && !$nextChapter
                    ? 'Semua topik selesai. Masuk atau daftar gratis untuk mengikuti Evaluasi.'
                    : ($nextChapter ? $unitLabel($nextChapter) : 'Evaluasi').' sudah terbuka. Kamu siap lanjut.') : '') : '';
            },
            initReader() {
                // Halaman topik yang dipulihkan tombol kembali peramban dimuat ulang supaya gemboknya tidak basi.
                if (this.gate) window.addEventListener('pageshow', (e) => { if (e.persisted) window.location.reload(); });
                @if(auth()->check() && !($isPreviewMode ?? false))
                setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        fetch(@js(route('learn.track-time', $module->slug)), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify({ seconds: 30 })
                        }).catch(() => {});
                    }
                }, 30000);
                @endif
            },
            // Setiap soal yang diperiksa mengurangi sisa. Setelah soal terakhir, tombol lanjut langsung terbuka tanpa muat ulang.
            onQuizChecked() {
                if (!this.gate) return;
                this.gate.left = Math.max(0, this.gate.left - 1);
                this.gate.changed = true;
                if (this.done && this.gate.waitsOnlyHere) this.gate.open = true;
            },
            typing() {
                const el = document.activeElement;
                return ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName) || !!el.closest('[data-quiz-item]');
            },
            goPrev() {
                if (this.prevUrl && !this.typing()) {
                    window.location.href = this.prevUrl;
                }
            },
            goNext() {
                if (this.typing()) return;
                if (this.gate && !this.gate.open) return window.dispatchEvent(new CustomEvent('nyakola-lock-tip', { detail: 'next-hint' }));
                if (this.nextUrl) {
                    window.location.href = this.nextUrl;
                }
            },
            toggleReadAloud() {
                if (!('speechSynthesis' in window)) return;
                if (this.readingAloud) {
                    window.speechSynthesis.cancel();
                    window.dispatchEvent(new CustomEvent('nyakola-stop-speech'));
                    this.readingAloud = false;
                    return;
                }
                const el = document.getElementById('chapter-reading-body');
                const rawText = (el ? el.innerText : '').replace(/\s+/g, ' ').trim();
                if (!rawText) return;
                const chunks = rawText.match(/[^.!?]{1,210}(?:[.!?]+|$)/g) || [rawText];
                window.speechSynthesis.cancel();
                window.dispatchEvent(new CustomEvent('nyakola-stop-speech'));
                this.readingAloud = true;
                let idx = 0;

                const speakNext = () => {
                    if (!this.readingAloud || idx >= chunks.length) {
                        this.readingAloud = false;
                        return;
                    }
                    const utter = new SpeechSynthesisUtterance(chunks[idx++]);
                    utter.lang = 'id-ID';
                    utter.rate = 0.96;
                    utter.onend = speakNext;
                    utter.onerror = () => { this.readingAloud = false; };
                    window.speechSynthesis.speak(utter);
                };
                speakNext();
            }
        }
    }

</script>
@endpush
