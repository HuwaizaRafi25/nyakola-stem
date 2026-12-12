@extends('layouts.app')

@section('content')
<div
    x-data="{
        demoTemp: 30,
        get demoWatt() {
            return Math.round(304 * Math.max(0.55, 1 - 0.0042 * (this.demoTemp - 25)));
        },
        activeMascot: 'raka',
        activePoseIdx: 0,
        mascots: {
            raka: {
                name: 'Raka si Komodo',
                origin: 'Nusa Tenggara • Ing Ngarsa Sung Tuladha',
                tagline: 'Teliti mengamati fenomena alam sebelum menyentuh rumus',
                bio: 'Di depan memberi teladan. Raka mengajakmu mengupas kasus nyata di lapangan, memetakan pemahaman awal tanpa tekanan, lalu membaca materi secara runtut.',
                where: 'Hadir di Pengantar Modul, Cek Awal, & Ruang Baca Bab',
                poses: [
                    { label: 'Siap Eksplorasi', img: @js(asset('images/nyakola/raka_ready.webp')), quote: 'Siapkan rasa ingin tahumu—setiap rumus STEM berawal dari fenomena nyata di sekitar kita!' },
                    { label: 'Detektif Kasus', img: @js(asset('images/nyakola/raka_observing.webp')), quote: 'Mari kupas cangkang masalahnya pelan-pelan bersama kaca pembesarku.' },
                    { label: 'Papan Analogi', img: @js(asset('images/nyakola/raka_teaching.webp')), quote: 'Sebelum menghitung, pahami dulu perumpamaannya lewat kisah Nusantara.' },
                    { label: 'Baca Fokus', img: @js(asset('images/nyakola/raka_reading.webp')), quote: 'Satu konsep mikro per halaman—pelan tapi kokoh mengakar.' }
                ]
            },
            aru: {
                name: 'Aru si Cendrawasih',
                origin: 'Papua • Ing Madya Mangun Karsa',
                tagline: 'Menghidupkan dialog kritis & kolaborasi lintas sekolah',
                bio: 'Di tengah membangun karsa. Aru menemani percakapan di Ruang Karsa dan forum terbuka Balai Karsa, membantu merangkum argumen terbaik agar setiap siswa berani bertanya.',
                where: 'Hadir di Ruang Karsa, Balai Karsa, & Studio Mentor',
                poses: [
                    { label: 'Ceria Menyapa', img: @js(asset('images/nyakola/aru_main.webp')), quote: 'Jangan takut salah berpendapat! Di Balai Karsa kita saling menguji nalar dengan hangat.' },
                    { label: 'Diskusi Daring', img: @js(asset('images/nyakola/aru_digital.webp')), quote: 'Punya proyek atau soal STEM yang membingungkan? Yuk buka topik di Balai Karsa!' },
                    { label: 'Rangkum AI', img: @js(asset('images/nyakola/aru_observing.webp')), quote: 'Kilas Karsa menyarikan inti perdebatan kelas agar diskusi tetap fokus.' },
                    { label: 'Apresiasi Mentor', img: @js(asset('images/nyakola/aru_proud.webp')), quote: 'Argumen ilmiah yang teruji di simulasi layak mendapat verifikasi mentor!' }
                ]
            },
            bara: {
                name: 'Bara si Badak Jawa',
                origin: 'Ujung Kulon • Tut Wuri Handayani',
                tagline: 'Sabar menopang di Lab 3D & memandu lewat pertanyaan Sokrates',
                bio: 'Di belakang memberi dorongan. Tangguh seperti tetes air cikaracak, Bara menemanimu mengutak-atik simulasi 3D dan tidak pernah menyuapi jawaban instan.',
                where: 'Hadir di Studio Simulasi 3D, Bara AI, & Evaluasi CBM',
                poses: [
                    { label: 'Siap Menopang', img: @js(asset('images/nyakola/bara_main.webp')), quote: 'Cikaracak ninggang batu, laun-laun jadi legok. Pelan-pelan pasti tembus!' },
                    { label: 'Asisten AI', img: @js(asset('images/nyakola/bara_digital.webp')), quote: 'Aku membaca langsung posisi slider 3D-mu untuk memberimu petunjuk yang tepat.' },
                    { label: 'Peringatan Fisis', img: @js(asset('images/nyakola/bara_surprised.webp')), quote: 'Awas! Suhu sel menembus batas aman—amati apa yang terjadi pada tegangannya!' },
                    { label: 'Tuntas Misi', img: @js(asset('images/nyakola/bara_proud.webp')), quote: 'Bukti visual dan hitunganmu kini sejalan. Siap lanjut ke tantangan berikutnya!' }
                ]
            }
        },
        get currentMascot() {
            return this.mascots[this.activeMascot];
        },
        get currentPose() {
            return this.currentMascot.poses[this.activePoseIdx] || this.currentMascot.poses[0];
        }
    }"
    x-init="
        if (!window.location.hash) {
            requestAnimationFrame(() => {
                const f = document.getElementById('nyakola-landing-vista-entry') || document.getElementById('nyakola-footer-vista');
                if (f) f.scrollIntoView({ behavior: 'instant', block: 'start' });
            });
        }
    "
>
    {{-- HERO SECTION --}}
    <section id="nyakola-hero-top" class="scroll-mt-24 pt-12 pb-20 lg:pt-16 lg:pb-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <div class="lg:col-span-6 space-y-6">
                    <div class="flex flex-wrap items-center gap-3" data-aos="fade-down" data-aos-duration="500">
                        <span class="px-3.5 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-[11px] font-bold uppercase tracking-wider border border-nyakola-fresh/20">
                            SDG 4 • Pendidikan STEM Inklusif
                        </span>
                        <a href="#nyakola-footer-vista" class="text-xs font-semibold text-nyakola-fresh hover:underline">
                            Lihat Panorama Visi di Bawah ↓
                        </a>
                    </div>

                    <h1 data-aos="fade-up" data-aos-duration="550" class="font-display font-extrabold text-4xl sm:text-5xl lg:text-[3.5rem] text-nyakola-forest leading-[1.08] hc-ink">
                        Kuasai Logika STEM,<br>
                        dari <span class="nyakola-highlight">Fenomena Nyata</span><br>
                        Hingga Lab Interaktif.
                    </h1>

                    <p data-aos="fade-up" data-aos-delay="80" class="text-base sm:text-lg text-nyakola-forest/80 leading-relaxed max-w-xl hc-muted">
                        <strong>NYAKOLA</strong> adalah platform belajar STEM terbuka bagi seluruh pelajar Indonesia—mengubah rumus hafalan menjadi eksperimen visual interaktif, dengan salah satu jalur modul perdananya mengangkat teknologi energi bersih Nusantara.
                    </p>

                    <div data-aos="fade-up" data-aos-delay="140" class="flex flex-wrap items-center gap-3.5 pt-2">
                        <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm sm:text-base">
                            <span>Mulai Belajar Gratis</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </a>
                        <a href="#tiga-sahabat" class="inline-flex items-center px-6 py-3.5 rounded-full nyakola-surface text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                            Kenali Raka, Aru & Bara
                        </a>
                    </div>
                </div>

                {{-- Interactive Mini-Lab Hero Preview Widget --}}
                <div class="lg:col-span-6" data-aos="fade-left" data-aos-delay="120" data-aos-duration="750">
                    <div class="nyakola-surface nyakola-card-lift rounded-[2.25rem] p-6 sm:p-8 space-y-6 relative">
                        <div class="flex items-center justify-between gap-3 border-b border-nyakola-forest/10 pb-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-widest text-nyakola-fresh">Cuplikan Lab Interaktif</span>
                                <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Uji Paradoks Suhu Panel Surya</h2>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-nyakola-yellow/60 text-nyakola-forest font-mono font-bold text-xs" x-text="demoWatt + ' Watt'"></span>
                        </div>

                        <div class="rounded-2xl bg-nyakola-mint/55 border border-nyakola-fresh/15 p-5 flex items-center gap-4 hc-panel">
                            <div class="w-16 h-16 rounded-2xl bg-nyakola-paper p-1.5 border border-nyakola-forest/10 shrink-0">
                                <img
                                    :src="demoTemp > 48 ? @js(asset('images/nyakola/bara_surprised.webp')) : @js(asset('images/nyakola/bara_happy.webp'))"
                                    alt="Reaksi Bara terhadap suhu panel"
                                    fetchpriority="high"
                                    decoding="async"
                                    class="w-full h-full object-contain select-none"
                                >
                            </div>
                            <div class="text-xs leading-relaxed text-nyakola-forest hc-ink">
                                <strong class="block text-nyakola-fresh mb-0.5" x-text="demoTemp > 48 ? 'Bara: Panas berlebih menurunkan tegangan!' : 'Bara: Suhu terjaga, konversi cahaya optimal!'"></strong>
                                <span x-text="demoTemp > 48 ? 'Pada suhu ' + demoTemp + '°C, getaran termal silikon memangkas tegangan Voc sehingga daya turun menjadi ' + demoWatt + ' W.' : 'Geser suhu ke kanan (>50°C) untuk melihat mengapa atap seng panas justru melemahkan panel.'"></span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs font-bold text-nyakola-forest hc-ink">
                                <span>Geser Suhu Permukaan Sel</span>
                                <span class="font-mono" :class="demoTemp > 48 ? 'text-rose-700' : 'text-nyakola-fresh'" x-text="demoTemp + ' °C'"></span>
                            </div>
                            <input type="range" min="25" max="75" step="1" x-model.number="demoTemp" aria-label="Simulasi cepat suhu panel surya" class="w-full accent-nyakola-forest">
                            <div class="w-full h-2.5 rounded-full bg-nyakola-mint overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-200" :class="demoTemp > 48 ? 'bg-amber-500' : 'bg-nyakola-fresh'" :style="'width:' + Math.round((demoWatt / 320) * 100) + '%'"></div>
                            </div>
                        </div>

                        <div class="pt-2 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2 text-nyakola-forest/75 hc-muted">
                                <x-nyakola-art name="raka-ready" alt="Raka" class="w-7 h-7" />
                                <span>Lab penuh punya kontrol 3D 360° & AI</span>
                            </div>
                            <a href="{{ url('/modul/solar-cell-photovoltaic/simulasi') }}" class="font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">
                                Buka Studio 3D Penuh →
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4 Pillars of Inclusive STEM --}}
            <div class="mt-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div data-aos="fade-up" data-aos-delay="0" class="nyakola-surface-mint nyakola-card-lift rounded-3xl p-6 space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">01 • Bebas Hafalan Buta</span>
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Deteksi Miskonsepsi CBM</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Membedakan paham sejati, menebak beruntung, dan keliru yang terasa yakin.</p>
                </div>
                <div data-aos="fade-up" data-aos-delay="70" class="nyakola-surface nyakola-card-lift rounded-3xl p-6 space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">02 • Kontekstual Nusantara</span>
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Kasus Sehari-hari</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Dari arus kas warung, irigasi sawah, hingga kelistrikan Posyandu desa.</p>
                </div>
                <div data-aos="fade-up" data-aos-delay="140" class="nyakola-surface-mint nyakola-card-lift rounded-3xl p-6 space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">03 • Visual & Lab 3D</span>
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Eksperimen Tanpa Alat Mahal</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Bisa dijalankan di browser sekolah maupun daerah 3T tanpa berlangganan.</p>
                </div>
                <div data-aos="fade-up" data-aos-delay="210" class="nyakola-surface nyakola-card-lift rounded-3xl p-6 space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">04 • Ekosistem Pendidik</span>
                    <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">Studio Guru & Mentor</h3>
                    <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">Guru bebas menambah modul fisika, matematika, atau teknik tanpa koding.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- INTERACTIVE TIGA SAHABAT CHARACTER STAGE (RAKA, ARU, BARA) --}}
    <section id="tiga-sahabat" class="py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 space-y-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div data-aos="fade-up" class="max-w-2xl space-y-3">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Falsafah Nyakola & Trilogi Ki Hajar Dewantara</span>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">
                        Berkenalan dengan Raka, Aru, dan Bara
                    </h2>
                    <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
                        Pilih salah satu sahabat fauna Nusantara di bawah ini dan klik ekspresinya untuk melihat bagaimana mereka mendampingimu menaklukkan STEM.
                    </p>
                </div>

                {{-- Character Selector Pills --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        data-aos="zoom-in"
                        data-aos-delay="0"
                        @click="activeMascot = 'raka'; activePoseIdx = 0"
                        :class="activeMascot === 'raka' ? 'bg-nyakola-forest text-nyakola-yellow shadow-md' : 'nyakola-surface text-nyakola-forest hover:bg-nyakola-mint'"
                        class="inline-flex items-center gap-2.5 pl-2 pr-4 py-2 rounded-full text-xs font-bold transition"
                    >
                        <x-nyakola-art name="raka-main" alt="Raka" loading="lazy" class="w-7 h-7 rounded-full bg-nyakola-cream" />
                        <span>Raka (Komodo)</span>
                    </button>
                    <button
                        type="button"
                        data-aos="zoom-in"
                        data-aos-delay="80"
                        @click="activeMascot = 'aru'; activePoseIdx = 0"
                        :class="activeMascot === 'aru' ? 'bg-nyakola-forest text-nyakola-yellow shadow-md' : 'nyakola-surface text-nyakola-forest hover:bg-nyakola-mint'"
                        class="inline-flex items-center gap-2.5 pl-2 pr-4 py-2 rounded-full text-xs font-bold transition"
                    >
                        <x-nyakola-art name="aru-main" alt="Aru" loading="lazy" class="w-7 h-7 rounded-full bg-nyakola-cream" />
                        <span>Aru (Cendrawasih)</span>
                    </button>
                    <button
                        type="button"
                        data-aos="zoom-in"
                        data-aos-delay="160"
                        @click="activeMascot = 'bara'; activePoseIdx = 0"
                        :class="activeMascot === 'bara' ? 'bg-nyakola-forest text-nyakola-yellow shadow-md' : 'nyakola-surface text-nyakola-forest hover:bg-nyakola-mint'"
                        class="inline-flex items-center gap-2.5 pl-2 pr-4 py-2 rounded-full text-xs font-bold transition"
                    >
                        <x-nyakola-art name="bara-main" alt="Bara" loading="lazy" class="w-7 h-7 rounded-full bg-nyakola-cream" />
                        <span>Bara (Badak Jawa)</span>
                    </button>
                </div>
            </div>

            {{-- Active Interactive Character Spotlight Card --}}
            <div data-aos="fade-up" data-aos-duration="650" class="nyakola-surface rounded-[2.5rem] p-6 sm:p-10 lg:p-12 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-5 flex flex-col items-center space-y-5">
                    <div class="w-full h-64 sm:h-72 rounded-[2rem] bg-nyakola-mint/65 border border-nyakola-fresh/15 flex items-center justify-center p-6 relative overflow-hidden hc-panel">
                        <img :src="currentPose.img" :alt="currentMascot.name" loading="lazy" decoding="async" class="w-48 h-48 sm:w-56 sm:h-56 object-contain select-none transition-all duration-300 nyakola-float-soft">
                    </div>

                    {{-- Pose / Expression Switcher --}}
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <template x-for="(pose, idx) in currentMascot.poses" :key="idx">
                            <button
                                type="button"
                                @click="activePoseIdx = idx"
                                :class="activePoseIdx === idx ? 'bg-nyakola-yellow text-nyakola-forest font-extrabold border-nyakola-forest/30' : 'bg-nyakola-cream/80 text-nyakola-forest/80 border-nyakola-forest/10 hover:bg-nyakola-mint'"
                                class="px-3.5 py-1.5 rounded-full border text-[11px] font-semibold transition"
                                x-text="pose.label"
                            ></button>
                        </template>
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-6">
                    <div class="space-y-2">
                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh" x-text="currentMascot.origin"></span>
                        <h3 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink" x-text="currentMascot.name"></h3>
                        <p class="text-sm font-semibold text-nyakola-fresh" x-text="currentMascot.tagline"></p>
                    </div>

                    <div class="p-5 rounded-2xl bg-nyakola-cream border-l-4 border-nyakola-yellow text-sm text-nyakola-forest italic leading-relaxed hc-panel">
                        "<span x-text="currentPose.quote"></span>"
                    </div>

                    <p class="text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-muted" x-text="currentMascot.bio"></p>

                    <div class="pt-3 border-t border-nyakola-forest/10 flex flex-wrap items-center justify-between gap-4">
                        <span class="text-xs font-bold text-nyakola-forest/70 hc-muted" x-text="currentMascot.where"></span>
                        <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full nyakola-btn-secondary text-xs">
                            <span>Belajar Bersama Mereka</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- CRACK THE EGG: INCLUSIVE STEM CONTEXT --}}
    <section id="mengupas-masalah" class="py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="rounded-[2.5rem] bg-nyakola-forest text-nyakola-cream p-8 sm:p-12 lg:p-16 grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                <div data-aos="fade-right" data-aos-duration="700" class="lg:col-span-6 space-y-6">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-nyakola-cream p-1.5 shadow-md shrink-0">
                            <x-nyakola-art name="raka-observing" alt="Raka meneliti masalah STEM Indonesia" loading="lazy" class="w-full h-full" />
                        </div>
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-yellow">SDG 4 • Mengupas Krisis STEM (Crack The Egg)</span>
                    </div>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-white leading-tight">
                        Mengatasi Lubang Pemahaman STEM yang Sering Tersembunyi
                    </h2>
                    <p class="text-sm sm:text-base text-nyakola-mint/85 leading-relaxed">
                        Skor literasi matematika dan sains pelajar Indonesia tertinggal bukan karena kurang mampu, melainkan karena metode belajar yang melompat langsung ke rumus abstrak serta mahalnya akses alat praktikum.
                    </p>
                    <p class="text-sm sm:text-base text-nyakola-mint/85 leading-relaxed">
                        NYAKOLA dirancang terbuka untuk seluruh rumpun STEM (Matematika Terapan, Fisika, Mekatronika, Kendali). Sebagai pembuka, genre modul perdana kami berkolaborasi dengan semangat vokasi <strong>Polman Bandung – RESD</strong> menghadirkan simulasi 3D Energi Terbarukan & Transisi Bersih.
                    </p>
                </div>

                <div class="lg:col-span-6 space-y-4">
                    <div data-aos="fade-up" data-aos-delay="0" class="p-6 rounded-3xl bg-white/[0.06] border border-nyakola-mint/15 space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Lapisan 01 • Ilusi Pemahaman</span>
                        <h3 class="font-display font-bold text-lg text-white">Menjebak Hafalan Lewat Confidence-Based Marking</h3>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            Sistem membaca tingkat keyakinan siswa pada setiap jawaban sehingga miskonsepsi yang diyakini benar langsung ditangani sebelum menjadi lubang fondasi.
                        </p>
                    </div>
                    <div data-aos="fade-up" data-aos-delay="90" class="p-6 rounded-3xl bg-white/[0.06] border border-nyakola-mint/15 space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Lapisan 02 • Ketimpangan Akses Lab</span>
                        <h3 class="font-display font-bold text-lg text-white">Laboratorium Virtual 3D Gratis untuk Semua Sekolah</h3>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            Membawa simulasi perangkat teknik berstandar industri ke laptop sekolah negeri maupun daerah 3T tanpa biaya langganan.
                        </p>
                    </div>
                    <div data-aos="fade-up" data-aos-delay="180" class="p-6 rounded-3xl bg-white/[0.06] border border-nyakola-mint/15 space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Lapisan 03 • Kemandirian Pendidik</span>
                        <h3 class="font-display font-bold text-lg text-white">Studio Authoring Multi-Rumpun Tanpa Koding</h3>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            Guru matematika, fisika, maupun kejuruan dapat menyusun bab materi, soal bermiskonsepsi, dan kalkulator visual dinamis sendiri.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FEATURED MODULES SHOWCASE --}}
    <section id="modul-unggulan" class="py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div data-aos="fade-up" class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                <div class="max-w-2xl space-y-3">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Jalur Unggulan Pertama • Energi Terbarukan & Sistem Kelistrikan</span>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">
                        {{ $featuredModules->count() }} Modul Lab Interaktif Pembuka Ekosistem STEM NYAKOLA
                    </h2>
                </div>
                <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-nyakola-fresh hover:text-nyakola-forest transition shrink-0">
                    <span>Jelajahi Seluruh Rumpun STEM ({{ $stats['published_modules'] + $stats['roadmap_modules'] }} Modul)</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-10">
                @foreach($featuredModules as $mod)
                    <article data-aos="fade-up" data-aos-delay="{{ $loop->index * 120 }}" class="nyakola-surface nyakola-card-lift rounded-[2.25rem] p-8 sm:p-10 flex flex-col justify-between space-y-7">
                        <div class="space-y-5">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">
                                    {{ $mod->code }} • {{ $mod->category }}
                                </span>
                                <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">
                                    {{ $mod->chapters->count() }} Bab + {{ $mod->engine_type === 'interactive_diagram' ? 'Diagram Lab' : 'Lab 3D' }}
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
                                @if($mod->engine_type === 'solar_pv_3d')
                                    Hulu: Konversi Fotovoltaik
                                @elseif($mod->engine_type === 'battery_ess_3d')
                                    Hilir: Penyimpanan &amp; BMS
                                @else
                                    Simulasi Interaktif: {{ $mod->category }}
                                @endif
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

    {{-- COMMUNITY & EDUCATOR CALLOUTS --}}
    <section class="py-12 lg:py-16">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div data-aos="fade-up" data-aos-delay="0" class="nyakola-surface-mint nyakola-card-lift rounded-[2.25rem] p-8 sm:p-10 flex flex-col justify-between space-y-6">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Komunitas Terbuka • Bersama Aru</span>
                        <x-nyakola-art name="aru-digital" alt="Aru dengan Laptop" loading="lazy" class="w-14 h-14" />
                    </div>
                    <h3 class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">Balai Karsa: Forum Diskusi STEM Lintas Sekolah</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Tanyakan konsep matematika, fisika, proyek energi terbarukan, atau usulkan topik modul baru—dilengkapi ringkasan diskusi AI dan verifikasi mentor.
                    </p>
                </div>
                <div>
                    <a href="{{ url('/balai-karsa') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">
                        <span>Kunjungi Balai Karsa ({{ $stats['forum_threads'] }} Topik)</span>
                    </a>
                </div>
            </div>

            <div data-aos="fade-up" data-aos-delay="100" class="nyakola-surface nyakola-card-lift rounded-[2.25rem] p-8 sm:p-10 flex flex-col justify-between space-y-6">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Untuk Guru & Dosen Vokasi</span>
                        <x-nyakola-art name="raka-teaching" alt="Raka Mengajar" loading="lazy" class="w-14 h-14" />
                    </div>
                    <h3 class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">Susun Modul STEM & Pantau Peta Miskonsepsi</h3>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Tulis bab materi, ubah bank soal CBM, dan ekspor laporan diagnostik kelas dalam format CSV kapan saja.
                    </p>
                </div>
                <div>
                    <a href="{{ route('tentang') }}" class="inline-flex items-center gap-2 text-sm font-bold text-nyakola-forest hover:text-nyakola-fresh transition hc-ink">
                        <span>Pelajari Landasan Riset & Pedagogi →</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
