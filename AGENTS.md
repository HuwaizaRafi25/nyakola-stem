# AGENTS.md

Panduan untuk siapa pun yang mengerjakan repo ini, manusia maupun agen AI (Claude, Codex, Cursor). Baca bersama [DESIGN.md](DESIGN.md).

## Apa itu NYAKOLA

Platform belajar STEM gratis untuk siswa SMA/sederajat di Indonesia. Siswa belajar modul per kelas (10–12) dan rumpun (Science, Technology, Engineering, Mathematics) sampai benar-benar paham: cek awal, materi, studio 3D, misi, evaluasi, lalu Ujian Ketuntasan dengan soal acak dan uji ingatan beberapa hari kemudian. NYAKOLA tidak dirancang untuk lulus tes tertentu. Tujuannya membentuk pelajar yang paham, jujur pada dirinya, tekun, dan mau membantu teman.

Peran: **siswa**, **mentor** (menyusun modul di Studio Modul), **admin** (kurasi, terbitkan, moderasi), dan **pendamping** (orang tua/kakak, lewat tautan baca-saja dari profil siswa).

## Stack dan perintah

Laravel 12 · PHP 8.3+ · Blade + Alpine.js (CDN) · Tailwind v4 via Vite · SQLite (lokal/tes) atau MySQL · Three.js di paket modul · Gemini (opsional) untuk Bara, soal latihan AI, dan penilaian uraian.

```bash
composer setup                        # pemasangan pertama
php artisan migrate:fresh --seed      # isi ulang: modul resmi, bank soal, akun contoh (di luar produksi)
composer dev                          # server + vite
npm run build                         # WAJIB setelah menambah kelas Tailwind baru di Blade
php artisan test                      # semua tes harus lolos sebelum commit
php artisan nyakola:bank-check        # periksa bank soal di database/data/bank
python tools/normalize_packages.py resources/nyakola-sains-10   # samakan istilah paket modul
```

Akun contoh (hanya bila `NYAKOLA_SEED_SAMPLES=true`, sandi `nyakola2026`): `siswa.baru@`, `siswa.aktif@`, `mentor.ebt@`, `admin@nyakola.id`. Jangan pernah mengaktifkan akun contoh atau `NYAKOLA_DEMO_LOGIN` di server publik.

## Peta kode

| Bagian | Berkas |
| --- | --- |
| Peta kurikulum (72 slot) | `database/data/peta-kurikulum.csv`, `database/seeders/CurriculumSeeder.php`, `app/Support/Curriculum.php` |
| Modul paket (HTML v9.3) | `resources/nyakola-sains-10/*.html`, materi pendalaman `resources/nyakola-sains-10/extra/*.json` |
| Pemutar paket | `app/Http/Controllers/PackagePlayerController.php`, `resources/views/learn/player.blade.php`, `resources/js/package-bridge.js`, `resources/js/package-extra.js`, `resources/css/package-theme.css` |
| Progres paket | `app/Services/PackageProgressService.php` (skor dihitung ulang di server) |
| Modul native (Solar Cell, BESS) | `LearningController`, `resources/views/learn/{overview,chapter,simulation,diagnostic}.blade.php`, materi pendalaman `resources/nyakola-native/extra/<KODE>.json`, video `public/videos/<kode>/` |
| Langkah berikutnya | `app/Services/LearningJourney.php` (satu-satunya sumber) |
| Bank soal dan ujian | `database/data/bank/*.json` + `README.md`, `app/Services/BankImporter.php`, `AssessmentService.php`, `EssayGrader.php`, `QuestionGenerator.php`, `resources/views/assess/*` |
| Penguasaan per topik (BKT + keyakinan) | `app/Services/AdaptiveMasteryService.php` (satu-satunya penulis `user_topic_masteries`), `app/Support/TopicMap.php` (topik soal Cek awal dan Evaluasi modul resmi), `app/Support/Confidence.php` (satu aturan kuadran keyakinan) |
| Gamifikasi | `app/Services/Gamification.php`, `TetesEvent`, `UserBadge`, `LearningDay` |
| Profil, Papan Pekan, pendamping | `ProfileController.php`, `resources/views/profile/*` |
| Ruang Bersama | `StudySessionController.php`, `resources/views/sessions/*`, `config/nyakola.php` (`meet_domain`) |
| Balai Karsa | `ForumController.php`, `resources/views/forum/*` |
| Studio Modul (mentor) | `ModuleStudioController.php`, `ModuleReadiness.php`, `PackageInspector.php`, `PackageImporter.php`, `resources/views/mentor/studio*.blade.php`, `resources/module-kit/` |
| Personalisasi | `app/Support/LearnerProfile.php`, `OnboardingController.php` |
| Ilustrasi kartu modul | `app/Support/ModuleArt.php`, `resources/views/components/module-art.blade.php` |

## Aturan yang tidak boleh dilanggar

1. **Tanpa gimik dan tanpa jalan buntu.** Tidak ada data palsu di akun nyata, tombol tanpa tujuan, atau fitur setengah jadi yang tampil ke siswa. Fitur yang belum siap disembunyikan.
2. **Skor dihitung server.** Jangan mempercayai skor dari browser. Kunci jawaban tidak pernah dikirim ke klien sebelum dinilai (`QuestionItem::toClientArray`).
3. **Tetes idempoten.** Selalu lewat `Gamification::award()` dengan kunci unik per langkah. Staf tidak mendapat tetes.
4. **Seeder aman diulang.** `CurriculumSeeder` dijalankan di setiap deploy (`docker/entrypoint.sh`). Ia tidak boleh menimpa slot yang sudah diklaim mentor atau data siswa. Gunakan `updateOrCreate` dengan kunci stabil.
5. **Soal sungguhan.** Setiap soal bank harus benar secara ilmiah, punya pembahasan, dan pengecoh beralasan. Uraian tanpa `GEMINI_API_KEY` tidak diberi nilai palsu: dikeluarkan dari skor, dan siswa memeriksa sendiri dengan jawaban model dan rubrik.
6. **Satu atmosfer.** Ikuti DESIGN.md: palet, huruf, kosakata, satu tombol kuning per layar, tanpa pustaka tur pihak ketiga, tanpa teks UI berbahasa Inggris.
7. **Rahasia.** Jangan commit `.env`. Jangan menampilkan nilai kunci API di log atau UI.
8. **Waktu WIB.** `APP_TIMEZONE=Asia/Jakarta`. Runtut dan target harian bergantung padanya.

## Menambah modul baru

1. Mentor memilih slot kurikulum di **Studio Modul** (`/mentor/studio/baru`), mengisi identitas, dan memilih ilustrasi.
2. Paket HTML disusun dengan `resources/module-kit/MASTER_PROMPT_NYAKOLA.txt` (baca bagian *STANDAR PLATFORM*), lalu diunggah. `PackageInspector` memeriksanya otomatis.
3. Tulis materi pendalaman (`extra/<berkas>.json`) dan bank soal (`database/data/bank/<KODE>.json`, ≥70 soal tambahan, ≥30% HOTS, ≥5 uraian). Jalankan `php artisan nyakola:bank-check <KODE>`.
4. Ajukan. Admin hanya bisa menerbitkan bila semua syarat wajib di `ModuleReadiness` terpenuhi.
5. Untuk modul resmi yang ikut repo, daftarkan di `CurriculumSeeder::PACKAGES`.

## Jebakan yang sudah pernah terjadi

- Blade: gunakan blok `@php ... @endphp`. Bentuk satu baris `@php(...)` dengan `??=` pernah merusak kompilasi.
- Tailwind: `hidden` bersama `inline-flex` saling menimpa. Untuk elemen yang ditampilkan lewat JS, pakai `style="display:none"`.
- Kelas Tailwind baru tidak muncul sebelum `npm run build`.
- Menyisipkan JS ke HTML paket: pakai `substr_replace` berposisi, bukan `preg_replace` (karakter `$` dan `\` di JS rusak).
- Nama berkas paket berbeda dari slug modul (`kinematika.html` ↔ `kinematika-gerak`). Materi pendalaman dikunci dengan nama berkas.
- Repo memakai LF (`.gitattributes`). Di Windows, tulis berkas dengan `newline='\n'`.
- Folder `docs/` berisi bahan kerja tim dan tidak selalu ikut di-commit. Jangan membuat kode atau tes bergantung padanya.

## Definisi selesai

- `php artisan test` lolos dan `npm run build` berhasil.
- Dicoba di browser sebagai siswa baru, siswa aktif, mentor, admin, dan tamu, di 390 px dan 1440 px.
- Teks mengikuti kosakata DESIGN.md. Tidak ada jalan buntu.
- Dokumentasi diperbarui bila perilaku atau aturan berubah.
