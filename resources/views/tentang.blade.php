@extends('layouts.app')

@section('content')
<article class="max-w-4xl mx-auto px-5 sm:px-8 py-14 lg:py-20 space-y-16">
    <header class="space-y-5 border-b border-nyakola-forest/10 pb-12">
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Falsafah, Sains Pedagogi & Keberlanjutan</span>
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-nyakola-forest leading-tight hc-ink">
            Mengapa Kami Membangun NYAKOLA?
        </h1>
        <p class="text-base sm:text-lg text-nyakola-forest/80 leading-relaxed hc-muted">
            Dalam bahasa Sunda dan tradisi masyarakat adat Kampung Naga, <strong>nyakola</strong> tidak dimaknai sekadar hadir di ruang kelas atau mengejar nilai kognitif semata, melainkan membentuk pribadi yang <em>bener</em> (berintegritas), peka terhadap kelestarian alam, serta mampu menempatkan ilmunya secara bijak di masyarakat.
        </p>
    </header>

    <section class="space-y-6">
        <h2 class="font-display font-bold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
            1. Personalisasi Berbasis Bukti Ilmiah, Bukan Mitos VAK
        </h2>
        <p class="text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-muted">
            Banyak platform pendidikan masih mengklasifikasikan siswa berdasarkan gaya belajar Visual–Auditori–Kinestetik (VAK), padahal tinjauan ilmiah oleh <strong>Pashler dkk. (2008)</strong> dan <strong>Rohrer &amp; Pashler (2012)</strong> membuktikan tidak ada dasar empiris bahwa pengotakan tersebut meningkatkan hasil belajar. Metode penyajian seharusnya disesuaikan dengan <em>karakteristik materinya</em>, bukan label semu pada siswanya.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            <div class="nyakola-surface rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Vygotsky (1978)</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Zone of Proximal Development</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Pemetaan pemahaman awal dan kalibrasi kedekatan materi memastikan pelajar tidak bosan dengan hal yang terlalu mudah dan tidak frustrasi oleh lompatan rumus.
                </p>
            </div>

            <div class="nyakola-surface rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Sweller (1988, 2011)</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Cognitive Load & Worked Examples</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Setiap modul dipecah menjadi bab-bab tenang tanpa distraksi, menyajikan analogi lokal dan contoh perhitungan bertahap sebelum tantangan pemecahan kasus.
                </p>
            </div>

            <div class="nyakola-surface rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Gardner-Medwin (2006)</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Confidence-Based Marking (CBM)</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Menggabungkan kebenaran jawaban dengan tingkat keyakinan siswa agar sistem mampu membedakan pemahaman sejati, tebakan beruntung, dan miskonsepsi kritis.
                </p>
            </div>

            <div class="nyakola-surface rounded-3xl p-7 space-y-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ebbinghaus & Zimmerman</span>
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Spaced Repetition & Regulasi Diri</h3>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Rapor email berkala dan ritme belajar berbasis waktu setempat membantu pelajar meninjau kembali konsep kunci sebelum tergerus kurva lupa.
                </p>
            </div>
        </div>
    </section>

    <section class="space-y-6">
        <h2 class="font-display font-bold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
            2. Konteks Transisi Energi Nasional & Posisi Kami Dibanding PhET
        </h2>
        <div class="nyakola-surface-mint rounded-[2rem] p-8 sm:p-10 space-y-5">
            <p class="text-sm sm:text-base text-nyakola-forest/85 leading-relaxed hc-ink">
                PhET Colorado adalah referensi simulasi sains yang sangat baik dan menjadi inspirasi pengembangan NYAKOLA. Namun, NYAKOLA dirancang menjawab kebutuhan spesifik transisi energi Indonesia menuju <strong>Net Zero Emission 2060</strong> serta mendukung ekosistem vokasi energi terbarukan di <strong>Polman Bandung</strong> (program RESD Indonesia–Swiss):
            </p>
            <ul class="space-y-3 text-sm text-nyakola-forest/85 leading-relaxed hc-ink">
                <li class="flex items-start gap-3">
                    <span class="w-2 h-2 rounded-full bg-nyakola-fresh mt-2 shrink-0"></span>
                    <span><strong>Satu Kesatuan Sistem Hulu ke Hilir:</strong> Tidak mengajarkan hukum fisika terpisah, melainkan merangkai konversi fotovoltai panel surya (Modul 01) langsung ke penyimpanan energi dan proteksi baterai (Modul 02).</span>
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
        <h2 class="font-display font-bold text-2xl sm:text-3xl text-nyakola-forest hc-ink">
            3. Model Keberlanjutan: Pendidikan Milik Semuanya
        </h2>
        <p class="text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-muted">
            Di tengah tekanan ekonomi rumah tangga, akses terhadap laboratorium belajar bermutu tidak boleh dibatasi biaya langganan mahal. NYAKOLA dirancang gratis tanpa iklan bagi pelajar melalui efisiensi arsitektur teknis (perhitungan fisika dan sintesis audio berjalan langsung di browser klien serta rangkuman AI disimpan dalam cache database) dan skema pendanaan gotong royong melalui dana abadi CSR industri energi terbarukan serta hibah filantropi pendidikan.
        </p>

        <div class="pt-4">
            <a href="{{ route('modules.index') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                <span>Mulai Jelajahi Modul</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </a>
        </div>
    </section>
</article>
@endsection
