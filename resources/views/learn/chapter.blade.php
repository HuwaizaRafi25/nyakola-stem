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
@endphp

<div
    x-data="chapterReader()"
    x-init="initReader()"
    @keydown.window.arrow-left="goPrev()"
    @keydown.window.arrow-right="goNext()"
    class="max-w-3xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-8"
>
    @if($isPreview)
        <div class="p-4 rounded-2xl bg-nyakola-yellow/25 border border-nyakola-yellow/70 flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="font-bold text-nyakola-forest">Mode Pratinjau {{ $user->isAdmin() ? 'Admin' : 'Mentor' }} — Waktu baca &amp; progres tidak dicatat.</span>
            @if($canManage)
                <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-3.5 py-1.5 rounded-full nyakola-btn-primary text-[11px]">Edit Bab di Studio Mentor</a>
            @endif
        </div>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest transition hc-muted">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
            </svg>
            <span>Peta Modul {{ $module->code }}</span>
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
                <span x-text="readingAloud ? 'Hentikan Audio' : 'Dengarkan Bab'"></span>
            </button>

            <div id="tour-chapter-toc" class="relative" x-data="{ tocOpen: false }">
                <button
                    type="button"
                    @click="tocOpen = !tocOpen"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel"
                >
                    <span>Daftar Bab ({{ $currentPos }}/{{ $totalChapters }})</span>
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
            <span>Estimasi {{ $chapter->reading_minutes }} menit baca • Panah keyboard aktif</span>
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

        @if($showMicrohydroDiagram)
            <figure class="rounded-3xl overflow-hidden border border-nyakola-forest/10 bg-[#FDF4E3] p-4 space-y-2">
                <x-nyakola-art name="microhydro-diagram" alt="Skema Pembangkit Listrik Tenaga Mikrohidro (PLTMH)" class="w-full h-auto rounded-2xl" />
                <figcaption class="text-xs text-nyakola-forest/70 text-center">Skema sistem Pembangkit Listrik Tenaga Mikrohidro (PLTMH) dari sumber air hingga rumah warga.</figcaption>
            </figure>
        @endif

        @if(isset($progress) && $progress && !empty($progress->detected_misconceptions_json))
            <aside class="rounded-3xl bg-nyakola-yellow/25 border border-nyakola-forest/15 p-5 sm:p-6 flex items-start gap-4 hc-panel">
                <div class="w-12 h-12 rounded-2xl bg-nyakola-paper p-1.5 shrink-0 border border-nyakola-forest/10">
                    <x-nyakola-art name="bara-observing" alt="Catatan adaptif Bara" class="w-full h-full" />
                </div>
                <div class="space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-forest hc-ink">Penyesuaian Belajar Adaptif • Catatan Bara</span>
                    <p class="text-xs sm:text-sm text-nyakola-forest/85 leading-relaxed hc-ink">
                        Dari pemetaan awalmu, perhatikan bagian mekanisme fisis dan contoh hitungan di modul ini yang terkait topik:
                        <strong class="font-mono">{{ implode(', ', $progress->detected_misconceptions_json) }}</strong>, lalu uji pembuktiannya di Studio Simulasi 3D.
                    </p>
                </div>
            </aside>
        @endif

        @if($chapter->local_analogy)
            <aside class="rounded-3xl bg-nyakola-cream/90 border border-nyakola-forest/10 p-6 sm:p-8 flex flex-col sm:flex-row items-start gap-5 hc-panel">
                <div class="w-20 h-20 rounded-2xl bg-nyakola-mint/70 p-1.5 shrink-0">
                    <x-nyakola-art name="raka-teaching" alt="Raka menjelaskan analogi lokal" class="w-full h-full" />
                </div>
                <div class="space-y-1.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Analogi Kearifan Lokal Nusantara</span>
                    <p class="text-sm sm:text-base text-nyakola-forest leading-relaxed hc-ink">{{ $chapter->local_analogy }}</p>
                </div>
            </aside>
        @endif

        @if(!empty($chapter->process_steps_json))
            <section class="space-y-4">
                <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Urutan Mekanisme & Konsep Kunci</h2>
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
                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-yellow">Contoh Perhitungan Rekayasa (Worked Example)</span>
                        @if(!empty($chapter->worked_example_json['formula']))
                            <div class="p-4 rounded-2xl bg-black/25 font-mono text-xs sm:text-sm text-nyakola-yellow overflow-x-auto">
                                {{ $chapter->worked_example_json['formula'] }}
                            </div>
                        @endif
                        <p class="text-sm text-nyakola-mint/90 leading-relaxed pt-1">
                            {{ $chapter->worked_example_json['case'] ?? '' }}
                        </p>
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
                        class="px-5 py-2.5 rounded-full nyakola-btn-primary text-xs"
                    >
                        Buka Langkah Berikutnya (<span x-text="revealedSteps"></span>/<span x-text="totalWorkedSteps"></span>)
                    </button>

                    <div
                        x-show="revealedSteps >= totalWorkedSteps"
                        class="w-full p-4 rounded-2xl bg-nyakola-yellow/15 border border-nyakola-yellow/40 text-xs sm:text-sm text-nyakola-yellow font-semibold"
                        style="display: none;"
                    >
                        Kesimpulan: {{ $chapter->worked_example_json['conclusion'] ?? '' }}
                    </div>
                </div>
            </section>
        @endif

        @if($chapter->key_takeaway)
            <div class="p-6 rounded-3xl nyakola-surface-mint border-l-4 border-nyakola-fresh flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-nyakola-paper p-1.5 border border-nyakola-fresh/15 shrink-0">
                    <x-nyakola-art name="raka-proud" alt="Intisari Bab" class="w-full h-full" />
                </div>
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Intisari Bab Ini</span>
                    <p class="text-sm sm:text-base font-semibold text-nyakola-forest leading-relaxed hc-ink">{{ $chapter->key_takeaway }}</p>
                </div>
            </div>
        @endif
    </article>

    <div class="flex justify-center opacity-70">
        <div class="w-48">
            <x-nyakola-art name="sulur-flora" alt="Sulur Flora" class="w-full h-auto" />
        </div>
    </div>

    <nav class="flex flex-wrap items-center justify-between gap-4 pt-2">
        @if($prevChapter)
            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $prevChapter->order_index]) }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs sm:text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                </svg>
                <span>Bab Sebelumnya</span>
            </a>
        @elseif($isPreview)
            <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-full text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest transition hc-muted">
                ← Kembali ke Pratinjau Modul
            </a>
        @else
            <a href="{{ route('learn.diagnostic', $module->slug) }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-full text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest transition hc-muted">
                Ulangi Cek Awal
            </a>
        @endif

        @if($nextChapter)
            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $nextChapter->order_index]) }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                <span>Lanjut ke Bab {{ str_pad($nextChapter->order_index, 2, '0', STR_PAD_LEFT) }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        @else
            <a href="{{ url('/modul/' . $module->slug . '/simulasi') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                <span>{{ $isPreview ? 'Pratinjau Studio Simulasi' : 'Buktikan di Studio Simulasi' }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        @endif
    </nav>
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
    function chapterReader() {
        return {
            revealedSteps: 1,
            totalWorkedSteps: {{ count($workedSteps) }},
            readingAloud: false,
            prevUrl: @js($prevChapter ? route('learn.chapter', ['slug' => $module->slug, 'order' => $prevChapter->order_index]) : null),
            nextUrl: @js($nextChapter ? route('learn.chapter', ['slug' => $module->slug, 'order' => $nextChapter->order_index]) : url('/modul/' . $module->slug . '/simulasi')),
            initReader() {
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
            goPrev() {
                if (this.prevUrl && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                    window.location.href = this.prevUrl;
                }
            },
            goNext() {
                if (this.nextUrl && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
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

    @if(!($isPreviewMode ?? false))
    (function () {
        const tourKey = 'nyakola_tour_chapter_v1_' + @json((string) (auth()->id() ?? 'guest'));
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof window.driver === 'undefined') return;
            if (localStorage.getItem(tourKey)) return;
            if (document.body.classList.contains('reduced-motion')) return;
            localStorage.setItem(tourKey, '1');
            const steps = [
                {
                    element: '#chapter-reading-body',
                    popover: {
                        title: 'Ruang Baca Fokus Bebas Distraksi',
                        description: 'Materi dipecah bertahap dilengkapi contoh terungkap bertahap agar mudah dicerna tanpa menumpuk rumus.'
                    }
                },
                {
                    element: '#tour-chapter-audio',
                    popover: {
                        title: 'Dengarkan Narasi Bahasa Indonesia',
                        description: 'Lebih nyaman menyimak sambil membaca? Klik tombol ini untuk mengaktifkan suara pembaca bab.'
                    }
                },
                {
                    element: '#tour-chapter-toc',
                    popover: {
                        title: 'Pindah Bab & Panah Keyboard',
                        description: 'Buka daftar bab di sini atau tekan tombol panah kiri/kanan pada keyboard untuk berpindah bab cepat.'
                    }
                }
            ].filter((s) => document.querySelector(s.element));
            if (!steps.length) return;
            setTimeout(() => {
                window.driver.js.driver({
                    showProgress: true,
                    nextBtnText: 'Lanjut',
                    prevBtnText: 'Kembali',
                    doneBtnText: 'Selamat Membaca',
                    popoverClass: 'nyakola-tour-theme',
                    steps,
                }).drive();
            }, 700);
        });
    })();
    @endif
</script>
@endpush
