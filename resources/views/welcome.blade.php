@extends('layouts.app')
@php $title ??= 'NYAKOLA · Belajar STEM SMA dari nol sampai paham'; @endphp

@push('styles')
    <style>
        .reveal-pending > li { opacity: 0; transform: translateY(18px); }
        .reveal-run > li { transition: opacity 850ms cubic-bezier(0.16, 1, 0.3, 1), transform 850ms cubic-bezier(0.16, 1, 0.3, 1); }
        .reveal-run > li:nth-child(2) { transition-delay: 240ms; }
        .reveal-run > li:nth-child(3) { transition-delay: 480ms; }

        body.reduced-motion .reveal-pending > li { opacity: 1; transform: none; }

        @media print {
            .reveal-pending > li { opacity: 1; transform: none; }
        }
    </style>
@endpush

@section('content')
@php
    $visitor = auth()->user();
    $workspaceUrl = match (true) {
        (bool) $visitor?->isAdmin() => route('admin.dashboard'),
        (bool) $visitor?->isMentor() => route('mentor.dashboard'),
        default => route('dashboard'),
    };
    $demoModule = $featuredModules->firstWhere('slug', 'hukum-newton');
    $labUrl = $demoModule ? route('learn.player', $demoModule->slug) : route('modules.index');

    $stages = [
        [
            'title' => 'Kelas 10 — Fondasi',
            'body' => 'Memahami konsep dasar Sains, Teknologi, Teknik, dan Matematika dari fenomena sekitar—mulai dari Hukum Newton, logika komputasi, pesawat sederhana, hingga fungsi dan probabilitas.',
            'project' => 'jembatan sederhana hingga efisiensi energi rumah tangga.',
            'surface' => 'bg-nyakola-mint lg:min-h-[19rem] rounded-t-[2rem] lg:rounded-tr-none lg:rounded-bl-[2rem] hc-panel',
            'heading' => 'text-nyakola-forest hc-ink',
            'text' => 'text-nyakola-forest/85 hc-muted',
        ],
        [
            'title' => 'Kelas 11 — Eksplorasi',
            'body' => 'Menganalisis hubungan antarvariabel lewat eksperimen dan sistem nyata—mencakup fluida, kalor, mikrokontroler, IoT, hingga teknologi energi seperti Solar Cell.',
            'project' => 'irigasi otomatis hingga optimalisasi panel surya.',
            'surface' => 'bg-[#CFE3C6] lg:min-h-[23rem] lg:rounded-tl-[2rem] hc-panel',
            'heading' => 'text-nyakola-forest hc-ink',
            'text' => 'text-nyakola-forest/85 hc-muted',
        ],
        [
            'title' => 'Kelas 12 — Inovasi',
            'body' => 'Memecahkan persoalan kompleks dan merancang solusi berkelanjutan—mulai dari kelistrikan, kecerdasan buatan, sistem kontrol, hingga Penyimpanan Baterai (BESS).',
            'project' => 'desa mandiri energi, kelistrikan posyandu, hingga pertanian cerdas.',
            'surface' => 'bg-nyakola-forest lg:min-h-[27rem] rounded-b-[2rem] lg:rounded-t-[2rem] lg:rounded-bl-none',
            'heading' => 'text-nyakola-yellow',
            'text' => 'text-nyakola-cream/90',
        ],
    ];

    $readyModules = $featuredModules->take(6);

    $steps = [
        [
            'number' => '01',
            'title' => 'Cek yang sudah kamu tahu',
            'body' => 'Modul dibuka dengan beberapa soal singkat. Jawab sejujurnya, termasuk seberapa yakin kamu. Hasilnya tidak dinilai, hanya untuk menunjukkan bagian mana yang perlu perhatian lebih.',
            'art' => 'raka-teaching',
            'alt' => 'Raka si Komodo',
            'fit' => '',
        ],
        [
            'number' => '02',
            'title' => 'Pahami, lalu buktikan sendiri',
            'body' => 'Setiap topik punya bacaan, contoh soal yang dibahas langkah demi langkah, dan studio 3D. Kamu menebak dulu, mencoba di studio, lalu menyelesaikan misi dengan angkamu sendiri.',
            'art' => 'bara-digital',
            'alt' => 'Bara si Badak Jawa',
            'fit' => '',
        ],
        [
            'number' => '03',
            'title' => 'Uji, lalu uji lagi',
            'body' => 'Ujian Ketuntasan memakai soal acak dari bank soal yang besar, jadi tidak bisa dihafal. Beberapa hari kemudian kamu diuji lagi dengan soal lain. Paham yang sebenarnya tidak luntur dalam sepekan.',
            'art' => 'aru-digital',
            'alt' => 'Aru si Cendrawasih',
            // Gambar Aru punya ruang kosong lebih lebar, jadi diperbesar agar setara Raka dan Bara.
            'fit' => 'origin-bottom scale-[1.2] translate-y-1.5 max-lg:translate-y-1',
        ],
    ];
@endphp

<div>
    {{-- Hero --}}
    <section class="pt-10 pb-16 lg:pt-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div class="flex flex-col gap-6">
                <h1 class="font-display font-extrabold text-4xl sm:text-5xl xl:text-[3.4rem] text-nyakola-forest leading-[1.08] text-balance hc-ink">
                    Belajar STEM Bukan Sekadar Hafal, Melainkan Paham hingga
                    <span class="relative inline-block whitespace-nowrap">Berdampak.<svg class="absolute left-0 top-full w-full h-3 fill-nyakola-yellow pointer-events-none" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M2 9C48 3.5 122 .6 196 1.6c3.8.3 4 4.4.4 4.8C128 6.6 62 8.6 4 11.8.8 12-.4 9.4 2 9Z"/></svg></span>
                </h1>
                <p class="text-base sm:text-lg text-nyakola-forest/85 leading-relaxed max-w-xl hc-muted">
                    Platform belajar STEM gratis untuk pelajar SMA—mengubah rumus Sains, Teknologi, Teknik, dan Matematika dari dasar Kelas 10 hingga inovasi Kelas 12 menjadi pemahaman nyata lewat analogi sehari-hari, Lab 3D, dan misi pemecahan masalah.
                </p>
                <div class="flex flex-wrap items-center gap-3.5 pt-1">
                    @auth
                        <a href="{{ $workspaceUrl }}" class="inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-primary text-base">Lanjut ke Dasbor</a>
                    @else
                        <a href="{{ route('register') }}" class="inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-primary text-base">Mulai belajar, gratis</a>
                    @endauth
                    <a href="{{ route('modules.index') }}" class="inline-flex items-center px-7 py-3.5 rounded-full border-2 border-nyakola-forest/25 text-base font-bold text-nyakola-forest hover:border-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">Lihat modul per kelas</a>
                </div>
            </div>

            {{-- Mini-demo: satu soal, satu keyakinan. Inti cara NYAKOLA menilai pemahaman. --}}
            <div
                x-data="{
                    choice: null,
                    conf: null,
                    checked: false,
                    options: [
                        { key: 'A', text: 'Perlahan berhenti, karena gaya dorongnya lama-lama habis' },
                        { key: 'B', text: 'Terus bergerak lurus dengan kecepatan tetap' },
                        { key: 'C', text: 'Makin lama makin cepat' },
                    ],
                    get correct() { return this.choice === 'B' },
                    get verdict() {
                        if (this.correct) return this.conf === 'high'
                            ? ['Tepat, dan kamu tahu bahwa kamu tahu.', 'Itulah yang di NYAKOLA disebut paham.']
                            : ['Tepat, tapi kamu masih ragu.', 'Modul Hukum Newton akan membuatmu yakin karena alasannya, bukan karena tebakan.'];
                        return this.conf === 'high'
                            ? ['Kamu yakin, tapi keliru.', 'Ini jenis salah yang paling sering tidak disadari, dan justru paling penting ditemukan. Banyak orang dewasa pun menjawab A.']
                            : ['Belum tepat, dan kamu jujur masih ragu.', 'Itu titik mulai yang baik. Ragu yang jujur lebih mudah diluruskan daripada yakin yang keliru.'];
                    },
                    reset() { this.choice = null; this.conf = null; this.checked = false; }
                }"
                class="nyakola-surface rounded-[2rem] p-6 sm:p-8 flex flex-col gap-5"
            >
                <div class="flex flex-col gap-1.5">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Coba satu soal</p>
                    <h2 class="font-display font-bold text-xl sm:text-2xl text-nyakola-forest leading-snug text-balance hc-ink">
                        Bola menggelinding di lantai yang licin sempurna, tanpa gesekan dan tanpa gaya lain. Apa yang terjadi pada bola?
                    </h2>
                </div>

                <div class="flex flex-col gap-2.5" role="radiogroup" aria-label="Pilihan jawaban">
                    <template x-for="o in options" :key="o.key">
                        <button type="button" role="radio" :aria-checked="choice === o.key" @click="if (!checked) choice = o.key"
                            class="text-left flex items-start gap-3 px-4 py-3 rounded-2xl border-2 transition text-[0.95rem] text-nyakola-forest hc-ink"
                            :class="checked
                                ? (o.key === 'B' ? 'border-nyakola-fresh bg-nyakola-mint' : (choice === o.key ? 'border-nyakola-coral bg-[#FDF3F0]' : 'border-nyakola-forest/10 opacity-60'))
                                : (choice === o.key ? 'border-nyakola-forest bg-nyakola-mint/60' : 'border-nyakola-forest/15 hover:border-nyakola-forest/40 bg-white')">
                            <span class="font-bold" x-text="o.key"></span><span x-text="o.text"></span>
                        </button>
                    </template>
                </div>

                <div x-show="choice && !checked" x-cloak class="flex flex-col gap-2">
                    <p class="text-sm font-bold text-nyakola-forest hc-ink">Seberapa yakin kamu?</p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="c in [['low','Masih ragu'],['medium','Cukup yakin'],['high','Sangat yakin']]" :key="c[0]">
                            <button type="button" @click="conf = c[0]" :aria-pressed="conf === c[0]"
                                class="px-4 py-2 rounded-full text-sm font-bold transition"
                                :class="conf === c[0] ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-forest/5 text-nyakola-forest hover:bg-nyakola-forest/10'" x-text="c[1]"></button>
                        </template>
                    </div>
                </div>

                <button type="button" x-show="choice && conf && !checked" x-cloak @click="checked = true" class="self-start px-6 py-3 rounded-full nyakola-btn-primary text-sm">Periksa jawabanku</button>

                <div x-show="checked" x-cloak aria-live="polite" class="flex flex-col gap-3 border-t border-nyakola-forest/10 pt-5">
                    <p class="font-display font-bold text-lg text-nyakola-forest hc-ink" x-text="verdict[0]"></p>
                    <p class="text-sm text-nyakola-forest/85 leading-relaxed hc-muted" x-text="verdict[1]"></p>
                    <p class="text-sm text-nyakola-forest/85 leading-relaxed hc-muted">Tanpa gaya, tidak ada yang mengubah gerak benda. Bola di lantai biasa berhenti karena gesekan, bukan karena “gayanya habis”.</p>
                    <div class="flex flex-wrap items-center gap-4 pt-1">
                        <a href="{{ $labUrl }}" class="inline-flex items-center px-6 py-3 rounded-full nyakola-btn-primary text-sm">Buktikan di studio 3D →</a>
                        <button type="button" @click="reset()" class="text-sm font-bold text-nyakola-forest/70 hover:text-nyakola-forest underline underline-offset-4">Ulangi</button>
                    </div>
                </div>

                <p x-show="!checked" class="text-xs text-nyakola-forest/60 hc-muted">Di NYAKOLA, setiap jawaban disertai seberapa yakin kamu. Dari situ terlihat mana yang sudah paham, mana yang masih tebakan.</p>
            </div>
        </div>
    </section>

    {{-- Peta alur belajar: tiga jenjang disusun seperti sawah berundak --}}
    <section class="pt-6 pb-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-12">
            <div class="max-w-2xl flex flex-col gap-4">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                    Belajar STEM Bertahap dari Kelas 10 hingga Kelas 12
                </h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">
                    Materi disusun bertahap supaya kamu tidak sekadar hafal rumus, tetapi paham penerapannya di dunia nyata. Semua modul yang tersedia dapat langsung kamu buka sekarang.
                </p>
            </div>

            <ol data-reveal-stairs class="grid grid-cols-1 lg:grid-cols-3 lg:items-end">
                @foreach($stages as $stage)
                    <li class="flex flex-col gap-3 p-7 sm:p-9 {{ $stage['surface'] }}">
                        <h3 class="font-display font-extrabold text-2xl {{ $stage['heading'] }}">{{ $stage['title'] }}</h3>
                        <p class="text-[0.95rem] leading-relaxed {{ $stage['text'] }}">{{ $stage['body'] }}</p>
                        <p class="text-sm leading-relaxed italic lg:mt-auto pt-2 {{ $stage['text'] }}">Proyek terpadu: {{ $stage['project'] }}</p>
                    </li>
                @endforeach
            </ol>

            <div class="flex flex-col gap-6">
                @if($readyModules->isNotEmpty())
                    <h3 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Sudah bisa kamu pelajari sekarang</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach($readyModules as $module)
                            <article class="group nyakola-surface rounded-3xl overflow-hidden flex flex-col">
                                <a href="{{ route('learn.overview', $module->slug) }}" class="relative block aspect-[16/9] overflow-hidden" tabindex="-1" aria-hidden="true">
                                    <x-module-art :module="$module" class="absolute inset-0 w-full h-full transition duration-500 group-hover:scale-[1.03]" />
                                </a>
                                <div class="p-6 sm:p-7 pt-5 flex flex-col gap-4 flex-1">
                                <div>
                                    <p class="text-sm font-semibold text-nyakola-fresh">{{ $module->code }} · {{ $module->placementLabel() }}</p>
                                    <h4 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $module->title }}</h4>
                                </div>
                                @if($module->mystery_hook)
                                    <p class="text-[0.95rem] text-nyakola-forest/85 leading-relaxed hc-muted">“{{ $module->mystery_hook }}”</p>
                                @endif
                                <a href="{{ route('learn.overview', $module->slug) }}" aria-label="Buka modul {{ $module->title }}" class="mt-auto self-start inline-flex items-center px-6 py-2.5 rounded-full nyakola-btn-secondary text-sm">Buka modul</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-muted">
                        {{ $featuredModules->count() }} modul bisa langsung kamu pelajari, gratis. Setiap modul baru diperiksa tim kurasi sebelum terbit.
                    </p>
                    <a href="{{ route('modules.index') }}" class="shrink-0 self-start md:self-auto inline-flex items-center px-6 py-3 rounded-full border-2 border-nyakola-forest/25 text-sm font-bold text-nyakola-forest hover:border-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">Lihat semua modul →</a>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-5 sm:px-8 flex items-center gap-4 sm:gap-6" aria-hidden="true">
        <span class="h-px flex-1 bg-linear-to-r from-transparent to-nyakola-forest/20"></span>
        <x-nyakola-art name="sulur-flora" alt="" width="960" height="320" class="h-11 w-auto shrink-0 opacity-85" />
        <span class="h-px flex-1 bg-linear-to-l from-transparent to-nyakola-forest/20"></span>
    </div>

    {{-- Cara belajar --}}
    <section class="pt-16 pb-20 lg:pt-20 lg:pb-32">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-12">
            <div class="max-w-2xl flex flex-col gap-4">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                    Apa yang terjadi di dalam satu modul
                </h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">
                    Setiap modul punya urutan yang sama, jadi kamu selalu tahu langkah berikutnya. Di setiap halaman ada satu tombol utama yang membawamu maju.
                </p>
            </div>

            <ol class="grid grid-cols-1 lg:grid-cols-3 gap-10 lg:gap-14">
                @foreach($steps as $step)
                    <li class="flex flex-col gap-3">
                        <div class="hidden lg:flex h-20 items-end">
                            <x-nyakola-art :name="$step['art']" :alt="$step['alt']" loading="lazy" class="w-20 h-20 {{ $step['fit'] }}" />
                        </div>
                        <div class="flex items-center gap-4 lg:border-t-2 lg:border-nyakola-forest lg:pt-5">
                            <x-nyakola-art :name="$step['art']" :alt="$step['alt']" loading="lazy" class="w-14 h-14 lg:hidden {{ $step['fit'] }}" />
                            <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $step['number'] }} · {{ $step['title'] }}</h3>
                        </div>
                        <p class="text-[0.95rem] text-nyakola-forest/80 leading-relaxed max-w-prose hc-muted">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Tidak belajar sendirian --}}
    <section class="pb-20 lg:pb-28">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-10">
            <div class="max-w-2xl flex flex-col gap-4">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">Sedikit setiap hari, dan tidak sendirian</h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Pemahaman tumbuh dari langkah kecil yang diulang, seperti tetes air yang lama-lama melubangi batu. NYAKOLA membantu kamu menjaga langkah itu.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <article class="rounded-3xl bg-white border border-nyakola-forest/10 p-7 flex flex-col gap-4 hc-panel">
                    <div class="flex items-end gap-1.5 h-16" aria-hidden="true">
                        @foreach([3, 5, 4, 7, 6, 8, 9] as $i => $h)
                            <span class="w-5 rounded-t-md {{ $i === 6 ? 'bg-nyakola-sky' : 'bg-nyakola-fresh/70' }}" style="height: {{ $h * 7 }}px"></span>
                        @endforeach
                        <x-runtut-icon class="w-8 h-8 ml-2" />
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Runtut dan tetes</h3>
                    <p class="text-[0.95rem] text-nyakola-forest/80 leading-relaxed hc-muted">Satu langkah belajar sehari menjaga runtutmu. Setiap tujuh hari kamu mendapat hari jeda, jadi absen sehari tidak langsung menghapus usahamu. Tetes mencatat usaha, bukan kecepatan.</p>
                </article>
                <article class="rounded-3xl bg-white border border-nyakola-forest/10 p-7 flex flex-col gap-4 hc-panel">
                    <div class="flex items-center -space-x-3 h-16" aria-hidden="true">
                        @foreach(['raka_happy', 'aru_curious', 'bara_happy'] as $face)
                            <img src="{{ asset('images/nyakola/'.$face.'.webp') }}" alt="" loading="lazy" class="w-14 h-14 rounded-full bg-nyakola-mint border-4 border-white object-cover">
                        @endforeach
                        <span class="ml-5 text-xs font-bold px-3 py-1 rounded-full bg-nyakola-sky/15 text-nyakola-sky">Panggilan video</span>
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Ruang Bersama</h3>
                    <p class="text-[0.95rem] text-nyakola-forest/80 leading-relaxed hc-muted">Sesi belajar lewat panggilan video, dipandu mentor atau dibuat sendiri bersama teman. Setiap sesi punya agenda yang jelas, dan ringkasannya disimpan untuk yang berhalangan hadir.</p>
                    <a href="{{ route('sessions.index') }}" class="mt-auto self-start text-sm font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">Lihat jadwal sesi</a>
                </article>
                <article id="pendamping" class="rounded-3xl bg-nyakola-forest text-nyakola-cream p-7 flex flex-col gap-4">
                    <div class="flex items-center gap-3 h-16" aria-hidden="true">
                        <span class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center">
                            <svg class="w-7 h-7 text-nyakola-yellow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.2 10.8a3 3 0 0 0-4.24 0l-3 3a3 3 0 0 0 4.24 4.24l.8-.8m-.2-4.04a3 3 0 0 0 4.24 0l3-3a3 3 0 0 0-4.24-4.24l-.8.8"/></svg>
                        </span>
                        <span class="text-xs font-semibold text-nyakola-mint/80">Tanpa akun, tanpa kata sandi</span>
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-yellow">Untuk orang tua dan kakak</h3>
                    <p class="text-[0.95rem] text-nyakola-cream/90 leading-relaxed">Pelajar bisa membuat tautan pendamping dari profilnya. Lewat tautan itu, orang tua atau kakak melihat kemajuan dengan bahasa sehari-hari, topik yang masih keliru, dan cara mendampingi tanpa harus menguasai materinya.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Balai Karsa --}}
    <section class="mt-8 py-20 lg:py-28 bg-nyakola-mint hc-panel">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div class="flex flex-col gap-6">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                    Ada konsep yang masih mengganjal? Diskusikan di Balai Karsa
                </h2>
                <div class="flex items-start gap-4">
                    <x-nyakola-art name="aru-digital" alt="Aru si Cendrawasih" loading="lazy" class="w-16 h-16 shrink-0" />
                    <p class="text-base text-nyakola-forest/85 leading-relaxed hc-muted">
                        Tanyakan bagian yang belum jelas, langsung dari modul yang sedang kamu pelajari. Teman dan mentor menjawab, dan jawaban yang diperiksa mentor diberi tanda supaya kamu tahu mana yang bisa dipegang.
                    </p>
                </div>
                <a href="{{ route('forum.index') }}" class="self-start inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-secondary text-base">Buka Balai Karsa →</a>
            </div>

            <div class="flex flex-col gap-3">
                @if($latestThreads->isNotEmpty())
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Topik terbaru</h3>
                    <ul class="divide-y divide-nyakola-forest/20 border-y border-nyakola-forest/20">
                        @foreach($latestThreads as $thread)
                            <li>
                                <a href="{{ route('forum.show', $thread->slug) }}" class="block py-4 text-base font-semibold text-nyakola-forest leading-snug underline-offset-4 hover:underline hc-ink">{{ $thread->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="border-y border-nyakola-forest/20 py-6 text-base text-nyakola-forest/85 leading-relaxed hc-muted">
                        Belum ada topik yang dibuka. Jadilah yang pertama mengajukan pertanyaan.
                    </p>
                @endif
            </div>
        </div>
    </section>
</div>

{{-- Kartu tangga muncul berurutan. Skrip ini yang menyembunyikannya, jadi tanpa JS kartu tetap terlihat. --}}
<script>
    (() => {
        const stairs = document.querySelector('[data-reveal-stairs]');

        if (!stairs || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const observer = new IntersectionObserver(([entry]) => {
            const alreadyPassed = entry.boundingClientRect.bottom < 0;

            if (entry.intersectionRatio < 0.2 && !alreadyPassed) {
                return;
            }

            observer.disconnect();
            stairs.classList.add('reveal-run');
            stairs.classList.remove('reveal-pending');
        }, { threshold: 0.2, rootMargin: '0px 0px -60px 0px' });

        stairs.classList.add('reveal-pending');
        observer.observe(stairs);
    })();
</script>
@endsection
