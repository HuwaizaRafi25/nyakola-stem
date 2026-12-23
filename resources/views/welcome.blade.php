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
    <section class="pt-8 pb-16 lg:pt-12 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-14 items-center">
            <div class="flex flex-col gap-6">
                <h1 class="font-display font-extrabold text-4xl sm:text-5xl xl:text-[3.4rem] text-nyakola-forest leading-[1.08] text-balance hc-ink">
                    Belajar STEM Bukan Sekadar Hafal, Melainkan Paham hingga
                    <span class="relative inline-block whitespace-nowrap">Berdampak.<svg class="absolute left-0 top-full w-full h-3 fill-nyakola-yellow pointer-events-none" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M2 9C48 3.5 122 .6 196 1.6c3.8.3 4 4.4.4 4.8C128 6.6 62 8.6 4 11.8.8 12-.4 9.4 2 9Z"/></svg></span>
                </h1>
                <p class="text-base sm:text-lg text-nyakola-forest/85 leading-relaxed max-w-xl hc-muted">
                    Platform belajar STEM gratis untuk pelajar SMA—mengubah rumus Sains, Teknologi, Teknik, dan Matematika dari dasar Kelas 10 hingga inovasi Kelas 12 menjadi pemahaman nyata lewat analogi sehari-hari, Lab 3D, dan misi pemecahan masalah.
                </p>
            </div>

            <x-hero-studio />
        </div>
    </section>

    {{-- Peta alur belajar: tiga jenjang disusun seperti sawah berundak --}}
    <section class="pt-6 pb-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-12">
            {{-- Di layar lebar judul mengisi ruang kosong di atas anak tangga pertama. --}}
            <div>
                <h2 class="max-w-xl font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                    Belajar STEM Bertahap dari Kelas 10 hingga Kelas 12
                </h2>
                <ol data-reveal-stairs class="mt-8 lg:mt-4 xl:-mt-6 grid grid-cols-1 lg:grid-cols-3 lg:items-end">
                    @foreach($stages as $stage)
                        <li class="flex flex-col gap-3 p-7 sm:p-9 {{ $stage['surface'] }}">
                            <h3 class="font-display font-extrabold text-2xl {{ $stage['heading'] }}">{{ $stage['title'] }}</h3>
                            <p class="text-[0.95rem] leading-relaxed {{ $stage['text'] }}">{{ $stage['body'] }}</p>
                            <p class="text-sm leading-relaxed italic lg:mt-auto pt-2 {{ $stage['text'] }}">Proyek terpadu: {{ $stage['project'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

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
    <section class="pb-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-8 lg:gap-10">
            <div class="max-w-2xl flex flex-col gap-4">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">Sedikit setiap hari, dan tidak sendirian</h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Pemahaman tumbuh dari langkah kecil yang diulang, seperti tetes air yang lama-lama melubangi batu. NYAKOLA membantu kamu menjaga langkah itu.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 rounded-[2rem] bg-nyakola-paper border border-nyakola-forest/10 divide-y md:divide-y-0 md:divide-x divide-nyakola-forest/10 hc-panel">
                <div class="p-7 md:p-6 lg:p-9 flex flex-col items-start gap-3">
                    {{-- Bentuk tetes sama dengan <x-tetes-icon>: tiga hari terisi, satu hari jeda, satu hari berikutnya --}}
                    <div class="mb-2 h-10 flex items-center gap-1.5 text-nyakola-sky hc-ink" aria-hidden="true">
                        @foreach(['isi', 'isi', 'isi', 'jeda', 'kosong'] as $day)
                            <svg viewBox="2.2 0.2 11.6 15.2" fill="none" class="w-5 h-auto"><path d="M8 1.2c2.7 3.3 4.8 5.9 4.8 8.4a4.8 4.8 0 0 1-9.6 0c0-2.5 2.1-5.1 4.8-8.4Z" @if($day === 'isi') class="fill-nyakola-sky" @elseif($day === 'jeda') stroke="currentColor" stroke-width="1.2" stroke-dasharray="1.9 1.5" opacity=".75" @else stroke="currentColor" stroke-width=".9" opacity=".6" @endif/></svg>
                        @endforeach
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">Runtut dan tetes</h3>
                    <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Satu langkah belajar sehari menjaga runtutmu. Kalau absen sehari, hari jeda melindunginya.</p>
                </div>
                <div class="p-7 md:p-6 lg:p-9 flex flex-col items-start gap-3">
                    <div class="mb-2 h-10 flex items-center gap-2 lg:gap-3" aria-hidden="true">
                        <span class="flex -space-x-2">
                            @foreach(['raka' => 'w-[113%] -left-[8%] -top-[10%]', 'aru' => 'w-[213%] -left-[54%] -top-[57%]', 'bara' => 'w-[113%] -left-[7%] -top-[10%]'] as $mascot => $crop)
                                <span class="relative w-8 h-8 rounded-full overflow-hidden bg-nyakola-mint ring-2 ring-white">
                                    <img src="{{ asset('images/nyakola/'.$mascot.'_happy.webp') }}" alt="" loading="lazy" class="absolute max-w-none h-auto {{ $crop }}">
                                </span>
                            @endforeach
                        </span>
                        <span class="rounded-full bg-nyakola-mint/70 px-3.5 py-1.5 text-xs font-semibold text-nyakola-forest whitespace-nowrap">Sesi video</span>
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">Ruang Bersama</h3>
                    <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Belajar lewat panggilan video bersama mentor atau teman, dengan agenda yang jelas.</p>
                    <a href="{{ route('sessions.index') }}" class="text-base font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 hc-ink">Lihat jadwal sesi</a>
                </div>
                <div id="pendamping" class="scroll-mt-28 p-7 md:p-6 lg:p-9 flex flex-col items-start gap-3">
                    <div class="mb-2 h-10 flex items-center" aria-hidden="true">
                        <span class="inline-flex items-center gap-2 md:gap-1.5 lg:gap-2 rounded-full bg-nyakola-mint/70 px-3.5 md:px-2.5 lg:px-3.5 py-1.5 text-xs font-semibold text-nyakola-forest whitespace-nowrap">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            Tautan · Tanpa akun
                        </span>
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">Untuk orang tua dan kakak</h3>
                    <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Lewat tautan pendamping dari pelajar, kemajuan belajar bisa dilihat tanpa akun dan tanpa harus menguasai materinya.</p>
                </div>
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
