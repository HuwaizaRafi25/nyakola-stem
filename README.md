# NYAKOLA

Belajar STEM SMA dari nol sampai paham, gratis.

NYAKOLA adalah platform belajar Science, Technology, Engineering, dan Mathematics untuk siswa SMA/sederajat di Indonesia. Setiap modul membawa siswa dari cek awal, materi, studio 3D, dan misi mandiri sampai evaluasi. Setelah itu siswa membuktikan pemahamannya lewat Ujian Ketuntasan dengan soal acak, lalu uji ingatan beberapa hari kemudian. NYAKOLA tidak dirancang untuk lulus tes tertentu. Tujuannya membentuk pelajar yang paham, jujur pada dirinya, tekun, dan mau membantu teman.

## Untuk siapa dan apa yang bisa dilakukan

### Siswa

- Memilih modul per kelas (10–12) dan rumpun. Setiap kartu modul menunjukkan isinya dengan ilustrasi.
- Mengikuti satu langkah jelas di setiap saat ("Langkahmu sekarang"). Kemajuan tersimpan otomatis.
- Membuktikan konsep di Studio 3D setiap topik atau bab: amati dan tebak, Uji A, Uji B, bandingkan, misi mandiri, refleksi. Studio dipandu video pengiring tim atau Panduan Aru, dan Bara menemani dengan membaca keadaan studio.
- Menandai *seberapa yakin* pada setiap jawaban. Jawaban yang yakin tapi keliru ditandai agar diluruskan.
- Tangga penguasaan **Mulai → Paham → Tuntas → Kokoh**.
- Latihan Asah dengan pembahasan langsung. Soal latihan buatan AI menyesuaikan bentuk soal yang paling membantu siswa.
- Penguasaan per topik diperkirakan dari setiap jawaban dan tingkat keyakinannya (Bayesian Knowledge Tracing, dihitung di server tanpa API berbayar). Latihan Asah memprioritaskan topik yang lemah, kartu *Diuji ulang* di dasbor mengikuti jadwal ulang tiap topik, dan Bara di Studio mengetahui bab mana yang perlu diluruskan.
- Tetes, runtut harian dengan hari jeda, target harian, lencana karakter, dan Papan Pekan yang bisa dimatikan.
- Balai Karsa untuk bertanya dan menjawab, serta Ruang Bersama untuk sesi belajar video terjadwal.
- Profil dan tautan **pendamping** baca-saja untuk orang tua atau kakak.

### Mentor

- Studio Modul: pilih slot kurikulum → identitas dan ilustrasi → unggah paket (diperiksa otomatis: struktur, fungsi jembatan, dan langkah studio tiap topik) → materi pendalaman → bank soal (formulir atau draf AI) → ajukan.
- Meninjau soal buatan AI sebelum dipakai di ujian, dan menambah soal sendiri ke bank modulnya.

### Admin

- Menerbitkan modul yang memenuhi syarat wajib, mengelola pengguna, memoderasi Balai Karsa dan laporan Ruang Bersama.

## Isi saat ini

Kelas 10 lengkap untuk keempat rumpun (18 modul topik), ditambah dua modul bab untuk kelas 11 dan 12. Ke-20 modul ini adalah modul resmi buatan tim: adegan khusus, misi yang diperiksa server, dan video pengiring atau Panduan Aru. Modul buatan mentor memakai mesin dan tampilan yang sama, tanpa badge pembeda di halaman siswa. Kolom `is_flagship` hanya penanda teknis internal untuk modul resmi.

| Modul | Kode | Rumpun | Bentuk | Bank soal |
| --- | --- | --- | --- | --- |
| Besaran dan Pengukuran | S10-01 | Sains | paket 3 topik + studio 3D | 100 |
| Vektor | S10-02 | Sains | paket 3 topik + studio 3D | 100 |
| Kinematika Gerak | S10-03 | Sains | paket 3 topik + studio 3D | 100 |
| Hukum Newton | S10-04 | Sains | paket 3 topik + studio 3D | 100 |
| Computational Thinking | T10-01 | Teknologi | paket 3 topik + studio 3D | 100 |
| Algoritma Dasar | T10-02 | Teknologi | paket 3 topik + studio 3D | 100 |
| Pemrograman Dasar | T10-03 | Teknologi | paket 3 topik + studio 3D | 100 |
| Sistem Bilangan dan Logika Digital | T10-04 | Teknologi | paket 3 topik + studio 3D | 100 |
| Engineering Design Process | E10-01 | Rekayasa | paket 3 topik + studio 3D | 100 |
| Pesawat Sederhana | E10-02 | Rekayasa | paket 3 topik + studio 3D | 100 |
| Mekanisme dan Mesin Dasar | E10-03 | Rekayasa | paket 3 topik + studio 3D | 100 |
| Pengenalan Energi Terbarukan | E10-04 | Rekayasa | paket 3 topik + studio 3D | 100 |
| Eksponen dan Logaritma | M10-01 | Matematika | paket 3 topik + studio 3D | 100 |
| Persamaan dan Pertidaksamaan | M10-02 | Matematika | paket 3 topik + studio 3D | 100 |
| Fungsi dan Grafik | M10-03 | Matematika | paket 3 topik + studio 3D | 100 |
| Trigonometri Dasar | M10-04 | Matematika | paket 3 topik + studio 3D | 100 |
| Statistika Dasar | M10-05 | Matematika | paket 3 topik + studio 3D | 100 |
| Probabilitas Dasar | M10-06 | Matematika | paket 3 topik + studio 3D | 100 |
| Solar Cell | E11-05 | Rekayasa | 5 bab + studio 3D + video pengiring | 100 |
| Battery Energy Storage System | E12-01 | Rekayasa | 5 bab + studio 3D + video pengiring | 101 |

Peta kurikulum lengkap berisi 72 slot modul (`database/data/peta-kurikulum.csv`). Slot yang belum ditulis tidak tampil ke siswa dan bisa diklaim mentor di Studio Modul.

## Menjalankan

### Docker

```bash
docker compose up -d --build
```

Buka `http://localhost:18080`. Container menjalankan migrasi dan seeder secara otomatis. Atur admin pertama lewat `NYAKOLA_ADMIN_EMAIL` dan `NYAKOLA_ADMIN_PASSWORD`. Lihat [DOCKER.md](DOCKER.md).

### Lokal

Butuh PHP 8.3+, Composer, Node.js 20+, dan SQLite atau MySQL.

```bash
composer setup
php artisan migrate:fresh --seed
composer dev
```

Di luar produksi, seeder membuat akun contoh dengan sandi `nyakola2026`: `siswa.baru@nyakola.id`, `siswa.aktif@nyakola.id`, `mentor.ebt@nyakola.id`, `admin@nyakola.id`. Akun contoh tidak dibuat di produksi.

Fitur AI (Bara, soal latihan AI, penilaian uraian) aktif bila `GEMINI_API_KEY` diisi. Tanpa kunci itu, Bara memakai tutor lokal, dan siswa memeriksa uraiannya sendiri dengan jawaban model dan rubrik (uraian itu tidak dihitung ke skor ujian).

### Tes

```bash
php artisan test                 # ±15 detik
php artisan nyakola:bank-check
node tools/browser_check.mjs langkah.json   # buka halaman sebagai peran tertentu dan potret layar
```

## Untuk kontributor

- [AGENTS.md](AGENTS.md): peta kode, aturan yang tidak boleh dilanggar, alur menambah modul.
- [DESIGN.md](DESIGN.md): prinsip desain, kosakata baku, palet, komponen, gamifikasi, dan suara teks.
- [database/data/bank/README.md](database/data/bank/README.md): format dan standar bank soal.
- `resources/module-kit/`: master prompt dan panduan format yang diunduh mentor dari Studio Modul.
- `.claude/skills/`: skill tim yang bisa dibaca agen AI mana pun. `nyakola-arah` (menimbang permintaan dan bukti sebelum klaim), `nyakola-ui`, `nyakola-modul`, dan `nyakola-studio`.

## Teknologi

Laravel 12, Blade, Alpine.js, Tailwind CSS v4 (Vite), Three.js, SQLite/MySQL, Docker. AI opsional lewat Gemini.
