@extends('layouts.app')

@section('content')
<article class="max-w-4xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-14">
    <div>
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Kembali ke Beranda</span>
        </a>
    </div>
    <header class="space-y-6 border-b border-nyakola-forest/10 pb-12">
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh block">SDG 4 • Falsafah Nusantara & Sains Pedagogi</span>
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-nyakola-forest leading-tight hc-ink">
            Mengapa Kami Membangun NYAKOLA?
        </h1>
        <p class="text-base sm:text-lg text-nyakola-forest/80 leading-relaxed hc-muted">
            Dalam tradisi masyarakat adat Kampung Naga di Jawa Barat, <strong>nyakola</strong> tidak dimaknai sekadar hadir di ruang kelas atau mengejar nilai angka, melainkan membentuk pribadi yang berilmu, peka terhadap alam, dan bijak membumikan pengetahuannya di masyarakat. NYAKOLA hadir menjawab kesenjangan literasi STEM di Indonesia agar setiap pelajar mendapatkan akses laboratorium visual berkualitas secara merata dan gratis.
        </p>
        <div class="flex flex-wrap items-center gap-4 pt-2">
            <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl nyakola-surface-mint">
                <x-nyakola-art name="raka-main" alt="Raka si Komodo" class="w-10 h-10" />
                <div class="text-xs">
                    <span class="font-bold text-nyakola-forest block hc-ink">Raka si Komodo</span>
                    <span class="text-nyakola-fresh">Ing Ngarsa Sung Tuladha</span>
                </div>
            </div>
            <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl nyakola-surface-mint">
                <x-nyakola-art name="aru-main" alt="Aru si Cendrawasih" class="w-10 h-10" />
                <div class="text-xs">
                    <span class="font-bold text-nyakola-forest block hc-ink">Aru si Cendrawasih</span>
                    <span class="text-nyakola-fresh">Ing Madya Mangun Karsa</span>
                </div>
            </div>
            <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl nyakola-surface-mint">
                <x-nyakola-art name="bara-main" alt="Bara si Badak Jawa" class="w-10 h-10" />
                <div class="text-xs">
                    <span class="font-bold text-nyakola-forest block hc-ink">Bara si Badak Jawa</span>
                    <span class="text-nyakola-fresh">Tut Wuri Handayani</span>
                </div>
            </div>
        </div>
    </header>

    <section class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="font-display font-bold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
                1. Personalisasi Berbasis Bukti Ilmiah, Bukan Mitos VAK
            </h2>
            <div class="w-20 h-20 rounded-2xl bg-nyakola-mint/70 p-2 border border-nyakola-fresh/15 shrink-0">
                <x-nyakola-art name="bara-teaching" alt="Bara memaparkan riset pedagogi" class="w-full h-full" />
            </div>
        </div>
        <p class="text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-muted">
            Banyak platform pendidikan masih mengklasifikasikan siswa berdasarkan gaya belajar Visual–Auditori–Kinestetik (VAK), padahal tinjauan ilmiah oleh <strong>Pashler dkk. (2008)</strong> dan <strong>Rohrer &amp; Pashler (2012)</strong> membuktikan tidak ada dasar empiris bahwa pengotakan tersebut meningkatkan hasil belajar. Metode penyajian seharusnya disesuaikan dengan <em>karakteristik materinya</em>, bukan label semu pada siswanya.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            <div data-aos="fade-up" data-aos-delay="0" class="nyakola-surface nyakola-card-lift rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Vygotsky (1978)</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Zone of Proximal Development</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Pemetaan pemahaman awal dan kalibrasi kedekatan materi memastikan pelajar tidak bosan dengan hal yang terlalu mudah dan tidak frustrasi oleh lompatan rumus.
                </p>
            </div>

            <div data-aos="fade-up" class="nyakola-surface nyakola-card-lift rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Sweller (1988, 2011)</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Cognitive Load &amp; Worked Examples</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Setiap modul dipecah menjadi bab-bab tenang tanpa distraksi, menyajikan analogi lokal dan contoh perhitungan bertahap sebelum tantangan pemecahan kasus.
                </p>
            </div>

            <div data-aos="fade-up" class="nyakola-surface nyakola-card-lift rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Gardner-Medwin (2006)</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Confidence-Based Marking (CBM)</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Menggabungkan kebenaran jawaban dengan tingkat keyakinan siswa agar sistem mampu membedakan pemahaman sejati, tebakan beruntung, dan miskonsepsi kritis.
                </p>
            </div>

            <div data-aos="fade-up" class="nyakola-surface nyakola-card-lift rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ebbinghaus &amp; Zimmerman</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Spaced Repetition &amp; Regulasi Diri</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Rapor email berkala dan ritme belajar berbasis waktu setempat membantu pelajar meninjau kembali konsep kunci sebelum tergerus kurva lupa.
                </p>
            </div>
        </div>
    </section>

    <section class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="font-display font-bold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
                2. Posisi NYAKOLA: Ekosistem STEM Inklusif & Kolaborasi Energi Bersih
            </h2>
            <div class="w-20 h-20 rounded-2xl bg-nyakola-cream p-2 border border-nyakola-forest/10 shrink-0">
                <x-nyakola-art name="raka-observing" alt="Raka mengamati sistem energi" class="w-full h-full" />
            </div>
        </div>
        <div class="nyakola-surface-mint rounded-[2rem] p-8 sm:p-10 space-y-5">
            <p class="text-sm sm:text-base text-nyakola-forest/85 leading-relaxed hc-ink">
                PhET Colorado adalah referensi simulasi sains yang menginspirasi NYAKOLA. Bedanya, NYAKOLA dibangun khusus untuk menuntaskan masalah literasi STEM Indonesia (dari matematika terapan, fisika fluida, mekatronika, hingga sistem energi bersih seperti kolaborasi vokasi <strong>Polman Bandung – RESD Indonesia–Swiss</strong>):
            </p>
            <ul class="space-y-3 text-sm text-nyakola-forest/85 leading-relaxed hc-ink">
                <li class="flex items-start gap-3">
                    <span class="w-2 h-2 rounded-full bg-nyakola-fresh mt-2 shrink-0"></span>
                    <span><strong>Satu Kesatuan Sistem Hulu ke Hilir:</strong> Tidak mengajarkan hukum fisika terpisah, melainkan merangkai konversi fotovoltaik panel surya (Modul 01) langsung ke penyimpanan energi dan proteksi baterai (Modul 02).</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-2 h-2 rounded-full bg-nyakola-fresh mt-2 shrink-0"></span>
                    <span><strong>Sentuhan Manusia & Koreografi Video:</strong> Dilengkapi penjelasan video mentor yang menggerakkan simulasi secara otomatis sebelum siswa mengambil alih kendali penuh.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-2 h-2 rounded-full bg-nyakola-fresh mt-2 shrink-0"></span>
                    <span><strong>Ekosistem Kreator Pendidik:</strong> Memungkinkan dosen dan guru menyusun bab materi, soal ber-tag miskonsepsi, dan skema rumus interaktif tanpa harus menulis kode ulang.</span>
                </li>
            </ul>
        </div>
    </section>

    <section class="space-y-5">
        <div class="w-56 opacity-80">
            <x-nyakola-art name="sulur-flora" alt="Sulur Flora Nusantara" class="w-full h-auto" />
        </div>
        <h2 class="font-display font-bold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
            3. Model Keberlanjutan: Pendidikan Milik Semuanya
        </h2>
        <p class="text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-muted">
            Di tengah tekanan ekonomi rumah tangga, akses terhadap laboratorium belajar bermutu tidak boleh dibatasi biaya langganan mahal. NYAKOLA dirancang gratis tanpa iklan bagi pelajar melalui efisiensi arsitektur teknis (perhitungan fisika dan sintesis audio berjalan langsung di browser klien serta rangkuman AI disimpan dalam cache database) dan skema pendanaan gotong royong melalui dana abadi CSR industri energi terbarukan serta hibah filantropi pendidikan.
        </p>

        <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                <span>Mulai Jelajahi Modul</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
            <div class="inline-flex items-center gap-3 text-xs text-nyakola-forest/75 hc-muted">
                <x-nyakola-art name="aru-proud" alt="Aru bangga" class="w-11 h-11" />
                <span>Gratis & terbuka untuk pelajar Indonesia</span>
            </div>
        </div>
    </section>
</article>
@endsection
