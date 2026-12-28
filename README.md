# NYAKOLA

**Belajar STEM SMA/SMK dari nol sampai paham, gratis.**

| | |
| --- | --- |
| **Live demo** | <https://nyakola-stem-production.up.railway.app> |
| **Repositori** | <https://github.com/HuwaizaRafi25/nyakola-stem> |
| **Kompetisi** | IT Competition 2026 — Cabang Web Development |
| **Tema / subtema** | *Empowering Innovation Through Technology* / Pendidikan dan Literasi |

![Beranda NYAKOLA dengan cuplikan Studio 3D Solar Cell](.github/readme/beranda.png)

**Daftar isi:** [Masalah & solusi](#masalah-dan-solusi) · [Ringkasan](#ringkasan) · [Tampilan](#tampilan-aplikasi) · [Alur belajar](#alur-belajar) · [Fitur utama](#fitur-utama-per-peran) · [Teknologi](#teknologi-dan-pustaka-pihak-ketiga) · [Arsitektur & database](#arsitektur-dan-pengelolaan-data) · [Struktur direktori](#struktur-direktori) · [Prasyarat](#prasyarat-sistem) · [Instalasi lokal](#instalasi-lokal) · [Akun uji juri](#akun-uji-untuk-juri) · [Pengujian](#pengujian-otomatis) · [Tim](#tim)

## Masalah dan solusi

| Masalah | Jawaban NYAKOLA |
| --- | --- |
| Praktikum STEM bergantung pada laboratorium dan alat yang tidak selalu tersedia. | Studio 3D di browser: siswa mengubah variabel, melihat angkanya berubah, lalu menyelesaikan misi. |
| Belajar berhenti di hafalan, dan salah paham yang diyakini benar tidak ketahuan. | Setiap soal meminta tingkat keyakinan. Jawaban *yakin tapi keliru* menahan kelulusan sampai diluruskan. |
| Halaman yang sudah dibaca belum berarti dipahami atau diingat. | Status datang dari bukti: Evaluasi, Ujian Ketuntasan bersoal acak, dan uji ingatan beberapa hari kemudian. |
| Guru sulit melihat konsep mana yang perlu dibahas ulang. | Ruang mentor merangkum miskonsepsi dan soal paling menjebak. |

**Pengguna:** siswa, mentor (guru atau penyusun modul), admin, dan pendamping (orang tua atau kakak).

## Ringkasan

NYAKOLA adalah platform belajar Sains, Teknologi, Rekayasa, dan Matematika (STEM) untuk siswa SMA/SMK/MA sederajat. Aplikasi ini menjawab keterbatasan akses laboratorium fisik sekaligus masalah belajar hafalan dengan menggabungkan eksperimen 3D langsung di browser dan deteksi miskonsepsi berbasis tingkat keyakinan jawaban.

Tiga pendekatan utamanya:

1. **Studio 3D interaktif per topik.** Setiap modul terdiri dari 3 topik terstruktur. Di setiap topik, siswa membaca materi, bereksperimen di Studio 3D (amati dan tebak, Uji A, Uji B, bandingkan, misi mandiri, hingga refleksi), lalu mengerjakan latihan.
2. **Skor keyakinan (*Certainty-Based Marking*).** Di setiap soal, siswa memilih tingkat keyakinan (*Masih ragu*, *Cukup yakin*, atau *Sangat yakin*). Jawaban yang **yakin tapi keliru** langsung menandai miskonsepsi dan menahan kelulusan hingga konsepnya diluruskan.
3. **Kurasi modul terstandar.** Mentor menyusun modul mengikuti peta kurikulum yang runtut, divalidasi otomatis oleh sistem, lalu ditinjau admin sebelum terbit ke siswa.

**Cakupan konten saat ini:** 72 modul terbit (70 modul topik + 2 modul bab) dan 7.311 soal berpembahasan (5.181 soal bank, 2.100 soal paket modul, dan 30 soal modul bab), mengisi penuh seluruh 72 slot peta kurikulum SMA/SMK kelas 10–12.

| Rumpun | Jumlah modul terbit | Cakupan kelas 10–12 |
| --- | ---: | --- |
| Sains | 21 modul | Fisika, Kimia, dan Biologi dari Besaran & Pengukuran, Hukum Newton, Termodinamika, Gelombang, Listrik-Magnet, hingga Fisika Modern, Elektrokimia, & Bioteknologi |
| Teknologi | 15 modul | Computational Thinking, Algoritma, Pemrograman, Sensor & Aktuator, Mikrokontroler, IoT, Artificial Intelligence, Machine Learning, Analisis Data, & Sistem Tertanam |
| Rekayasa | 18 modul | Engineering Design Process, Pesawat Sederhana, Mekanisme, Solar Cell, Energi Angin & Air, Battery ESS, Robotika, Otomasi, Smart Farming, Smart Home, & Sustainable Engineering |
| Matematika | 18 modul | Eksponen & Logaritma, Fungsi, Trigonometri, Statistika, Probabilitas, Matriks, Barisan & Deret, Limit, Turunan, Integral, Optimasi, & Pemodelan Matematika |

## Tampilan aplikasi

Diambil dari instalasi lokal dengan akun contoh.

| Studio 3D: ubah variabel, lihat hasilnya | Ringkasan modul: satu langkah berikutnya |
| --- | --- |
| ![Studio 3D modul Solar Cell](.github/readme/studio.png) | ![Halaman ringkasan modul](.github/readme/modul.png) |
| **Cek awal: memetakan yang sudah diketahui** | **Ruang mentor: ringkasan miskonsepsi** |
| ![Soal Cek awal](.github/readme/cek-awal.png) | ![Ruang mentor](.github/readme/mentor.png) |

<p align="center">
  <img src=".github/readme/ponsel.png" width="260" alt="Studio 3D di layar ponsel 390 px">
  <br><em>Studio yang sama di ponsel.</em>
</p>

## Alur belajar

```mermaid
flowchart LR
    A[Cek awal<br/>tidak dinilai] --> B[3 topik atau N bab<br/>materi, Studio 3D, latihan]
    B --> C{Evaluasi ≥70%<br/>tanpa yakin tapi keliru<br/>dan misi berhasil?}
    C -- belum --> B
    C -- ya --> D([Paham])
    D --> E{Ujian Ketuntasan<br/>20 soal acak, ≥75%}
    E -- belum --> B
    E -- lulus --> F([Tuntas])
    F -- uji ingatan setelah ≥3 hari --> G([Kokoh])
```

Penerbitan modul mentor:

```mermaid
flowchart LR
    M[Mentor menyusun<br/>di Studio Modul] --> V[Pemeriksaan otomatis<br/>ModuleReadiness]
    V -- belum lolos --> M
    V -- lolos --> R[Admin meninjau]
    R -- perlu revisi --> M
    R -- disetujui --> T([Terbit ke siswa])
```

## Fitur utama per peran

### Siswa

- **Alur belajar berurutan:** Cek awal → 3 topik (materi bacaan, Studio 3D dengan panduan Aru, dan latihan) → Evaluasi → Ujian Ketuntasan → uji ingatan berkala setelah minimal 3 hari.
- **Tangga penguasaan:** Mulai → Paham → Tuntas → Kokoh berdasarkan hasil asesmen dan bebas miskonsepsi.
- **Ujian Ketuntasan:** 20 soal acak dari bank soal. Lulus bila skor minimal 75 dan tidak ada jawaban *yakin tapi keliru*.
- **Latihan Asah adaptif:** Latihan dengan pembahasan langsung yang memprioritaskan topik lemah, menggunakan estimasi penguasaan *Bayesian Knowledge Tracing* (BKT) di sisi server.
- **Bara (asisten AI):** Pendamping belajar di studio yang membaca konteks percobaan siswa (memiliki mode cadangan berbasis materi bila kunci API tidak aktif).
- **Motivasi belajar:** Tetes (poin), runtut harian, target harian, lencana, dan Papan Pekan opsional.
- **Belajar bersama:** Forum tanya-jawab Balai Karsa dan sesi terjadwal di Ruang Bersama.
- **Kontrol privasi:** Unduh data pribadi, hapus akun, serta tautan pantau baca-saja untuk orang tua/pendamping.

Pengunjung tanpa akun (tamu) tetap bisa mencoba Cek awal, materi, Studio 3D, dan latihan topik dengan progres tersimpan di sesi.

### Mentor

- **Pendaftaran terverifikasi:** Jalur khusus di `/gabung-mentor` (wajib tautan CV, LinkedIn, atau portofolio) yang masuk antrean persetujuan admin.
- **Studio Modul:** Pilih slot pada peta kurikulum atau buat modul pengayaan di luar peta (kode modul dibuat otomatis agar berurutan dan tidak bentrok), lengkapi identitas untuk menghasilkan prompt otomatis, unggah paket interaktif `.html` 3 topik, pratinjau sebagai siswa, lalu ajukan ke admin.
- **Bank soal berbantuan AI:** Tambah soal manual atau buat draf soal otomatis menggunakan AI; setiap draf AI wajib ditinjau dan disetujui mentor sebelum tampil ke siswa.
- **Ruang Mentor:** Pantauan ringkasan kelas (*Modul saya* dan *Semua modul*), daftar miskonsepsi dan soal paling menjebak yang langsung terhubung ke Studio/Balai Karsa, serta ekspor rekap CSV.
- **Balai Karsa:** Menjawab pertanyaan siswa, memverifikasi jawaban, dan menyematkan diskusi penting.

### Admin

- **Kurasi modul:** Meninjau modul menggunakan daftar periksa (`ModuleReadiness`) yang sama persis dengan Studio Mentor, pratinjau sebagai siswa, menerbitkan modul, atau mengembalikan dengan catatan revisi wajib.
- **Manajemen mentor:** Menyetujui atau menolak pengajuan `/gabung-mentor`, membuat tautan undangan, atau menambahkan akun mentor secara langsung.
- **Pengelolaan platform:** Manajemen pengguna dan peran, moderasi Balai Karsa, serta log aktivitas sistem.

## Teknologi dan pustaka pihak ketiga

Versi diambil dari `composer.lock`, `package-lock.json`, dan referensi CDN yang digunakan pada aplikasi.

| Bagian | Teknologi | Versi | Lisensi |
| --- | --- | --- | --- |
| Bahasa server | PHP | ≥ 8.4.1 | PHP License |
| Kerangka kerja | Laravel | 13.44.1 (`^13.17`) | MIT |
| Konsol interaktif | Laravel Tinker | 3.2.0 | MIT |
| Templating | Blade | Bawaan Laravel | MIT |
| Styling | Tailwind CSS & `@tailwindcss/vite` | 4.3.5 | MIT |
| Interaktivitas | Alpine.js (CDN) | 3.14.3 | MIT |
| Grafis 3D | Three.js (CDN & tertanam di paket modul) | 0.158.0 | MIT |
| Build aset | Vite & `laravel-vite-plugin` | 8.4.0 / 3.2.1 | MIT |
| Database | SQLite (bawaan lokal) / MySQL 8.0 (Docker) | - | Public Domain / GPLv2 |
| Tipografi | Bricolage Grotesque, Plus Jakarta Sans (Google Fonts) | - | SIL OFL 1.1 |
| Pengujian | PHPUnit | 12.5.45 | BSD-3-Clause |
| Alat pengembangan | Pint 1.32.3, Pail 1.3.0, Collision 8.9.6, Faker 1.24.1 | - | MIT |

Integrasi eksternal:

- **Google Gemini API:** Mendukung Bara, pembuatan draf soal AI, dan penilaian uraian. Bersifat layanan berpemilik (*proprietary*); aplikasi tetap berjalan penuh dengan jalur cadangan bila kunci API tidak diisi.
- **Jitsi Meet:** Ruang pertemuan video untuk fitur Ruang Bersama (bawaan `meet.jit.si`).

## Arsitektur dan pengelolaan data

NYAKOLA dibangun dengan arsitektur *server-rendered* Laravel yang memisahkan lapisan permintaan HTTP (`Controllers`), aturan bisnis belajar & penilaian (`Services`), serta utilitas domain (`Support`) agar kode mudah dibaca, diuji, dan dipelihara.

```mermaid
flowchart TD
    B[Browser: Blade + Alpine.js] -->|HTTP + CSRF| R[routes/web.php<br/>auth, role, throttle]
    R --> C[Controllers]
    C --> S[Services: alur topik, penilaian,<br/>BKT, kurasi paket]
    S --> M[Eloquent Models] --> DB[(SQLite / MySQL)]
    S -.opsional, ada cadangan.-> AI[Gemini API]
    C --> V[Tampilan Blade]
    V --> N[Studio modul bab<br/>Three.js di halaman]
    V <-->|postMessage| I[Studio modul topik<br/>iframe ber-CSP sandbox]
```

### Relasi data utama

```mermaid
erDiagram
    users ||--o{ modules : menyusun
    modules ||--o{ chapters : memuat
    modules ||--o{ question_items : "bank soal"
    users ||--o{ user_module_progress : memiliki
    modules ||--o{ user_module_progress : dilacak
    users ||--o{ assessment_attempts : mengerjakan
    modules ||--o{ assessment_attempts : diuji
    users ||--o{ user_topic_masteries : menguasai
    users ||--o{ forum_threads : bertanya
    forum_threads ||--o{ forum_replies : dijawab
    users ||--o{ tetes_events : memperoleh
```

Database disertakan sebagai [migrasi](database/migrations/) dan [seeder](database/seeders/) beserta [data kurikulum dan bank soal](database/data/); satu perintah `php artisan migrate --seed` membangunnya lengkap.

Prinsip teknis dan efisiensi utama:

- **Isolasi adegan paket:** Paket HTML modul topik dijalankan di dalam iframe ber-CSP `sandbox allow-scripts allow-modals`, sehingga tidak dapat mengakses cookie maupun DOM utama.
- **Proteksi kunci jawaban:** `PackageScene` memisahkan kunci jawaban sebelum paket dikirim ke browser; pembahasan baru dikirim setelah siswa mengirimkan jawaban.
- **Penilaian & algoritma di server:** Validasi langkah topik (`TopicFlow`), verifikasi misi (`MissionCheck`), perhitungan skor keyakinan CBM (`AssessmentService`), dan pembaruan estimasi penguasaan BKT dieksekusi di server untuk mencegah manipulasi sisi klien.
- **Keamanan & pembatasan laju:** Middleware `role` memisahkan akses `student`, `mentor`, dan `admin`, dilengkapi `throttle` pada autentikasi, pengiriman jawaban, dan permintaan AI.
- **Pengelolaan database terstruktur:** Skema migrasi dikelompokkan menurut domain (pengguna & lamaran mentor, kurikulum & paket modul 3 topik, bank soal & riwayat asesmen/CBM, forum Balai Karsa & Ruang Bersama, serta log aktivitas), dengan seeder idempoten yang mendukung SQLite maupun MySQL.

## Struktur direktori

```text
nyakola-stem/
├── app/
│   ├── Http/Controllers/    # Pengendali request per fitur: belajar, asesmen, forum, mentor, admin
│   ├── Http/Middleware/     # Pembatasan akses berbasis peran (student, mentor, admin)
│   ├── Models/              # Model Eloquent dan relasi data
│   ├── Services/            # Logika inti: alur topik, CBM/BKT, inspeksi paket, kurasi, AI
│   └── Support/             # Utilitas domain: peta kurikulum, prompt modul, label antarmuka
├── config/nyakola.php       # Konfigurasi khusus NYAKOLA
├── database/
│   ├── data/                # Peta 72 slot kurikulum, bank soal, dan data Cek awal
│   ├── migrations/          # Skema tabel database
│   └── seeders/             # Seeder modul resmi, bank soal, dan akun uji
├── docker/                  # Konfigurasi Caddy dan entrypoint kontainer
├── public/                  # Aset publik, skrip studio, ilustrasi
├── resources/
│   ├── nyakola-*-{10,11,12}/ # 70 paket modul interaktif kelas 10–12 per rumpun
│   ├── module-kit/          # Panduan dan prompt penyusunan modul untuk mentor
│   ├── css/, js/            # Sumber Tailwind CSS dan jembatan komunikasi Studio 3D
│   └── views/               # Template Blade terkelompok per peran dan fitur
├── routes/web.php           # Definisi seluruh rute aplikasi
├── tests/                   # Pengujian otomatis (Feature dan Unit)
└── tools/                   # Skrip bantu validasi modul
```

Dokumentasi pendukung: [DESIGN.md](DESIGN.md) (panduan desain antarmuka) dan [Format Bank Soal](database/data/bank/README.md).

## Prasyarat sistem

- **PHP 8.4.1 atau lebih baru** (diperlukan oleh dependensi Symfony pada `composer.lock`).
- **Ekstensi PHP:** `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `mbstring`, `openssl`, `pdo_sqlite` (atau `pdo_mysql`), `session`, `tokenizer`, `xml`, `xmlwriter`.
- **Composer 2.**
- **Node.js 22.13 atau lebih baru** beserta npm.
- **Database:** SQLite (bawaan untuk instalasi lokal cepat) atau MySQL 8.0.
- **Koneksi internet** saat menjalankan aplikasi (untuk memuat Alpine.js, Three.js, dan font dari CDN).

## Instalasi lokal

**1. Clone repositori**

```bash
git clone https://github.com/HuwaizaRafi25/nyakola-stem.git
cd nyakola-stem
```

**2. Pasang dependensi backend dan frontend**

```bash
composer install
npm install
```

**3. Salin konfigurasi lingkungan dan buat application key**

```bash
cp .env.example .env
php artisan key:generate
```

*(Di Command Prompt Windows, gunakan `copy .env.example .env`.)*

**4. Sesuaikan berkas `.env`**

> **Penting:** set `NYAKOLA_SEED_SAMPLES=true` **sebelum** menjalankan migrasi & seeder pada langkah 5 agar akun uji siswa dan mentor ikut dibuat.

| Variabel | Rekomendasi evaluasi | Keterangan |
| --- | --- | --- |
| `NYAKOLA_SEED_SAMPLES` | `true` | Membuat akun uji siswa/mentor dan sampel aktivitas kelas untuk pengujian. *(Pada lingkungan produksi non-evaluasi, ubah ke `false`.)* |
| `QUEUE_CONNECTION` | `sync` | Menjalankan proses langsung tanpa perlu menyalakan *queue worker* terpisah. |
| `DB_CONNECTION` | `sqlite` | Ubah ke `mysql` dan isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` bila memakai MySQL. |
| `APP_URL` | `http://localhost:8000` | Sesuaikan bila memakai port atau domain lain. |
| `MAIL_MAILER` | `log` | Email dicatat ke log aplikasi tanpa perlu konfigurasi SMTP. |
| `NYAKOLA_ADMIN_EMAIL`, `NYAKOLA_ADMIN_PASSWORD` | kosongkan di lokal *(wajib diisi di produksi)* | Bila kosong pada mode lokal (`APP_ENV=local`), akun admin bawaan otomatis dibuat. Pada server produksi/deploy, isi kredensial admin secara eksplisit sebelum seeding. |
| `GEMINI_API_KEY` | opsional | Tanpa kunci API, Bara memakai mode cadangan berbasis materi dan soal uraian menggunakan pengecekan mandiri dengan jawaban model. |

**5. Jalankan migrasi dan seeder**

```bash
php artisan migrate --seed
```

Pilih `yes` bila Laravel menanyakan pembuatan berkas `database/database.sqlite`. Jalankan perintah ini sekali pada database kosong.

**6. Build aset frontend dan jalankan server**

```bash
npm run build
php artisan serve
```

Buka <http://localhost:8000> di browser.

### Opsi menjalankan via Docker

Memerlukan Docker dengan Compose v2. Demi keamanan, `APP_KEY` tidak disimpan permanen di repositori; buat berkas `compose.override.yaml` di root proyek:

```yaml
services:
  app:
    environment:
      APP_KEY: "base64:GANTI_DENGAN_HASIL_OPENSSL"
      NYAKOLA_SEED_SAMPLES: "true"
      NYAKOLA_ADMIN_EMAIL: admin@nyakola.id
      NYAKOLA_ADMIN_PASSWORD: nyakola2026
```

Ganti nilai `APP_KEY` dengan `base64:` diikuti keluaran `openssl rand -base64 32`, lalu jalankan:

```bash
docker compose up -d --build
```

Aplikasi dapat diakses di <http://localhost:18080> (migrasi dan seeder berjalan otomatis). Jangan *commit* berkas `compose.override.yaml`.

### Pemecahan masalah umum

| Gejala | Solusi |
| --- | --- |
| Akun siswa atau mentor tidak bisa masuk | Pastikan `NYAKOLA_SEED_SAMPLES=true` sebelum langkah 5. Jika seeder sudah telanjur jalan, arahkan ke database kosong baru lalu ulangi `php artisan migrate --seed`. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan config:clear`. |
| Error `could not find driver` | Aktifkan ekstensi `pdo_sqlite` atau `pdo_mysql` pada `php.ini`. |
| Gaya tampilan tidak termuat | Jalankan `npm run build` dan pastikan koneksi internet aktif. |
| Port `8000` sedang digunakan | Jalankan `php artisan serve --port=8001` dan sesuaikan `APP_URL`. |

## Akun uji untuk juri

Akun berikut dapat digunakan baik pada **Live Demo** maupun pada **instalasi lokal** (dengan `NYAKOLA_SEED_SAMPLES=true`). Klik tombol **Masuk** di pojok kanan atas, lalu gunakan kata sandi **`nyakola2026`** untuk seluruh akun di bawah:

| Peran | Email | Kegunaan pengujian |
| --- | --- | --- |
| Siswa baru | `siswa.baru@nyakola.id` | Mencoba alur perkenalan dan belajar dari nol |
| Siswa aktif | `siswa.aktif@nyakola.id` | Melihat progres belajar kelas 11, riwayat skor, dan Latihan Asah |
| Mentor | `mentor.ebt@nyakola.id` | Mencoba Ruang Mentor, analitik miskonsepsi, dan Studio Modul |
| Admin | `admin@nyakola.id` | Mencoba kurasi modul, antrean lamaran mentor, dan log aktivitas |

**Urutan cepat mencoba aplikasi (±3 menit):**
1. **Sebagai Siswa (`siswa.aktif@nyakola.id`):** Buka salah satu modul di katalog, coba Cek awal dengan pilihan tingkat keyakinan, lalu eksplorasi interaksi 3D di Studio.
2. **Sebagai Mentor (`mentor.ebt@nyakola.id`):** Buka **Ruang mentor** untuk melihat ringkasan miskonsepsi kelas, lalu buka **Susun modul baru** untuk mencoba peta kurikulum dan Studio Modul.
3. **Sebagai Admin (`admin@nyakola.id`):** Buka **Panel admin** untuk melihat daftar periksa kurasi modul, antrean lamaran mentor, serta log aktivitas.

## Pengujian otomatis

```bash
php artisan test
```

Hasil verifikasi terakhir (28 Desember 2026): **537 tes lulus, 0 gagal.** Pengujian berjalan menggunakan database SQLite sementara sehingga tidak mengubah data lokal, dan tidak memerlukan kunci Gemini API.

| Area pengujian | Cakupan utama |
| --- | --- |
| Alur belajar | Urutan 3 topik, penguncian tahap, Cek awal, Evaluasi, serta progres siswa dan tamu |
| Penilaian & algoritma | Perhitungan skor di server, tingkat keyakinan CBM, misi studio, Ujian Ketuntasan, dan BKT |
| Studio & paket modul | Validasi struktur paket 3 topik, pemisahan kunci jawaban adegan, dan halaman Studio |
| Bank soal | Distribusi kunci jawaban dan integritas pemetaan jawaban tersimpan |
| Mentor & Admin | Pengajuan `/gabung-mentor`, undangan, Studio Modul, rekap kelas, penerbitan, dan catatan revisi |
| Komunitas & privasi | Balai Karsa, Ruang Bersama, gamifikasi, serta ekspor dan penghapusan data akun |

Integritas bank soal juga dapat diperiksa terpisah dengan:

```bash
php artisan nyakola:bank-check
```

## Tim

| | |
| --- | --- |
| **Nama tim** | Nyakola |
| **Perguruan tinggi** | Politeknik Manufaktur Bandung |

| Nama | NIM | Peran |
| --- | --- | --- |
| Muhammad Huwaiza Rafi | 225443044 | Ketua Tim, Arsitek Sistem & Full-Stack Developer |
| Anida Putri Jaya | 225443029 | Konsep Produk, Visual Design & Kurikulum Modul |
| Viseila Azrivania Sumarna | 225443052 | UI/UX Flow, Frontend Developer & QA |