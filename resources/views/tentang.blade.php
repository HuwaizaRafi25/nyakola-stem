@extends('layouts.app')
@php
    $title ??= 'Tentang NYAKOLA';
@endphp

@push('styles')
    <style>
        .companions-pending > li { opacity: 0; }
        .companions-run > li { animation: companion-enter 800ms cubic-bezier(0.16, 1, 0.3, 1) backwards; }
        .companions-run > li:nth-child(2) { animation-delay: 180ms; }
        .companions-run > li:nth-child(3) { animation-delay: 360ms; }

        @keyframes companion-enter {
            from { opacity: 0; transform: translateY(14px); }
        }

        .companion-card { transition: translate 300ms ease-out, box-shadow 300ms ease-out, border-color 300ms ease-out; }
        .companion-art { transition: scale 300ms ease-out, rotate 300ms ease-out; }

        @media (hover: hover) {
            .companion-card:hover {
                translate: 0 -0.25rem;
                border-color: rgba(57, 139, 96, 0.4);
                box-shadow: 0 18px 45px -24px rgba(18, 63, 48, 0.24);
            }

            .companion-card:hover .companion-art { scale: 1.05; rotate: -3deg; }
        }

        body.reduced-motion .companions-pending > li { opacity: 1; }
        body.reduced-motion .companions-run > li { animation: none; }
        body.reduced-motion .companion-card,
        body.reduced-motion .companion-card:hover,
        body.reduced-motion .companion-card .companion-art { translate: none; scale: none; rotate: none; transition: none; }

        @media (prefers-reduced-motion: reduce) {
            .companions-pending > li { opacity: 1; }
            .companions-run > li { animation: none; }
            .companion-card,
            .companion-card:hover,
            .companion-card .companion-art { translate: none; scale: none; rotate: none; transition: none; }
        }

        @media print {
            .companions-pending > li { opacity: 1; }
        }
    </style>
@endpush

@section('content')
@php
    $companions = [
        [
            'art' => 'raka-main',
            'fit' => '',
            'name' => 'Raka si Komodo',
            'motto' => 'Ing Ngarsa Sung Tuladha',
            'role' => 'Di depan memberi contoh: menjelaskan konsep lewat analogi sehari-hari.',
        ],
        [
            'art' => 'aru-main',
            // Gambar Aru punya ruang kosong lebih lebar, jadi diperbesar agar setara Raka dan Bara.
            'fit' => 'scale-[1.35]',
            'name' => 'Aru si Cendrawasih',
            'motto' => 'Ing Madya Mangun Karsa',
            'role' => 'Di tengah membangun semangat: menemanimu di misi nyata dan Balai Karsa.',
        ],
        [
            'art' => 'bara-main',
            'fit' => '',
            'name' => 'Bara si Badak Jawa',
            'motto' => 'Tut Wuri Handayani',
            'role' => 'Di belakang memberi dorongan: mendampingimu bereksperimen di studio 3D.',
        ],
    ];

    $principles = [
        [
            'title' => 'Salah paham ketahuan sejak awal',
            'body' => 'Menjawab soal saja tidak cukup, jadi kamu juga memilih seberapa yakin dengan jawabanmu. Dari situ terlihat jelas mana yang benar-benar paham, mana yang kebetulan menebak, dan mana yang salah tapi dikira benar—supaya bisa diluruskan sejak awal.',
            'reference' => 'Gardner-Medwin, 2006',
        ],
        [
            'title' => 'Mulai dari titik yang tepat',
            'body' => 'Cek awal memetakan topik mana yang sudah kamu kuasai. Latihan Asah lalu lebih banyak mengambil soal dari topik yang masih lemah, jadi kamu tidak mengulang yang sudah bisa.',
            'reference' => 'Vygotsky, 1978',
        ],
        [
            'title' => 'Bertahap, tanpa beban berlebih',
            'body' => 'Setiap topik dipecah menjadi potongan pendek yang tenang, dimulai dari analogi sehari-hari dan contoh langkah demi langkah sebelum masuk ke tantangan kasus.',
            'reference' => 'Sweller, 1988',
        ],
        [
            'title' => 'Diuji ulang sebelum lupa',
            'body' => 'Setelah Tuntas, ada uji ingatan paling cepat tiga hari kemudian. Topik yang mulai goyah muncul lagi di dasbor sebagai kartu Diuji ulang, supaya pemahaman bertahan lebih lama dari ujian.',
            'reference' => 'Ebbinghaus, 1885; Cepeda dkk., 2006',
        ],
    ];

    $strengths = [
        [
            'title' => 'Konsep terhubung ke persoalan nyata',
            'body' => 'Rumus tidak dipisahkan dari konteksnya. Konsep dasar kelas 10 dipakai lagi di penerapan nyata, seperti panel surya dan baterai penyimpan energi.',
        ],
        [
            'title' => 'Studio terpandu, tidak dilepas sendirian',
            'body' => 'Setiap topik punya studio 3D dengan panduan Aru dan misi mandiri yang terukur. Kamu mencoba dulu, baru menjawab soal.',
        ],
        [
            'title' => 'Studio Modul untuk mentor',
            'body' => 'Guru dan mentor memilih slot kurikulum, mengunggah paket modul yang diperiksa otomatis, lalu mengisi bank soal. Admin baru bisa menerbitkan setelah semua syarat wajibnya lengkap.',
            'link' => ['mentor-apply.create', 'Gabung sebagai mentor →'],
        ],
    ];
@endphp

<article>
    {{-- Pembuka --}}
    <header class="pt-10 pb-16 lg:pt-14 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-12">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-5 items-start">
                <div class="flex flex-col gap-4 lg:pr-12">
                    <p class="text-sm font-semibold text-nyakola-forest/75 hc-muted">Tentang NYAKOLA</p>
                    <h1 class="font-display font-extrabold text-4xl sm:text-5xl xl:text-[3.4rem] text-nyakola-forest leading-[1.08] text-balance hc-ink">
                        Mengapa kami membangun NYAKOLA?
                    </h1>
                </div>
                <div class="flex flex-col gap-5 max-w-prose lg:pt-9">
                    <p class="text-base text-nyakola-forest/85 leading-relaxed hc-muted">
                        Bagi masyarakat adat Kampung Naga di Jawa Barat, <strong>nyakola</strong> bukan sekadar mengejar angka di rapor. Orang yang nyakola itu berilmu, peka terhadap alam, dan bijak membumikan ilmunya dalam kehidupan sehari-hari.
                    </p>
                    <p class="text-base text-nyakola-forest/85 leading-relaxed hc-muted">
                        Semangat itu yang kami bawa ke bidang STEM. Literasi sains dan matematika pelajar Indonesia masih tertinggal, seperti terlihat dari skor PISA. Bukan karena pelajarnya tidak mampu, melainkan karena konsep sains sering berhenti di hafalan rumus, tanpa ruang praktik yang mudah diakses. NYAKOLA hadir untuk membuka ruang itu—dipandu semangat trilogi pendidikan Ki Hadjar Dewantara yang kami hidupkan lewat tiga teman belajar.
                    </p>
                </div>
            </div>

            <ul data-reveal-companions class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($companions as $companion)
                    <li class="companion-card nyakola-surface-mint rounded-3xl p-6 flex items-start md:flex-col xl:flex-row gap-4">
                        <div class="companion-art shrink-0">
                            <x-nyakola-art :name="$companion['art']" alt="" class="w-16 h-16 sm:w-20 sm:h-20 {{ $companion['fit'] }}" />
                        </div>
                        <div class="flex flex-col gap-1">
                            <p class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $companion['name'] }}</p>
                            <p lang="jv" class="text-sm italic text-nyakola-forest/75 hc-muted">{{ $companion['motto'] }}</p>
                            <p class="pt-1 text-base text-nyakola-forest/85 leading-relaxed hc-muted">{{ $companion['role'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </header>

    {{-- Pendekatan belajar --}}
    <section class="pt-6 pb-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-12">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-4 items-start">
                <h2 class="md:pr-6 lg:pr-12 font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                    Belajar dari pemahaman, bukan tebakan
                </h2>
                <p class="text-base text-nyakola-forest/85 leading-relaxed max-w-prose md:pt-1.5 hc-muted">
                    Banyak metode belajar masih mengelompokkan siswa ke tipe visual, auditori, atau kinestetik (VAK), padahal riset menunjukkan tidak ada bukti kuat bahwa pengelompokan itu meningkatkan hasil belajar (Pashler dkk., 2008). Karena itu, NYAKOLA menyesuaikan cara penyajian dengan karakter materinya—bukan memberi label kaku pada siswanya.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($principles as $principle)
                    <div class="nyakola-surface rounded-3xl p-6 sm:p-7 flex flex-col gap-3">
                        <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug text-balance hc-ink">{{ $principle['title'] }}</h3>
                        <p class="text-base text-nyakola-forest/85 leading-relaxed max-w-prose hc-muted">{{ $principle['body'] }}</p>
                        <p class="mt-auto pt-3 text-sm text-nyakola-forest/75 hc-muted">{{ $principle['reference'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Posisi dan keunggulan --}}
    <section class="pt-6 pb-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col gap-10">
            <h2 class="max-w-2xl font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                Dirancang untuk pelajar STEM di Indonesia
            </h2>

            <div class="nyakola-surface-mint rounded-[2rem] p-7 sm:p-10 lg:p-12 grid grid-cols-1 lg:grid-cols-5 gap-8 lg:gap-16 items-start">
                <p class="lg:col-span-2 text-base text-nyakola-forest/85 leading-relaxed max-w-prose hc-muted">
                    PhET Colorado menginspirasi kami lewat simulasi sainsnya yang terbuka untuk siapa saja. NYAKOLA melanjutkan semangat itu dan dibangun khusus untuk pelajar SMA/SMK kelas 10–12 di Indonesia, mencakup sains, teknologi, teknik, dan matematika.
                </p>
                <ul class="lg:col-span-3 divide-y divide-nyakola-forest/20">
                    @foreach($strengths as $strength)
                        <li class="flex flex-col gap-2 py-6 first:pt-0 last:pb-0">
                            <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $strength['title'] }}</h3>
                            <p class="text-base text-nyakola-forest/85 leading-relaxed max-w-prose hc-muted">{{ $strength['body'] }}</p>
                            @if(isset($strength['link']) && ! auth()->user()?->isStaff())
                                <a href="{{ route($strength['link'][0]) }}" class="self-start mt-2 inline-flex items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">{{ $strength['link'][1] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-5 sm:px-8 flex items-center gap-4 sm:gap-6" aria-hidden="true">
        <span class="h-px flex-1 bg-linear-to-r from-transparent to-nyakola-forest/20"></span>
        <x-nyakola-art name="sulur-flora" alt="" width="960" height="320" class="h-11 w-auto shrink-0 opacity-85" />
        <span class="h-px flex-1 bg-linear-to-l from-transparent to-nyakola-forest/20"></span>
    </div>

    {{-- Komitmen akses gratis. Footer sudah menambah jarak 4rem di bawahnya. --}}
    <section class="pt-16 pb-4 lg:pt-20 lg:pb-8">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-5 items-start">
            <h2 class="lg:pr-12 font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight text-balance hc-ink">
                Gratis, ringan, dan terbuka untuk semua
            </h2>
            <div class="flex flex-col gap-6 lg:pt-1.5">
                <p class="text-base text-nyakola-forest/85 leading-relaxed max-w-prose hc-muted">
                    Akses ke laboratorium belajar yang baik tidak seharusnya terhalang biaya langganan mahal. NYAKOLA dirancang gratis tanpa iklan: simulasinya dibuat ringan agar berjalan langsung di browser perangkat standar tanpa membebani server, sehingga biaya operasional tetap rendah dan keberlanjutannya bisa dijaga lewat semangat kolaborasi pendidikan terbuka.
                </p>
                <a href="{{ route('modules.index') }}" class="self-start inline-flex items-center px-7 py-3.5 rounded-full nyakola-btn-primary text-base">Lihat semua modul →</a>
            </div>
        </div>
    </section>
</article>

{{-- Kartu maskot muncul berurutan. Skrip ini yang menyembunyikannya, jadi tanpa JS kartu tetap terlihat. --}}
<script>
    (() => {
        const companions = document.querySelector('[data-reveal-companions]');

        if (!companions || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const observer = new IntersectionObserver(([entry]) => {
            const alreadyPassed = entry.boundingClientRect.bottom < 0;

            if (!entry.isIntersecting && !alreadyPassed) {
                return;
            }

            observer.disconnect();
            companions.classList.add('companions-run');
            companions.classList.remove('companions-pending');
        }, { rootMargin: '0px 0px -60px 0px' });

        companions.classList.add('companions-pending');
        observer.observe(companions);
    })();
</script>
@endsection
