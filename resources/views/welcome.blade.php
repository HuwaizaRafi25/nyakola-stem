@extends('layouts.app')

@section('content')
<section class="relative overflow-hidden pt-10 pb-20 lg:pt-16 lg:pb-28">
    <div class="pointer-events-none absolute top-0 left-0 w-56 sm:w-80 lg:w-96 opacity-75 -translate-x-10 -translate-y-4">
        <x-nyakola-art name="mega-mendung" alt="Ornamen Mega Mendung" class="w-full h-auto" />
    </div>
    <div class="pointer-events-none absolute top-2 right-0 w-56 sm:w-80 lg:w-96 opacity-75 translate-x-10 scale-x-[-1]">
        <x-nyakola-art name="mega-mendung" alt="Ornamen Mega Mendung" class="w-full h-auto" />
    </div>

    <div class="max-w-7xl mx-auto px-5 sm:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center pt-6">
            <div class="lg:col-span-6 space-y-7">
                <div class="inline-flex items-center gap-3">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Eksplorasi Energi Nusantara</span>
                    <span class="w-10 h-0.5 bg-nyakola-yellow rounded-full"></span>
                </div>

                <h1 class="font-display font-extrabold text-4xl sm:text-5xl lg:text-[3.75rem] text-nyakola-forest leading-[1.08] hc-ink">
                    Belajar dari alam,<br>
                    untuk <span class="nyakola-highlight">masa depan.</span>
                </h1>

                <p class="text-base sm:text-lg text-nyakola-forest/80 leading-relaxed max-w-xl hc-muted">
                    Kenali energi terbarukan secara bertahap tanpa melompat, uji langsung hukum fisika melalui laboratorium visual interaktif, dan jadilah bagian dari transisi energi bersih Indonesia.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm sm:text-base">
                        <span>Mulai Petualangan</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                        </svg>
                    </a>
                    <a href="#mengupas-masalah" class="inline-flex items-center px-6 py-3.5 rounded-full text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint/80 transition hc-ink">
                        Mengapa Nyakola Hadir
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="relative rounded-[2.25rem] nyakola-surface p-4 sm:p-6 overflow-hidden">
                    @if(file_exists(public_path('images/nyakola/hero-lanskap.png')))
                        <img src="{{ asset('images/nyakola/hero-lanskap.png') }}" alt="Lanskap Energi Terbarukan Nusantara" class="w-full h-auto rounded-3xl object-cover">
                    @else
                        <svg viewBox="0 0 560 360" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto rounded-3xl">
                            <rect width="560" height="360" fill="#FDF4E3"/>
                            <circle cx="290" cy="118" r="76" fill="#FED13A" fill-opacity="0.72"/>
                            <circle cx="290" cy="118" r="52" fill="#FDF4E3"/>
                            <path d="M0 246 Q125 148 260 198 T560 156 L560 360 L0 360 Z" fill="#68AC7B" fill-opacity="0.52"/>
                            <path d="M0 278 Q170 210 340 248 T560 220 L560 360 L0 360 Z" fill="#398B60" fill-opacity="0.78"/>
                            <path d="M0 315 Q160 290 290 315 T560 302 L560 360 L0 360 Z" fill="#123F30" fill-opacity="0.16"/>
                            <path d="M70 340 C130 305 180 288 235 288 C280 288 300 302 330 326" stroke="#E9F2DF" stroke-width="14" stroke-linecap="round" stroke-opacity="0.65"/>

                            <g transform="translate(182, 146)">
                                <line x1="20" y1="26" x2="20" y2="96" stroke="#FDF4E3" stroke-width="4" stroke-linecap="round"/>
                                <path d="M20 26 L6 8 M20 26 L38 14 M20 26 L16 48" stroke="#FDF4E3" stroke-width="3.2" stroke-linecap="round"/>
                                <circle cx="20" cy="26" r="3.5" fill="#123F30"/>
                            </g>
                            <g transform="translate(248, 124)">
                                <line x1="22" y1="28" x2="22" y2="108" stroke="#FDF4E3" stroke-width="4.5" stroke-linecap="round"/>
                                <path d="M22 28 L8 8 M22 28 L42 16 M22 28 L18 52" stroke="#FDF4E3" stroke-width="3.5" stroke-linecap="round"/>
                                <circle cx="22" cy="28" r="4" fill="#123F30"/>
                            </g>

                            <g transform="translate(382, 114)">
                                <path d="M6 52 Q54 6 104 52 L92 60 L18 60 Z" fill="#6F4E37" stroke="#123F30" stroke-width="2.5" stroke-linejoin="round"/>
                                <rect x="24" y="60" width="62" height="42" fill="#D9B382" stroke="#123F30" stroke-width="2.5"/>
                                <rect x="47" y="74" width="16" height="28" fill="#123F30" rx="2"/>
                            </g>

                            <g transform="translate(362, 224)">
                                <line x1="36" y1="54" x2="36" y2="82" stroke="#123F30" stroke-width="4" stroke-linecap="round"/>
                                <line x1="118" y1="54" x2="118" y2="82" stroke="#123F30" stroke-width="4" stroke-linecap="round"/>
                                <polygon points="24,0 162,0 138,56 0,56" fill="#1B4D89" stroke="#FDF4E3" stroke-width="3.2" stroke-linejoin="round"/>
                                <line x1="58" y1="0" x2="34" y2="56" stroke="#FDF4E3" stroke-width="1.8"/>
                                <line x1="94" y1="0" x2="70" y2="56" stroke="#FDF4E3" stroke-width="1.8"/>
                                <line x1="128" y1="0" x2="104" y2="56" stroke="#FDF4E3" stroke-width="1.8"/>
                                <line x1="12" y1="28" x2="150" y2="28" stroke="#FDF4E3" stroke-width="1.8"/>
                            </g>
                        </svg>
                    @endif

                    <div class="mt-4 flex items-center justify-between gap-4 px-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Laboratorium Terbuka EBT</p>
                            <p class="text-sm font-semibold text-nyakola-forest hc-ink">Dari Konversi Fotovoltaik hingga Penyimpanan Baterai</p>
                        </div>
                        <span class="px-3.5 py-1.5 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold shrink-0">
                            Gratis untuk Semua
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-14 mb-10 flex items-center justify-between gap-6">
            <div class="w-64 sm:w-96 opacity-90">
                <x-nyakola-art name="sulur-flora" alt="Sulur Flora Nusantara" class="w-full h-auto" />
            </div>
            <div class="hidden md:block w-64 lg:w-80 opacity-75 scale-x-[-1]">
                <x-nyakola-art name="sulur-flora" alt="Sulur Flora Nusantara" class="w-full h-auto" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="nyakola-surface-mint rounded-3xl p-6 flex items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-nyakola-paper text-nyakola-fresh flex items-center justify-center shrink-0 border border-nyakola-fresh/15">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c4.5-3 7-7 7-12a7 7 0 00-14 0c0 5 2.5 9 7 12z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v10"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Pahami Energi</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Materi disusun bertahap dari fenomena nyata hingga contoh perhitungan.</p>
                </div>
            </div>

            <div class="nyakola-surface rounded-3xl p-6 flex items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-nyakola-yellow/35 text-nyakola-forest flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5V19m0-12.5C10.2 5.3 7.6 4.8 4.5 5.2v12.6c3.1-.4 5.7.1 7.5 1.2m0-12.5c1.8-1.2 4.4-1.7 7.5-1.3v12.6c-3.1-.4-5.7.1-7.5 1.2"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Jelajahi Nusantara</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Mengangkat studi kasus desa, iklim tropis, dan vokasi energi Indonesia.</p>
                </div>
            </div>

            <div class="nyakola-surface-mint rounded-3xl p-6 flex items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-nyakola-paper text-nyakola-fresh flex items-center justify-center shrink-0 border border-nyakola-fresh/15">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Bermain & Bereksperimen</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Uji sudut panel, panas tropis, dan pengisian baterai secara langsung di ruang 3D.</p>
                </div>
            </div>

            <div class="nyakola-surface rounded-3xl p-6 flex items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-nyakola-yellow/35 text-nyakola-forest flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2m14-10a3 3 0 11-6 0 3 3 0 016 0zm4 10v-1.5a3.5 3.5 0 00-2.5-3.35"/>
                    </svg>
                </div>
                <div class="space-y-1">
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Jadi Bagian Solusi</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Berbagi argumen di Balai Karsa bersama pelajar dan mentor energi terbarukan.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="mengupas-masalah" class="py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="rounded-[2.5rem] bg-nyakola-forest text-nyakola-cream p-8 sm:p-12 lg:p-16 relative overflow-hidden">
            <div class="pointer-events-none absolute -top-6 right-0 w-72 opacity-25">
                <x-nyakola-art name="mega-mendung" alt="Mega Mendung" class="w-full h-auto" />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start relative z-10">
                <div class="lg:col-span-6 space-y-6">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-yellow">Mengupas Akar Masalah • Crack The Egg</span>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-white leading-tight">
                        Di Balik Nilai Sains yang Rendah, Ada Tembok yang Jarang Dibicarakan
                    </h2>
                    <p class="text-sm sm:text-base text-nyakola-mint/85 leading-relaxed">
                        Indonesia sedang mempercepat transisi menuju <strong>Net Zero Emission 2060</strong>, dan institusi vokasi seperti <strong>Polman Bandung</strong> melalui kolaborasi Indonesia–Swiss (RESD) terus membangun kompetensi energi terbarukan. Namun di luar segelintir laboratorium kampus, jutaan pelajar masih belajar fisika secara terpotong di papan tulis tanpa pernah melihat bagaimana sebuah sistem energi bekerja.
                    </p>
                    <p class="text-sm sm:text-base text-nyakola-mint/85 leading-relaxed">
                        NYAKOLA memecahkan tiga lapisan cangkang sekaligus: membongkar ilusi pemahaman hafalan, mendemokratisasi akses laboratorium virtual secara gratis, serta membuka ruang bagi pendidik membangun simulasi interaktif tanpa harus mengulang kode dari nol.
                    </p>
                </div>

                <div class="lg:col-span-6 space-y-4">
                    <div class="p-6 rounded-3xl bg-white/[0.06] border border-nyakola-mint/15 space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Lapisan 01 • Ilusi Pemahaman</span>
                        <h3 class="font-display font-bold text-lg text-white">Hafal Rumus, Namun Keliru pada Konsep Dasar</h3>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            Ujian konvensional tidak membedakan siswa yang benar-benar paham, menebak beruntung, atau memegang miskonsepsi dengan rasa percaya diri tinggi.
                        </p>
                    </div>

                    <div class="p-6 rounded-3xl bg-white/[0.06] border border-nyakola-mint/15 space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Lapisan 02 • Kesenjangan Akses Lab</span>
                        <h3 class="font-display font-bold text-lg text-white">Perangkat Praktikum PLTS & Baterai Sangat Mahal</h3>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            Tidak semua sekolah mampu menyediakan modul surya, MPPT, dan bank baterai. Laboratorium virtual membuka akses setara bagi keluarga prasejahtera dan daerah 3T.
                        </p>
                    </div>

                    <div class="p-6 rounded-3xl bg-white/[0.06] border border-nyakola-mint/15 space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Lapisan 03 • Keterbatasan Kreasi Pendidik</span>
                        <h3 class="font-display font-bold text-lg text-white">Pendidik Membutuhkan Ruang Menyusun Modul Interaktif</h3>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            Melalui Studio Mentor, dosen dan guru dapat menyusun bab materi, soal diagnostik, hingga diagram fisika interaktif secara mandiri.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="tiga-sahabat" class="py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="max-w-2xl space-y-4 mb-16">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Falsafah Nyakola & Trilogi Ki Hajar Dewantara</span>
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">
                Tiga Sahabat Fauna Nusantara yang Menemani Setiap Langkahmu
            </h2>
            <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
                Dalam kearifan masyarakat Sunda Kampung Naga, <em>nyakola</em> bukan sekadar mengejar angka akademis, melainkan membentuk pribadi yang berilmu, peka terhadap alam, dan bijak di tengah masyarakat.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-10">
            <article class="nyakola-surface rounded-[2rem] p-8 sm:p-9 flex flex-col justify-between space-y-7">
                <div class="h-56 rounded-3xl bg-nyakola-mint/65 flex items-center justify-center p-6">
                    <x-nyakola-art name="raka-komodo" alt="Raka si Komodo" class="w-44 h-44" />
                </div>
                <div class="space-y-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ing Ngarsa Sung Tuladha</span>
                    <h3 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Raka si Komodo</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Tenang, teliti, dan memberi teladan dari depan. Raka memandumu mengurai fenomena alam dan membaca setiap bab modul secara runtut sebelum masuk ke perhitungan.
                    </p>
                </div>
            </article>

            <article class="nyakola-surface rounded-[2rem] p-8 sm:p-9 flex flex-col justify-between space-y-7">
                <div class="h-56 rounded-3xl bg-nyakola-cream flex items-center justify-center p-6 border border-nyakola-forest/5">
                    <x-nyakola-art name="aru-cendrawasih" alt="Tara si Cendrawasih" class="w-44 h-44" />
                </div>
                <div class="space-y-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ing Madya Mangun Karsa</span>
                    <h3 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Tara si Cendrawasih</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Hangat, komunikatif, dan gemar bertukar pikiran. Tara hadir di Ruang Karsa dan forum komunitas Balai Karsa untuk menumbuhkan keberanian bertanya serta berargumen.
                    </p>
                </div>
            </article>

            <article class="nyakola-surface rounded-[2rem] p-8 sm:p-9 flex flex-col justify-between space-y-7">
                <div class="h-56 rounded-3xl bg-nyakola-mint/65 flex items-center justify-center p-6">
                    <x-nyakola-art name="bara-badak" alt="Bara si Badak Jawa" class="w-44 h-44" />
                </div>
                <div class="space-y-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Tut Wuri Handayani</span>
                    <h3 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Bara si Badak Jawa</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Tangguh dan sabar seperti tetes air <em>cikaracak</em>. Bara menopangmu di studio simulasi 3D dan menjawab kebingunganmu dengan pertanyaan penuntun, bukan jawaban instan.
                    </p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="py-16 lg:py-24">
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="nyakola-surface-mint rounded-[2.5rem] p-8 sm:p-12 lg:p-14 space-y-12">
            <div class="max-w-2xl space-y-3">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Cikaracak Ninggang Batu, Laun-Laun Jadi Legok</span>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
                    Empat Langkah Belajar yang Tenang dan Tidak Membingungkan
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="space-y-3">
                    <span class="font-display font-extrabold text-3xl text-nyakola-fresh/70">01</span>
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Pemetaan Awal</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Tiga pertanyaan singkat satu per satu layar untuk mengenali titik awal dan miskonsepsi yang perlu diluruskan.
                    </p>
                </div>

                <div class="space-y-3">
                    <span class="font-display font-extrabold text-3xl text-nyakola-fresh/70">02</span>
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Baca Bertahap</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Ruang baca lega tanpa distraksi, mengalir dari analogi lokal Nusantara hingga contoh hitungan teknik yang runtut.
                    </p>
                </div>

                <div class="space-y-3">
                    <span class="font-display font-extrabold text-3xl text-nyakola-fresh/70">03</span>
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Studio Simulasi 3D</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Saksikan penjelasan video mentor yang menggerakkan simulasi otomatis, lalu ambil alih kendali untuk menuntaskan misi desa.
                    </p>
                </div>

                <div class="space-y-3">
                    <span class="font-display font-extrabold text-3xl text-nyakola-fresh/70">04</span>
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Ruang Karsa & Refleksi</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Diskusikan temuanmu bersama pelajar lain, dapatkan verifikasi mentor, dan terima rapor pengingat jangka panjang lewat email.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="modul-unggulan" class="py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14">
            <div class="max-w-2xl space-y-3">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Kategori Unggulan • Energi Terbarukan</span>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">
                    Satu Kesatuan Sistem: Dari Cahaya Matahari Hingga Penyimpanan Daya
                </h2>
            </div>
            <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-nyakola-fresh hover:text-nyakola-forest transition shrink-0">
                <span>Lihat Seluruh Katalog STEM ({{ $stats['published_modules'] + $stats['roadmap_modules'] }} Modul)</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-10">
            @foreach($featuredModules as $mod)
                <article class="nyakola-surface rounded-[2.25rem] p-8 sm:p-10 flex flex-col justify-between space-y-8">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">
                                {{ $mod->code }} • {{ $mod->category }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">
                                {{ $mod->chapters->count() }} Bab + Lab 3D
                            </span>
                        </div>

                        <div class="space-y-2.5">
                            <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest leading-snug hc-ink">
                                {{ $mod->title }}
                            </h3>
                            <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                                {{ $mod->summary }}
                            </p>
                        </div>

                        @if($mod->mystery_hook)
                            <div class="p-5 rounded-2xl bg-nyakola-cream/85 border border-nyakola-forest/10 space-y-1.5 hc-panel">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">Kasus yang Akan Kamu Pecahkan</span>
                                <p class="text-sm font-medium text-nyakola-forest leading-relaxed hc-ink">
                                    "{{ $mod->mystery_hook }}"
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-nyakola-forest/10 flex items-center justify-between gap-4">
                        <span class="text-xs font-semibold text-nyakola-forest/65 hc-muted">
                            {{ $mod->engine_type === 'solar_pv_3d' ? 'Hulu: Konversi Fotovoltaik' : ($mod->engine_type === 'battery_ess_3d' ? 'Hilir: Penyimpanan & BMS' : 'Simulasi Interaktif') }}
                        </span>
                        <a href="{{ url('/modul/' . $mod->slug) }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full {{ $loop->first ? 'nyakola-btn-primary' : 'nyakola-btn-secondary' }} text-sm">
                            <span>Buka Modul</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="py-16 lg:py-24">
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-10">
            <div class="nyakola-surface-mint rounded-[2.25rem] p-8 sm:p-11 flex flex-col justify-between space-y-8">
                <div class="space-y-4">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Komunitas Terbuka • Bersama Tara</span>
                    <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
                        Balai Karsa: Ruang Bertukar Gagasan Lintas Sekolah
                    </h3>
                    <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
                        Selain berdiskusi di dalam modul, siapa pun bebas membuka topik seputar proyek PLTS, pertanyaan konsep fisika, hingga usulan modul STEM baru—dipandu langsung oleh mentor dan ringkasan diskusi AI.
                    </p>
                </div>
                <div>
                    <a href="{{ url('/balai-karsa') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">
                        <span>Kunjungi Balai Karsa ({{ $stats['forum_threads'] }} Topik)</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="nyakola-surface rounded-[2.25rem] p-8 sm:p-11 flex flex-col justify-between space-y-8">
                <div class="space-y-4">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Untuk Pendidik & Institusi Vokasi</span>
                    <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
                        Susun Modul Interaktif & Pantau Peta Miskonsepsi Kelas
                    </h3>
                    <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
                        Dosen dan guru dapat menulis bab baru, mengatur parameter simulasi dan titik inspeksi diagram tanpa menulis kode, sekaligus melihat miskonsepsi mana yang paling banyak dialami pelajarnya.
                    </p>
                </div>
                <div>
                    <a href="{{ route('tentang') }}" class="inline-flex items-center gap-2 text-sm font-bold text-nyakola-forest hover:text-nyakola-fresh transition hc-ink">
                        <span>Pelajari Landasan Riset & Metodologi Nyakola</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pt-12 pb-8">
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="rounded-[2.5rem] bg-nyakola-forest text-nyakola-cream px-8 py-14 sm:px-14 sm:py-16 text-center relative overflow-hidden">
            <div class="pointer-events-none absolute bottom-0 left-6 w-64 opacity-25">
                <x-nyakola-art name="sulur-flora" alt="Sulur Flora" class="w-full h-auto" />
            </div>
            <div class="pointer-events-none absolute top-0 right-6 w-64 opacity-25">
                <x-nyakola-art name="mega-mendung" alt="Mega Mendung" class="w-full h-auto" />
            </div>

            <div class="max-w-2xl mx-auto space-y-6 relative z-10">
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-white leading-tight">
                    Pendidikan Berkualitas adalah Hak Setiap Pelajar Indonesia
                </h2>
                <p class="text-sm sm:text-base text-nyakola-mint/85 leading-relaxed">
                    Mulai eksplorasi gratis hari ini atau masuk menggunakan akun demo untuk melihat langsung pengalaman Pelajar, Mentor Pendidik, dan Administrator.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
                    <a href="{{ route('modules.index') }}" class="px-8 py-4 rounded-full nyakola-btn-primary text-sm sm:text-base">
                        Jelajahi Katalog Modul
                    </a>
                    <a href="{{ url('/login') }}" class="px-7 py-4 rounded-full bg-white/10 hover:bg-white/20 text-white font-semibold text-sm sm:text-base transition">
                        Masuk / Coba Demo Peran
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
