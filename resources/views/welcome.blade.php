@extends('layouts.app')
@php $title ??= 'NYAKOLA · Belajar STEM SMA dari nol sampai paham'; @endphp

@section('content')
@php
    $published = $featuredModules->keyBy('code');

    // Cuplikan studio di hero. Hanya modul yang sudah terbit yang ditampilkan, supaya setiap cuplikan bisa langsung dibuka.
    $heroScenes = collect([
        ['key' => 'surya', 'code' => 'E11-05', 'studio' => 'Studio Solar Cell', 'question' => 'Matahari bergeser, panelnya diam. Kenapa arus panel ikut turun?', 'readout' => 'Sudut datang 0° · arus 9,0 A'],
        ['key' => 'tuas', 'code' => 'E10-02', 'studio' => 'Studio pesawat sederhana', 'question' => 'Kenapa lengan yang panjang membuat beban terasa ringan?', 'readout' => 'Lengan kuasa 2× lebih panjang dari lengan beban'],
        ['key' => 'gerak', 'code' => 'S10-03', 'studio' => 'Studio kinematika', 'question' => 'Angkot dan motor tiba bersamaan. Apakah keduanya sama cepat sepanjang jalan?', 'readout' => 'Angkot tetap 10 m/s · motor 0 m/s'],
        ['key' => 'logika', 'code' => 'T10-04', 'studio' => 'Studio logika digital', 'question' => 'Lampu taman hanya menyala saat gelap dan ada orang. Gerbang apa yang dipakainya?', 'readout' => 'A = 0, B = 0 → lampu padam'],
        ['key' => 'dadu', 'code' => 'M10-06', 'studio' => 'Studio peluang', 'question' => 'Dua dadu dilempar. Kenapa jumlah 7 paling sering muncul?', 'readout' => '3 + 4 = 7'],
    ])->filter(fn ($scene) => $published->has($scene['code']))
        ->map(fn ($scene) => $scene + [
            'title' => \Illuminate\Support\Str::before($published[$scene['code']]->title, ' — '),
            'url' => route('learn.overview', $published[$scene['code']]->slug),
        ])->values()->all();

    $strands = collect(\App\Support\Curriculum::STRANDS)
        ->map(fn ($meta, $key) => $meta + ['key' => $key, 'modules' => $featuredModules->where('strand', $key)->sortBy('code')->values()])
        ->filter(fn ($strand) => $strand['modules']->isNotEmpty())
        ->values();

    $newton = $published->get('S10-04');

    // Tiga jenjang seperti sawah berundak. Isinya diambil dari modul yang terbit di tiap kelas.
    $gradeLook = [
        10 => ['surface' => 'bg-nyakola-mint lg:min-h-[19rem] rounded-[2rem] lg:rounded-r-none hc-panel', 'heading' => 'text-nyakola-forest hc-ink', 'text' => 'text-nyakola-forest/80 hc-muted', 'chip' => 'bg-nyakola-paper text-nyakola-forest hc-panel hc-ink', 'link' => 'text-nyakola-forest decoration-nyakola-forest/30 hover:decoration-nyakola-forest hc-ink'],
        11 => ['surface' => 'bg-nyakola-leaf/35 lg:min-h-[23rem] rounded-[2rem] lg:rounded-b-none hc-panel', 'heading' => 'text-nyakola-forest hc-ink', 'text' => 'text-nyakola-forest/80 hc-muted', 'chip' => 'bg-nyakola-paper text-nyakola-forest hc-panel hc-ink', 'link' => 'text-nyakola-forest decoration-nyakola-forest/30 hover:decoration-nyakola-forest hc-ink'],
        12 => ['surface' => 'bg-nyakola-forest lg:min-h-[27rem] rounded-[2rem] lg:rounded-bl-none', 'heading' => 'text-nyakola-cream', 'text' => 'text-nyakola-cream/85', 'chip' => 'bg-nyakola-cream/10 text-nyakola-cream', 'link' => 'text-nyakola-cream decoration-nyakola-cream/40 hover:decoration-nyakola-cream'],
    ];
    $grades = collect(\App\Support\Curriculum::GRADES)
        ->map(fn ($meta, $grade) => $meta + $gradeLook[$grade] + [
            'grade' => $grade,
            'modules' => $featuredModules->where('grade', $grade)->sortBy('code')->values(),
        ])
        ->filter(fn ($row) => $row['modules']->isNotEmpty())
        ->values();

    $steps = [
        ['art' => 'raka-teaching', 'alt' => 'Raka si Komodo', 'title' => 'Cek awal', 'body' => 'Beberapa soal singkat, tidak dinilai. Hasilnya menunjukkan bagian mana yang perlu kamu perkuat.'],
        ['art' => 'bara-digital', 'alt' => 'Bara si Badak Jawa', 'title' => 'Belajar dan coba di studio', 'body' => 'Bacaan, contoh soal berlangkah, dan studio 3D. Tebak dulu, coba, lalu selesaikan misi dengan angkamu sendiri.'],
        ['art' => 'aru-digital', 'alt' => 'Aru si Cendrawasih', 'title' => 'Buktikan, lalu buktikan lagi', 'body' => 'Ujian Ketuntasan memakai soal acak dari bank soal. Beberapa hari kemudian, uji ingatan dengan soal lain.'],
    ];
@endphp

<div>
    {{-- 1. Hero: tunjukkan dulu, jelaskan seperlunya. --}}
    <section class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_55%_at_72%_42%,rgba(233,242,223,0.95),transparent_70%)]"></div>
        <div class="max-w-7xl mx-auto px-5 sm:px-8 pt-6 pb-14 lg:pt-6 lg:pb-16 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
            <div class="lg:col-span-6 flex flex-col gap-6 lg:py-10">
                <p class="self-start inline-flex items-center gap-2 rounded-full bg-nyakola-mint px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-nyakola-forest hc-panel hc-ink">
                    <span class="w-1.5 h-1.5 rounded-full bg-nyakola-fresh" aria-hidden="true"></span>
                    Gratis untuk pelajar SMA
                </p>
                <h1 class="font-display font-extrabold text-[2.05rem] sm:text-5xl lg:text-[3rem] xl:text-[3.3rem] text-nyakola-forest leading-[1.04] text-balance hc-ink">
                    Coba sendiri, sampai <span class="whitespace-nowrap">benar-benar</span>
                    <span class="relative inline-block whitespace-nowrap">paham.<svg class="absolute left-0 top-[92%] w-full h-3 fill-nyakola-yellow -z-10 pointer-events-none" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M2 9C48 3.5 122 .6 196 1.6c3.8.3 4 4.4.4 4.8C128 6.6 62 8.6 4 11.8.8 12-.4 9.4 2 9Z"/></svg></span>
                </h1>
                <p class="text-base sm:text-lg text-nyakola-forest/85 leading-relaxed max-w-md hc-muted">
                    Setiap topik STEM punya studio 3D untuk dicoba, misi untuk dikerjakan, dan ujian acak yang membuktikan kamu paham.
                </p>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                    <a href="{{ route('modules.index') }}" class="inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-secondary text-base">Lihat semua modul →</a>
                    <a href="#cara-belajar" class="inline-flex items-center min-h-11 text-base font-bold text-nyakola-forest underline decoration-nyakola-forest/30 underline-offset-4 hover:decoration-nyakola-forest hc-ink">Cara belajarnya</a>
                </div>
                <dl class="mt-2 grid grid-cols-3 max-w-md border-t border-nyakola-forest/15 pt-5">
                    <div class="flex flex-col">
                        <dt class="text-xs sm:text-sm text-nyakola-forest/70 hc-muted">modul siap</dt>
                        <dd class="order-first font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest tabular-nums hc-ink">{{ $featuredModules->count() }}</dd>
                    </div>
                    @if(! empty($stats['questions']))
                        <div class="flex flex-col">
                            <dt class="text-xs sm:text-sm text-nyakola-forest/70 hc-muted">soal berpembahasan</dt>
                            <dd class="order-first font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest tabular-nums hc-ink">{{ number_format($stats['questions'], 0, ',', '.') }}</dd>
                        </div>
                    @endif
                    <div class="flex flex-col">
                        <dt class="text-xs sm:text-sm text-nyakola-forest/70 hc-muted">rumpun STEM</dt>
                        <dd class="order-first font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest tabular-nums hc-ink">{{ $strands->count() }}</dd>
                    </div>
                </dl>
            </div>

            <x-hero-world :scenes="$heroScenes" class="lg:col-span-6" />
        </div>
    </section>

    {{-- 2. Jenjang: kelas 10 sampai 12 seperti sawah berundak, berisi modul yang sudah terbit. --}}
    @if($grades->isNotEmpty())
    <section class="pt-4 pb-16 lg:pb-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="max-w-xl flex flex-col gap-3" data-aos="fade-up">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">Belajar bertahap dari kelas 10 sampai kelas 12</h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Kelas hanya penanda. Semua modul terbuka untukmu, jadi kamu bisa mulai di kelasmu atau memperkuat fondasi dari kelas sebelumnya.</p>
            </div>
            <ol class="mt-8 lg:-mt-10 grid grid-cols-1 {{ [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][$grades->count()] }} gap-3 lg:gap-0 lg:items-end">
                @foreach($grades as $i => $row)
                    <li class="flex flex-col gap-4 p-7 sm:p-9 {{ $row['surface'] }}" data-aos="fade-up" data-aos-delay="{{ $i * 150 }}">
                        <div>
                            <p class="text-sm font-semibold {{ $row['text'] }}">Kelas {{ $row['grade'] }} · {{ $row['modules']->count() }} modul</p>
                            <h3 class="font-display font-extrabold text-3xl {{ $row['heading'] }}">{{ $row['phase'] }}</h3>
                        </div>
                        <p class="text-[0.95rem] leading-relaxed {{ $row['text'] }}">{{ $row['focus'] }}</p>
                        <ul class="flex flex-wrap gap-2 lg:mt-auto" aria-label="Modul kelas {{ $row['grade'] }}">
                            @foreach($row['modules']->take(4) as $module)
                                <li class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $row['chip'] }}">{{ \Illuminate\Support\Str::before($module->title, ' — ') }}</li>
                            @endforeach
                            @if($row['modules']->count() > 4)
                                <li class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $row['chip'] }}">+{{ $row['modules']->count() - 4 }} lainnya</li>
                            @endif
                        </ul>
                        <a href="{{ route('modules.index', ['kelas' => $row['grade']]) }}" class="self-start inline-flex items-center min-h-11 text-sm font-bold underline underline-offset-4 {{ $row['link'] }}">{{ $row['modules']->count() > 1 ? 'Lihat modul kelas '.$row['grade'] : 'Buka modul kelas '.$row['grade'] }} →</a>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
    @endif

    {{-- 3. Isi yang sudah bisa dipelajari, per rumpun. Angka dan judulnya diambil dari modul yang terbit. --}}
    @if($strands->isNotEmpty())
    <section id="modul" class="scroll-mt-24 pt-4 pb-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4" data-aos="fade-up">
                <div class="max-w-2xl flex flex-col gap-3">
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">Pilih dari mana kamu mulai</h2>
                    <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">{{ $featuredModules->count() }} modul sudah bisa dipelajari, gratis dan tanpa urutan wajib. Setiap modul diperiksa tim kurasi sebelum terbit.</p>
                </div>
                <a href="{{ route('modules.index') }}" class="shrink-0 self-start md:self-auto inline-flex items-center min-h-11 px-6 py-3 rounded-full border-2 border-nyakola-forest/25 text-sm font-bold text-nyakola-forest hover:border-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">Lihat semua modul →</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
                @foreach($strands as $i => $strand)
                    <article class="nyakola-surface rounded-[1.75rem] overflow-hidden flex flex-col hc-panel" data-aos="fade-up" data-aos-delay="{{ ($i % 4) * 100 }}">
                        <a href="{{ route('modules.index', ['rumpun' => $strand['key']]) }}" class="relative block aspect-[16/9] overflow-hidden" tabindex="-1" aria-hidden="true">
                            <x-module-art :module="$strand['modules']->first()" class="absolute inset-0 w-full h-full" />
                        </a>
                        <div class="p-6 flex flex-col gap-4 flex-1">
                            <div>
                                <p class="text-sm font-semibold text-nyakola-fresh hc-ink">{{ $strand['modules']->count() }} modul</p>
                                <h3 class="font-display font-bold text-2xl text-nyakola-forest leading-snug hc-ink">{{ $strand['label'] }}</h3>
                                <p class="mt-1 text-sm text-nyakola-forest/75 leading-relaxed hc-muted">{{ $strand['hint'] }}</p>
                            </div>
                            <ul class="flex flex-col border-t border-nyakola-forest/10">
                                @foreach($strand['modules'] as $module)
                                    <li class="border-b border-nyakola-forest/10">
                                        <a href="{{ route('learn.overview', $module->slug) }}" class="group flex items-center justify-between gap-3 py-2.5 min-h-11 text-[0.95rem] font-semibold text-nyakola-forest hover:text-nyakola-fresh hc-ink">
                                            <span class="leading-snug">{{ \Illuminate\Support\Str::before($module->title, ' — ') }}</span>
                                            <span class="shrink-0 text-xs font-semibold text-nyakola-forest/50 group-hover:text-nyakola-fresh hc-muted">Kelas {{ $module->grade }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <div class="max-w-7xl mx-auto px-5 sm:px-8 flex items-center gap-4 sm:gap-6" aria-hidden="true">
        <span class="h-px flex-1 bg-linear-to-r from-transparent to-nyakola-forest/20"></span>
        <x-nyakola-art name="sulur-flora" alt="" width="960" height="320" loading="lazy" draggable="false" class="h-11 w-auto shrink-0 opacity-85" />
        <span class="h-px flex-1 bg-linear-to-l from-transparent to-nyakola-forest/20"></span>
    </div>

    {{-- 4. Cara belajar: tiga langkah, lalu satu soal yang bisa langsung dirasakan. --}}
    <section id="cara-belajar" class="scroll-mt-24 pt-16 pb-16 lg:pt-20 lg:pb-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">
            <div class="lg:col-span-6 flex flex-col gap-10">
                <div class="flex flex-col gap-4" data-aos="fade-up">
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">Setiap modul punya urutan yang sama</h2>
                    <p class="text-base text-nyakola-forest/80 leading-relaxed max-w-xl hc-muted">Kamu selalu tahu sedang di langkah mana dan ke mana setelahnya. Kemajuanmu tersimpan otomatis.</p>
                </div>
                <ol class="flex flex-col">
                    @foreach($steps as $i => $step)
                        <li class="relative grid grid-cols-[3.5rem_1fr] gap-4 pb-8 last:pb-0" data-aos="fade-up" data-aos-delay="{{ ($i + 1) * 100 }}">
                            @unless($loop->last)
                                <span class="absolute left-7 top-16 bottom-2 w-px bg-nyakola-forest/15" aria-hidden="true"></span>
                            @endunless
                            <span class="relative w-14 h-14 rounded-full bg-nyakola-mint overflow-hidden hc-panel">
                                <x-nyakola-art :name="$step['art']" :alt="$step['alt']" loading="lazy" class="w-14 h-14" />
                            </span>
                            <div class="pt-1.5">
                                <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $step['title'] }}</h3>
                                <p class="mt-1 text-[0.95rem] text-nyakola-forest/80 leading-relaxed max-w-prose hc-muted">{{ $step['body'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <div data-aos="fade-up">
                    <p class="text-sm font-semibold text-nyakola-forest/70 hc-muted">Tangga penguasaanmu</p>
                    <ol class="mt-3 flex flex-wrap items-center gap-1.5 sm:gap-2 text-[0.8rem] sm:text-sm font-bold text-nyakola-forest hc-ink">
                        @foreach(['Mulai', 'Paham', 'Tuntas', 'Kokoh'] as $rung)
                            <li class="inline-flex items-center gap-2">
                                <span class="rounded-full border border-nyakola-forest/20 bg-nyakola-paper px-3 sm:px-3.5 py-1.5 hc-panel">{{ $rung }}</span>
                                @unless($loop->last)<span class="text-nyakola-forest/40" aria-hidden="true">→</span>@endunless
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-3 text-sm text-nyakola-forest/75 leading-relaxed max-w-xl hc-muted">Status naik dari bukti: Evaluasi dan misi untuk Paham, Ujian Ketuntasan untuk Tuntas, uji ingatan tiga hari kemudian untuk Kokoh.</p>
                </div>
            </div>

            {{-- Satu soal dengan pilihan seberapa yakin. Sama dengan bentuk soal di Cek awal dan Evaluasi. --}}
            <div class="lg:col-span-6 lg:sticky lg:top-28" data-aos="fade-left" data-aos-delay="150"
                x-data="{
                    answer: null, sure: null, checked: false,
                    options: [
                        { key: 'A', text: 'Searah gerak angkot, karena angkot terus maju.' },
                        { key: 'B', text: 'Nol, karena kecepatannya tidak berubah.' },
                        { key: 'C', text: 'Berlawanan arah gerak, karena ada gesekan.' },
                    ],
                    get right() { return this.answer === 'B' },
                    check() { if (this.answer && this.sure) this.checked = true },
                    reset() { this.answer = null; this.sure = null; this.checked = false },
                }">
                <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 flex flex-col gap-5 hc-panel">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-bold text-nyakola-fresh hc-ink">Contoh soal · Hukum Newton</p>
                        <p class="text-xs text-nyakola-forest/60 hc-muted">Tidak dinilai</p>
                    </div>
                    <p class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">Sebuah angkot melaju lurus dengan kecepatan tetap 40 km/jam. Berapa resultan gaya pada angkot itu?</p>

                    <fieldset class="flex flex-col gap-2" :disabled="checked">
                        <legend class="sr-only">Pilih jawaban</legend>
                        <template x-for="option in options" :key="option.key">
                            <label class="flex items-start gap-3 rounded-2xl border-2 px-4 py-3 cursor-pointer transition text-[0.95rem] text-nyakola-forest hc-ink"
                                :class="{
                                    'border-nyakola-forest bg-nyakola-mint': answer === option.key && !checked,
                                    'border-nyakola-fresh bg-nyakola-mint': checked && option.key === 'B',
                                    'border-nyakola-coral bg-[#FCE6E2]': checked && answer === option.key && option.key !== 'B',
                                    'border-nyakola-forest/15 hover:border-nyakola-forest/40': answer !== option.key && !(checked && option.key === 'B'),
                                }">
                                <input type="radio" name="demo-answer" class="sr-only" :value="option.key" x-model="answer">
                                <span class="font-bold" x-text="option.key"></span>
                                <span x-text="option.text"></span>
                            </label>
                        </template>
                    </fieldset>

                    <fieldset class="flex flex-col gap-2" :disabled="checked">
                        <legend class="text-sm font-bold text-nyakola-forest hc-ink">Seberapa yakin?</legend>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="level in ['Masih ragu', 'Cukup yakin', 'Sangat yakin']" :key="level">
                                <label class="grid place-items-center text-center rounded-full border-2 px-2 min-h-11 text-sm font-semibold cursor-pointer transition hc-ink"
                                    :class="sure === level ? 'border-nyakola-forest bg-nyakola-forest text-nyakola-cream' : 'border-nyakola-forest/15 text-nyakola-forest hover:border-nyakola-forest/40'">
                                    <input type="radio" name="demo-sure" class="sr-only" :value="level" x-model="sure">
                                    <span x-text="level"></span>
                                </label>
                            </template>
                        </div>
                    </fieldset>

                    <button type="button" x-show="!checked" @click="check()" :disabled="!answer || !sure"
                        class="self-start inline-flex items-center px-6 py-3 rounded-full nyakola-btn-secondary text-sm disabled:opacity-40 disabled:cursor-not-allowed">
                        <span x-text="!answer ? 'Pilih jawaban dulu' : (!sure ? 'Pilih seberapa yakin' : 'Periksa jawaban')">Pilih jawaban dulu</span>
                    </button>

                    <div x-show="checked" x-transition.opacity style="display:none" class="flex flex-col gap-3" aria-live="polite">
                        <div class="rounded-2xl px-4 py-3.5 text-[0.95rem] leading-relaxed hc-panel"
                            :class="right ? 'bg-nyakola-mint text-nyakola-forest' : (sure === 'Sangat yakin' ? 'bg-[#FCE6E2] text-nyakola-forest' : 'bg-nyakola-cream text-nyakola-forest')">
                            <p class="font-bold hc-ink" x-text="right
                                ? (sure === 'Masih ragu' ? 'Benar, walau kamu masih ragu.' : 'Benar.')
                                : (sure === 'Sangat yakin' ? 'Ini yang disebut yakin tapi keliru.' : 'Belum tepat, dan kamu jujur soal keyakinanmu.')"></p>
                            <p class="mt-1 hc-muted" x-text="right
                                ? (sure === 'Masih ragu' ? 'Di modul, keraguan seperti ini dicatat. Latihan Asah akan mengajakmu mengulang bagian ini sampai kamu yakin.' : 'Kecepatan tetap berarti percepatannya nol. Menurut Hukum I Newton, resultan gayanya juga nol: dorongan mesin sama besar dengan gesekan dan hambatan udara.')
                                : (sure === 'Sangat yakin' ? 'Banyak orang mengira benda yang bergerak butuh gaya searah geraknya. Di NYAKOLA, jawaban yakin tapi keliru tidak disembunyikan. Konsep ini dibahas lebih dulu sebelum kamu lanjut.' : 'Jawabannya B. Kecepatan tetap berarti resultan gayanya nol: dorongan mesin sama besar dengan gesekan dan hambatan udara. Hasil seperti ini mengarahkan latihanmu ke konsep ini.')"></p>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                            @if($newton)
                                <a href="{{ route('learn.overview', $newton->slug) }}" class="inline-flex items-center px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Pelajari Hukum Newton →</a>
                            @endif
                            <button type="button" @click="reset()" class="min-h-11 text-sm font-bold text-nyakola-forest underline underline-offset-4 hc-ink">Ulangi</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Kebiasaan dan teman belajar --}}
    <section class="py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-8 lg:gap-10">
            <div class="max-w-2xl flex flex-col gap-4" data-aos="fade-up">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">Sedikit setiap hari, dan tidak sendirian</h2>
                <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Pemahaman tumbuh dari langkah kecil yang diulang, seperti tetes air yang lama-lama melubangi batu.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 rounded-[2rem] bg-nyakola-paper border border-nyakola-forest/10 divide-y md:divide-y-0 md:divide-x divide-nyakola-forest/10 hc-panel" data-aos="fade-up" data-aos-delay="100">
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
                                    <img src="{{ asset('images/nyakola/'.$mascot.'_happy.webp') }}" alt="" loading="lazy" draggable="false" class="absolute max-w-none h-auto {{ $crop }}">
                                </span>
                            @endforeach
                        </span>
                        <span class="rounded-full bg-nyakola-mint/70 px-3.5 py-1.5 text-xs font-semibold text-nyakola-forest whitespace-nowrap">Sesi video</span>
                    </div>
                    <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">Ruang Bersama</h3>
                    <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Belajar lewat panggilan video bersama mentor atau teman, dengan agenda yang jelas.</p>
                    <a href="{{ route('sessions.index') }}" class="inline-flex items-center min-h-11 text-base font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 hc-ink">Lihat jadwal sesi</a>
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

    {{-- 6. Balai Karsa --}}
    <section class="mt-4 py-20 lg:py-28 bg-nyakola-mint hc-panel">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div class="flex flex-col gap-6" data-aos="fade-right">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                    Ada konsep yang masih mengganjal? Tanyakan di Balai Karsa.
                </h2>
                <div class="flex items-start gap-4">
                    <x-nyakola-art name="aru-digital" alt="Aru si Cendrawasih" loading="lazy" class="w-16 h-16 shrink-0" />
                    <p class="text-base text-nyakola-forest/85 leading-relaxed hc-muted">
                        Tanyakan bagian yang belum jelas, langsung dari modul yang sedang kamu pelajari. Teman dan mentor menjawab, dan jawaban yang diperiksa mentor diberi tanda supaya kamu tahu mana yang bisa dipegang.
                    </p>
                </div>
                <a href="{{ route('forum.index') }}" class="self-start inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-secondary text-base">Buka Balai Karsa →</a>
            </div>

            <div class="flex flex-col gap-3" data-aos="fade-left" data-aos-delay="100">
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
@endsection
