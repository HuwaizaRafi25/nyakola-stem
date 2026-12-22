@extends('layouts.app')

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
    $labUrl = route('learn.simulation', 'solar-cell-photovoltaic');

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

    $publishedSlugs = $featuredModules->pluck('slug');
    $readyModules = collect([
        [
            'slug' => 'solar-cell-photovoltaic',
            'title' => 'Solar Cell — Konversi Energi Fotovoltaik',
            'grade' => 'Kelas 11',
            'question' => 'Mengapa panel surya di atap seng siang terik justru mengalami penurunan daya?',
        ],
        [
            'slug' => 'battery-energy-storage',
            'title' => 'Battery & Battery Charger (BESS)',
            'grade' => 'Kelas 12',
            'question' => 'Mengapa baterai lampu jalan tenaga surya di desa sering mati sebelum setahun?',
        ],
    ])->filter(fn (array $module): bool => $publishedSlugs->contains($module['slug']));

    $steps = [
        [
            'number' => '01',
            'title' => 'Cek Awal & Tahu',
            'body' => 'Sebelum mulai, jawab beberapa soal singkat dan tingkat keyakinanmu—tanpa memengaruhi nilai. Setelah itu, Raka menjelaskan konsep lewat analogi sehari-hari.',
            'art' => 'raka-teaching',
            'alt' => 'Raka si Komodo',
            'fit' => '',
        ],
        [
            'number' => '02',
            'title' => 'Paham di Lab 3D',
            'body' => 'Ubah konsep menjadi pengalaman langsung. Atur sendiri variabel di ruang simulasi interaktif hingga cara kerjanya benar-benar terbukti.',
            'art' => 'bara-digital',
            'alt' => 'Bara si Badak Jawa',
            'fit' => '',
        ],
        [
            'number' => '03',
            'title' => 'Berdampak lewat Misi Nyata',
            'body' => 'Tuntaskan misi mandiri berbasis permasalahan sekitar, lengkap dengan pembahasan jawaban dan refleksi agar ilmu yang dipelajari terasa manfaatnya.',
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
                        <a href="{{ route('modules.index') }}" class="inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-primary text-base">Mulai Belajar</a>
                    @endauth
                    <a href="{{ $labUrl }}" class="inline-flex items-center px-7 py-3.5 rounded-full border-2 border-nyakola-forest/25 text-base font-bold text-nyakola-forest hover:border-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">Coba Lab 3D</a>
                </div>
            </div>

            {{-- Mini-demo panel surya --}}
            <div
                x-data="{
                    demoTemp: 30,
                    get demoWatt() {
                        return Math.round(304 * Math.max(0.55, 1 - 0.0042 * (this.demoTemp - 25)));
                    },
                    get isHot() {
                        return this.demoTemp > 35;
                    }
                }"
                class="nyakola-surface rounded-[2rem] p-6 sm:p-8 flex flex-col gap-6"
            >
                <div class="flex flex-col gap-1.5">
                    <h2 class="font-display font-bold text-xl sm:text-2xl text-nyakola-forest leading-snug text-balance hc-ink">
                        Coba dulu: panel surya makin panas, listriknya makin besar?
                    </h2>
                    <p id="demo-instruction" class="text-sm text-nyakola-forest/80 hc-muted">Geser suhu di bawah dan amati perubahan dayanya.</p>
                </div>

                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="font-display font-extrabold text-5xl sm:text-6xl leading-none tabular-nums text-nyakola-forest hc-ink">
                            <span x-text="demoWatt">298</span>
                            <span class="text-xl sm:text-2xl font-bold">Watt</span>
                        </p>
                        <p class="mt-2 text-sm text-nyakola-forest/75 hc-muted">Daya panel surya</p>
                    </div>
                    <img
                        src="{{ asset('images/nyakola/bara_happy.webp') }}"
                        :src="isHot ? @js(asset('images/nyakola/bara_surprised.webp')) : @js(asset('images/nyakola/bara_happy.webp'))"
                        alt="Reaksi Bara terhadap suhu panel"
                        fetchpriority="high"
                        decoding="async"
                        class="w-24 h-24 sm:w-28 sm:h-28 shrink-0 object-contain select-none"
                    >
                </div>

                <div class="h-3 rounded-full bg-nyakola-mint overflow-hidden" aria-hidden="true">
                    <div
                        class="h-full rounded-full transition-all duration-200"
                        :class="isHot ? 'bg-amber-500' : 'bg-nyakola-fresh'"
                        style="width: 93%"
                        :style="'width:' + Math.round((demoWatt / 320) * 100) + '%'"
                    ></div>
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between text-sm font-bold text-nyakola-forest hc-ink">
                        <label for="demo-temperature">Suhu permukaan panel</label>
                        <span class="tabular-nums" x-text="demoTemp + ' °C'">30 °C</span>
                    </div>
                    <input
                        id="demo-temperature"
                        type="range"
                        min="25"
                        max="75"
                        step="1"
                        value="30"
                        x-model.number="demoTemp"
                        :aria-valuetext="demoTemp + ' derajat Celsius, daya ' + demoWatt + ' Watt'"
                        aria-describedby="demo-instruction"
                        class="w-full h-8 accent-nyakola-forest cursor-pointer"
                    >
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-nyakola-forest/10 pt-5">
                    <p
                        aria-live="polite"
                        class="min-h-10 flex items-center text-sm font-semibold text-nyakola-forest hc-ink"
                        x-text="isHot ? '&quot;Semakin panas, dayanya justru turun. Penasaran alasannya?&quot;' : '&quot;Suhu ideal, daya listrik keluar maksimal.&quot;'"
                    >"Suhu ideal, daya listrik keluar maksimal."</p>
                    <a href="{{ $labUrl }}" class="shrink-0 whitespace-nowrap text-sm font-bold text-nyakola-forest underline decoration-nyakola-yellow decoration-2 underline-offset-4 hover:decoration-nyakola-forest hc-ink">Buka Lab 3D Penuh →</a>
                </div>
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
                    <h3 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Sudah siap kamu coba</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($readyModules as $module)
                            <article class="nyakola-surface rounded-3xl p-6 sm:p-7 flex flex-col gap-4">
                                <div>
                                    <p class="text-sm font-semibold text-nyakola-forest/75 hc-muted">{{ $module['grade'] }}</p>
                                    <h4 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $module['title'] }}</h4>
                                </div>
                                <p class="text-[0.95rem] text-nyakola-forest/85 leading-relaxed hc-muted">"{{ $module['question'] }}"</p>
                                <a
                                    href="{{ route('learn.overview', $module['slug']) }}"
                                    aria-label="Buka Modul {{ $module['title'] }}"
                                    class="mt-auto self-start inline-flex items-center px-6 py-2.5 rounded-full nyakola-btn-secondary text-sm"
                                >Buka Modul</a>
                            </article>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-muted">
                        Modul pembuka Kelas 10 (Hukum Newton) dan topik STEM lainnya sedang ditambahkan bertahap.
                    </p>
                    <a href="{{ route('modules.index') }}" class="shrink-0 self-start md:self-auto inline-flex items-center px-6 py-3 rounded-full border-2 border-nyakola-forest/25 text-sm font-bold text-nyakola-forest hover:border-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">Lihat Semua Modul STEM →</a>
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
                    Tiga Langkah dari Tahu hingga Berdampak
                </h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">
                    Bukan sekadar membaca teori lalu ujian—kamu diajak mengecek pemahaman, membuktikan sendiri, dan menerapkannya ke persoalan nyata.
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
                        Ruang tanya jawab antarpelajar untuk membahas materi dan proyek STEM—didampingi Aru dan divalidasi langsung oleh mentor agar pemahamanmu tetap tepat.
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
