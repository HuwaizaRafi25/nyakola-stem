@extends('layouts.app')
@php
    $title = 'Kebijakan privasi · NYAKOLA';
    $metaDescription = 'Data apa yang disimpan NYAKOLA, untuk apa, siapa yang bisa melihatnya, dan cara mengunduh atau menghapus datamu.';
    $sections = [
        ['id' => 'data', 'label' => 'Data yang disimpan'],
        ['id' => 'guna', 'label' => 'Untuk apa'],
        ['id' => 'lihat', 'label' => 'Siapa yang bisa melihat'],
        ['id' => 'pihak-lain', 'label' => 'Layanan pihak lain'],
        ['id' => 'anak', 'label' => 'Pengguna di bawah 18 tahun'],
        ['id' => 'hak', 'label' => 'Hakmu atas datamu'],
        ['id' => 'simpan', 'label' => 'Penyimpanan dan keamanan'],
        ['id' => 'kontak', 'label' => 'Perubahan dan kontak'],
    ];
@endphp

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
    <header class="max-w-3xl space-y-4" data-aos="fade-up">
        <p class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Berlaku sejak 27 Desember 2026</p>
        <h1 class="font-display font-extrabold text-4xl sm:text-5xl text-nyakola-forest leading-tight hc-ink">Kebijakan privasi</h1>
        <p class="text-base sm:text-lg text-nyakola-forest/80 leading-relaxed hc-muted">Halaman ini menjelaskan data apa yang disimpan NYAKOLA, untuk apa, dan bagaimana kamu bisa melihat, mengunduh, atau menghapusnya.</p>
    </header>

    <section aria-labelledby="ringkas-title" class="mt-8 max-w-3xl rounded-[2rem] bg-nyakola-mint/70 border border-nyakola-fresh/20 p-6 sm:p-8 hc-panel" data-aos="fade-up" data-aos-delay="100">
        <div class="flex items-start gap-4">
            <x-nyakola-art name="raka-ready" alt="" width="64" height="64" class="w-14 h-14 shrink-0 rounded-full bg-white/70" />
            <div class="space-y-3">
                <h2 id="ringkas-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Singkatnya</h2>
                <ul class="space-y-2 text-sm sm:text-base text-nyakola-forest/85 leading-relaxed list-disc pl-5 hc-ink">
                    <li>Kami menyimpan akun dan jejak belajarmu supaya kemajuanmu tidak hilang dan latihanmu pas dengan yang belum kamu kuasai.</li>
                    <li>Tidak ada iklan. Datamu tidak dijual dan tidak dipakai untuk pemasaran.</li>
                    <li>Hasil ujian dan jawabanmu tidak pernah tampil ke siswa lain.</li>
                    <li>Kamu bisa mengunduh semua datamu atau menghapus akunmu kapan saja dari halaman profil.</li>
                </ul>
            </div>
        </div>
    </section>

    <div class="mt-10 grid lg:grid-cols-12 gap-10 items-start">
        <nav aria-label="Isi halaman" class="lg:col-span-3 lg:sticky lg:top-24">
            <h2 class="text-xs font-bold uppercase tracking-wider text-nyakola-forest/60 mb-2 hc-muted">Isi halaman</h2>
            <ul class="grid grid-cols-2 lg:grid-cols-1 gap-1">
                @foreach($sections as $s)
                    <li><a href="#{{ $s['id'] }}" class="flex items-center min-h-11 px-3 rounded-xl text-sm font-semibold text-nyakola-forest/80 hover:bg-nyakola-mint hover:text-nyakola-forest hc-muted">{{ $s['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <article class="lg:col-span-9 max-w-3xl space-y-10 text-nyakola-forest/85 leading-relaxed hc-ink [&_h2]:font-display [&_h2]:font-bold [&_h2]:text-2xl [&_h2]:text-nyakola-forest [&_h2]:mb-3 [&_h3]:font-bold [&_h3]:text-nyakola-forest [&_h3]:mt-4 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_section]:scroll-mt-24">
            <section id="data">
                <h2>Data yang disimpan</h2>
                <h3>Saat kamu mendaftar dan mengisi profil</h3>
                <ul>
                    <li>Nama dan alamat email.</li>
                    <li>Kata sandi, disimpan dalam bentuk acak (hash), sehingga tim pun tidak bisa membacanya.</li>
                    <li>Kelas, rumpun yang kamu pilih, dan target tetes harian.</li>
                    <li>Sekolah dan bio, bila kamu mengisinya. Keduanya tidak wajib bagi siswa.</li>
                    <li>Foto profil berupa gambar maskot yang kamu pilih. NYAKOLA tidak meminta foto dirimu.</li>
                    <li>Waktu kamu menyetujui kebijakan ini.</li>
                </ul>
                <h3>Saat kamu belajar</h3>
                <ul>
                    <li>Jawaban di Cek awal, Evaluasi, Latihan Asah, dan Ujian Ketuntasan, beserta pilihan seberapa yakin.</li>
                    <li>Kemajuan per modul, perkiraan penguasaan per topik, dan jadwal uji ulangnya.</li>
                    <li>Tetes, runtut, hari belajar, dan lencana.</li>
                    <li>Pertanyaan dan jawabanmu di Balai Karsa, percakapanmu dengan Bara, dan sesi Ruang Bersama yang kamu ikuti.</li>
                </ul>
                <h3>Saat kamu melamar sebagai mentor</h3>
                <ul>
                    <li>Nama, email, instansi, bidang yang dikuasai, pengalaman mengajar, alasan bergabung, dan tautan portofolio bila kamu isi.</li>
                    <li>Belum ada akun yang dibuat sampai admin menyetujui.</li>
                </ul>
                <h3>Di perangkatmu</h3>
                <ul>
                    <li>Satu kuki sesi agar kamu tetap masuk dan formulir aman dari pemalsuan.</li>
                    <li>Pilihan aksesibilitas (ukuran huruf, kontras, kurangi gerak) disimpan di penyimpanan peramban.</li>
                    <li>Tidak ada kuki iklan atau pelacak analitik.</li>
                </ul>
            </section>

            <section id="guna">
                <h2>Untuk apa</h2>
                <ul>
                    <li>Menyimpan kemajuanmu secara otomatis dan menunjukkan langkah berikutnya.</li>
                    <li>Memilih soal Latihan Asah dari topik yang masih lemah dan menjadwalkan uji ingatan.</li>
                    <li>Menghitung skor di server, supaya hasil ujian tidak bisa diakali.</li>
                    <li>Mengirim email yang berkaitan dengan akunmu, misalnya atur ulang kata sandi.</li>
                    <li>Membantu mentor melihat konsep yang sering keliru di semua modul terbit, agar bisa dibahas dan materinya diperbaiki.</li>
                </ul>
                <p class="mt-3">Data tidak dipakai untuk iklan, tidak dijual, dan tidak diberikan kepada pihak lain di luar layanan yang disebut di bawah.</p>
            </section>

            <section id="lihat">
                <h2>Siapa yang bisa melihat</h2>
                <ul>
                    <li><strong class="text-nyakola-forest">Kamu</strong> melihat semuanya di dasbor dan profil.</li>
                    <li><strong class="text-nyakola-forest">Siswa lain</strong> hanya melihatmu bila kamu memilih tampil di Papan Pekan: nama, foto maskot, runtut, lencana, dan modul yang sedang kamu pelajari. Pilihan ini mati sampai kamu menyalakannya, dan bisa dimatikan lagi di profil.</li>
                    <li><strong class="text-nyakola-forest">Balai Karsa</strong> bersifat terbuka. Pertanyaan dan jawabanmu tampil dengan namamu. Jangan menulis data pribadi di sana.</li>
                    <li><strong class="text-nyakola-forest">Pendamping</strong> (orang tua atau kakak) hanya bisa melihat kemajuanmu bila kamu membuat tautan pendamping. Tautan itu bisa kamu matikan kapan saja.</li>
                    <li><strong class="text-nyakola-forest">Mentor</strong> melihat nama dan kemajuan siswa hanya di modul yang mereka susun. Dari modul lain, mentor hanya melihat rekap jawaban tanpa nama dan sekolah; di berkas unduhan, namamu diganti kode acak.</li>
                    <li><strong class="text-nyakola-forest">Admin</strong> mengelola akun, moderasi, dan lamaran mentor, sehingga dapat melihat data akun dan isi lamaran.</li>
                </ul>
            </section>

            <section id="pihak-lain">
                <h2>Layanan pihak lain</h2>
                <ul>
                    <li><strong class="text-nyakola-forest">Google Gemini</strong> dipakai bila fitur AI aktif: saat kamu bertanya kepada Bara, saat jawaban uraianmu dinilai, dan saat diskusi Balai Karsa diringkas. Yang dikirim hanya isi yang diperlukan, yaitu pertanyaanmu, jawaban uraianmu, atau isi diskusi yang memang terbuka. Nama dan emailmu tidak dikirim saat bertanya kepada Bara atau saat uraian dinilai.</li>
                    <li><strong class="text-nyakola-forest">Jitsi Meet</strong> dipakai untuk ruang video Ruang Bersama. Ruang dibuka di tab baru dan mengikuti kebijakan Jitsi.</li>
                    <li><strong class="text-nyakola-forest">Google Fonts dan jsDelivr</strong> menyediakan huruf dan sebagian skrip halaman. Perangkatmu terhubung ke layanan itu saat memuat halaman, sehingga mereka dapat melihat alamat IP-mu.</li>
                    <li><strong class="text-nyakola-forest">Layanan email</strong> dipakai untuk mengirim email akun.</li>
                </ul>
            </section>

            <section id="anak">
                <h2>Pengguna di bawah 18 tahun</h2>
                <p>Sebagian besar pengguna NYAKOLA adalah siswa SMA, SMK, dan sederajat. Sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi, data anak di bawah 18 tahun diproses dengan persetujuan orang tua atau wali. Karena itu, saat mendaftar kamu menyatakan bahwa orang tua atau walimu sudah mengizinkan.</p>
                <p class="mt-3">Orang tua atau wali boleh meminta kami menghapus akun anaknya. Cara tercepat adalah membuka profil bersama anak lalu memilih <em>Hapus akun</em>.</p>
            </section>

            <section id="hak">
                <h2>Hakmu atas datamu</h2>
                <ul>
                    <li><strong class="text-nyakola-forest">Melihat dan memperbaiki.</strong> Nama, sekolah, bio, kelas, dan target harian bisa diubah di profil.</li>
                    <li><strong class="text-nyakola-forest">Mengunduh.</strong> Tombol <em>Unduh dataku</em> di profil memberi satu berkas berisi akun dan seluruh jejak belajarmu.</li>
                    <li><strong class="text-nyakola-forest">Menghapus.</strong> Tombol <em>Hapus akun</em> di profil menghapus akunmu beserta kemajuan, jawaban, tetes, lencana, percakapan dengan Bara, serta pertanyaan dan jawabanmu di Balai Karsa. Penghapusan ini tidak bisa dibatalkan.</li>
                    <li><strong class="text-nyakola-forest">Khusus mentor.</strong> Modul yang kamu susun tetap tersedia untuk siswa. Namamu tetap tercatat sebagai penyusun di riwayat modul itu, tanpa email atau data akun lain.</li>
                    <li><strong class="text-nyakola-forest">Menarik izin tampil.</strong> Papan Pekan dan tautan pendamping bisa dimatikan kapan saja.</li>
                </ul>
                @auth
                    <a href="{{ route('profile.show') }}#data-akun" class="mt-5 inline-flex items-center min-h-11 px-6 rounded-full nyakola-btn-secondary text-sm">Buka kontrol data di profil →</a>
                @endauth
            </section>

            <section id="simpan">
                <h2>Penyimpanan dan keamanan</h2>
                <ul>
                    <li>Data disimpan selama akunmu ada, dan dihapus saat akun dihapus. Satu-satunya pengecualian adalah nama mentor dan admin di riwayat modul.</li>
                    <li>Lamaran mentor yang ditolak bisa dihapus admin kapan saja. Lamaran yang disetujui ikut terhapus bersama akunnya.</li>
                    <li>Catatan sistem tentang penghapusan hanya menulis bahwa sebuah akun dihapus, tanpa nama atau email.</li>
                    <li>Kata sandi disimpan sebagai hash, dan halaman masuk serta daftar dibatasi percobaannya untuk mencegah tebakan kata sandi.</li>
                </ul>
            </section>

            <section id="kontak">
                <h2>Perubahan dan kontak</h2>
                <p>Bila kebijakan ini berubah, tanggal di atas ikut diperbarui.</p>
                @if($contactEmail)
                    <p class="mt-3">Pertanyaan atau permintaan tentang data pribadi bisa dikirim ke <a href="mailto:{{ $contactEmail }}" class="font-bold text-nyakola-fresh underline underline-offset-2">{{ $contactEmail }}</a>.</p>
                @else
                    <p class="mt-3">Untuk mengunduh atau menghapus data, pakai tombol di profilmu. Keduanya langsung berjalan tanpa perlu menunggu tim.</p>
                @endif
            </section>
        </article>
    </div>
</div>
@endsection
