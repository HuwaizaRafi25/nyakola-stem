# AGENTS.md

Panduan untuk siapa pun yang mengerjakan repo ini, manusia maupun agen AI (Claude, Codex, Cursor, Gemini). Baca bersama [DESIGN.md](DESIGN.md). Alur tinjauan dan pengujian untuk manusia ada di [CONTRIBUTING.md](CONTRIBUTING.md).

## Apa itu NYAKOLA

Platform belajar STEM gratis untuk siswa SMA/SMK/sederajat di Indonesia. Siswa belajar modul per kelas (10–12) dan rumpun (Sains, Teknologi, Rekayasa, Matematika) sampai benar-benar paham: Cek awal, materi, Studio 3D, Misi mandiri, Evaluasi, lalu Ujian Ketuntasan dengan soal acak dan uji ingatan beberapa hari kemudian. NYAKOLA tidak dirancang untuk lulus tes tertentu. Tujuannya membentuk pelajar yang paham, jujur pada dirinya, tekun, dan mau membantu teman.

Peran: **siswa**, **mentor** (menyusun modul di Studio Modul), **admin** (tinjau modul dan lamaran mentor, terbitkan, moderasi), dan **pendamping** (orang tua/kakak, lewat tautan baca-saja dari profil siswa).

## Cara bekerja di repo ini

Mutu NYAKOLA dinilai dari apa yang dialami siswa. Kerjakan tugas sebagai rekan yang ikut menjaga mutu itu.

- **Timbang sebelum mengerjakan.** Bila permintaan bertentangan dengan aturan di bawah, menurunkan mutu yang sudah ada, atau berangkat dari fakta yang keliru, sampaikan temuanmu beserta alasan dan buktinya, tawarkan jalan yang tetap mencapai tujuan pemintanya, lalu kerjakan setelah pemilik repo memutuskan. Skill [`nyakola-arah`](.claude/skills/nyakola-arah/SKILL.md) merinci cara menimbangnya.
- **Mutu hanya naik.** Menyamakan dua bagian berarti menaikkan yang lebih lemah ke tingkat yang lebih kuat. Studio, Bara, video pengiring, label benda, dan materi pendalaman adalah bagian dari mutu itu.
- **Bukti sebelum klaim.** Tulis "selesai", "konsisten", atau "lolos" hanya setelah tes dijalankan dan halamannya dilihat di browser sebagai peran yang terdampak. Laporan selalu menyebut apa yang belum dicek.
- **Bertanya hanya bila jawabannya mengubah hasil.** Untuk keputusan lain, pilih yang paling sesuai pegangan ini, catat alasannya, dan lanjutkan.

Skill tim ada di `.claude/skills/<nama>/SKILL.md` dan bisa dibaca agen mana pun. Baca skill yang cocok sebelum mulai:

| Skill | Kapan |
| --- | --- |
| `nyakola-arah` | permintaan yang menyentuh mutu, aturan, atau fakta yang perlu dicek dulu |
| `nyakola-ui` | membuat atau mengubah halaman, komponen, teks UI, alur, atau gamifikasi |
| `nyakola-modul` | menyusun paket modul, materi pendalaman, atau bank soal |
| `nyakola-studio` | mengubah studio, adegan paket, label benda, video pengiring, atau Panduan Aru |

## Stack dan perintah

Laravel 12 · PHP 8.3+ · Blade + Alpine.js (CDN) · Tailwind v4 via Vite · SQLite (tes) atau MySQL · Three.js · Gemini (opsional) untuk Bara, soal latihan AI, dan penilaian uraian.

```bash
composer setup                        # pemasangan pertama
php artisan migrate:fresh --seed      # isi ulang database lokal: modul resmi, bank soal, akun contoh
composer dev                          # server + vite
npm run build                         # setelah menambah kelas Tailwind baru di Blade
php artisan test                      # ±3 menit; wajib lolos sebelum commit. Lebih cepat bila kelas tes dijalankan paralel lewat --filter
php artisan nyakola:bank-check        # periksa bank soal di database/data/bank
php artisan nyakola:quality-check     # gerbang mutu isi modul; cara membaca: database/data/quality/README.md
php artisan nyakola:slot-check        # 72 slot kurikulum dan akibat seeder pada tiap slot; hanya membaca. Lihat database/data/README.md
python tools/normalize_packages.py resources/nyakola-sains-10   # samakan istilah paket modul
node tools/studio_pass_sets.mjs       # nilai lulus misi; jalankan ulang bila rumus atau rentang misi paket berubah
```

Tes memakai database SQLite berkas sementara per proses. `DatabaseSeeder` diisi sekali, lalu tiap tes berjalan di dalam transaksi yang dibatalkan. Setiap kelas tes yang menyentuh database memakai `use RefreshDatabase;`.

Akun contoh (hanya bila `NYAKOLA_SEED_SAMPLES=true`, sandi `nyakola2026`): `siswa.baru@`, `siswa.aktif@`, `mentor.ebt@`, `admin@nyakola.id`. Akun contoh dan `NYAKOLA_DEMO_LOGIN` hanya untuk lokal dan tes.

## Satu mesin modul

Setiap modul tampil lewat halaman NYAKOLA dengan urutan yang sama: halaman modul → Cek awal → topik atau bab (materi, *Baca lebih dalam*, Studio, 5 soal latihan) → Evaluasi → Ujian Ketuntasan → uji ingatan.

- **Modul topik** (`delivery = package`): 33 modul resmi (18 kelas 10 dan 15 kelas 11) dan semua modul buatan mentor. Ditulis sebagai paket HTML v9.3. `PackageImporter` mengurainya lewat `PackageContent::parse` menjadi satu `Chapter` per topik (`content_json`) beserta soal paket. Materi, soal, dan langkah studio dirender platform dan dinilai server lewat `TopicFlow`. Paket hanya menyumbang adegannya, yang tampil di iframe mode adegan (`PackageScene::url`, CSP sandbox) di dalam Studio NYAKOLA dan dikendalikan lewat `resources/js/package-scene.js`.
- **Modul bab** (`delivery = native`): E11-05 Solar Cell dan E12-01 Battery Energy Storage. Bab dan studio lengkapnya ada di `learn/simulation.blade.php` dan `public/js/nyakola-studio-3d.js`. Keduanya tetap modul bab.
- **Modul resmi** (`is_flagship`) dan **modul mentor**: 35 modul resmi tim (33 modul topik dan 2 modul bab) punya adegan khusus, nilai lulus misi yang diperiksa server, dan video pengiring atau Panduan Aru. Modul mentor disusun lewat Studio Modul. Keduanya memakai mesin dan tampilan yang sama. `is_flagship` murni penanda teknis internal untuk modul resmi: diisi `CurriculumSeeder`, dan dibaca `PackageImporter` untuk memindahkan jawaban siswa saat urutan pilihan berubah. Halaman siswa tidak menampilkan tingkatan modul. Nama penyusun tampil di panel admin.

Targetnya 72 modul sesuai peta kurikulum; 37 paket draf kelas 11–12 tersedia di repo dan belum didaftarkan ke `CurriculumSeeder`.

## Peta kode

| Bagian | Berkas |
| --- | --- |
| Peta kurikulum (72 slot) | `database/data/peta-kurikulum.csv`, `database/seeders/CurriculumSeeder.php` (`PACKAGES`, `FLAGSHIP_LEGACY`), `app/Support/Curriculum.php` |
| Paket modul (HTML v9.3) | `resources/nyakola-<rumpun>-<kelas>/*.html`, materi pendalaman `extra/<berkas>.json`, nilai lulus misi `studio/<berkas>.json` di folder yang sama |
| Urai dan impor paket | `app/Services/PackageInspector.php` (struktur wajib, fungsi jembatan), `app/Services/PackageImporter.php`, `app/Support/PackageContent.php`, `app/Support/JsLiteral.php` |
| Langkah modul topik | `app/Services/TopicFlow.php` (keadaan dan penilaian tiap langkah), `app/Http/Controllers/TopicStepController.php`, `app/Services/MissionCheck.php`, `tools/studio_pass_sets.mjs` |
| Halaman belajar | `LearningController.php` (halaman modul, Cek awal, bab/topik, studio, Evaluasi, Bara), `resources/views/learn/{overview,diagnostic,chapter}.blade.php`, `learn/partials/*` |
| Studio NYAKOLA | modul topik: `learn/topic-studio.blade.php` + `public/js/nyakola-topic-studio.js`; adegan: `PackagePlayerController::package`, `app/Support/PackageScene.php`, `resources/js/package-scene.js`, `resources/css/package-scene.css`, `resources/css/package-theme.css`; modul bab: `learn/simulation.blade.php` + `public/js/nyakola-studio-3d.js`; bersama: `learn/partials/studio-rail.blade.php`, `components/bara-ai-drawer.blade.php`, `public/js/nyakola-studio-look.js` (bahan toon, kontur, `NYAKOLA_STUDIO.label`) |
| Hasil Uji A/B | `app/Support/TrialReading.php`: label dan satuan bahasa Indonesia untuk hasil adegan, baru maupun tersimpan. Kunci yang tampak seperti nama variabel kode tidak ditampilkan |
| Bara | `LearningController::askBaraAi` (Gemini), `app/Services/BaraFallback.php` (mode ringkas tanpa Gemini), `NyakolaSystemService::callGemini` (daftar model, batas waktu, log galat) |
| Video pengiring | `CurriculumSeeder::PACKAGES[...]['videos']` (kunci `topic`, `title`, `src`, `caption`, `video_by`), berkas di `public/videos/<kode>/` |
| Langkah berikutnya | `app/Services/LearningJourney.php` (satu-satunya sumber) |
| Progres | `app/Services/PackageProgressService.php` (modul topik), `user_module_progress` |
| Bank soal dan ujian | `database/data/bank/*.json` + `README.md`, `BankImporter.php`, `AssessmentService.php`, `EssayGrader.php`, `QuestionGenerator.php`, `resources/views/assess/*` |
| Gerbang mutu isi | `app/Services/Quality/*`, garis dasar `database/data/quality/baseline.json`, `tests/Feature/QualityGateTest.php` |
| Soal Cek awal dan Evaluasi modul bab | `database/data/diagnostik/<KODE>.json` (5 soal Cek awal, 10 soal Evaluasi, tiap bab terwakili), `CurriculumSeeder::syncChapterQuestions`, `Module::phaseQuestions()` |
| Urutan pilihan jawaban | `tests/Feature/AnswerKeyBalanceTest.php` (sebaran kunci dan panjang pilihan), `app/Services/SavedAnswerRemapper.php` (memindahkan jawaban tersimpan saat urutan pilihan soal resmi berubah) |
| Gerbang belajar | `app/Support/DiagnosticGate.php` (Cek awal, Ujian Ketuntasan), `TopicFlow::gates` (gembok antartopik dan Evaluasi modul topik, sama untuk siswa dan tamu; progres tamu di sesi server) |
| Penguasaan per topik | `AdaptiveMasteryService.php` (satu-satunya penulis `user_topic_masteries`), `app/Support/TopicMap.php`, `app/Support/Confidence.php` |
| Gamifikasi | `Gamification.php`, `TetesEvent`, `UserBadge`, `LearningDay` |
| Profil, Papan Pekan, pendamping | `ProfileController.php`, `resources/views/profile/*` |
| Privasi | `resources/views/privasi.blade.php`, `users.privacy_consent_at`, `ProfileController::{exportData,destroy}`. Tabel baru berisi data per siswa masuk ke `ProfileController::PERSONAL_TABLES` dan diberi `cascadeOnDelete` ke `users` |
| Ruang Bersama | `StudySessionController.php`, `resources/views/sessions/*`, `config/nyakola.php` (`meet_domain`) |
| Balai Karsa | `ForumController.php`, `resources/views/forum/*` |
| Panel admin | `AdminController.php`, `resources/views/admin/dashboard.blade.php` (terbit hanya lewat `approveModule` + `ModuleReadiness` + pernyataan tinjauan admin; `returnModule` mengembalikan kiriman dengan `modules.revision_note` dan mencatat ke `ModuleHistory`, statusnya *Perlu revisi*) |
| Jalur masuk mentor | `MentorApplicationController.php` (`/gabung-mentor`, antrean dan *Tambah Mentor* di tab `mentor`), `MentorAccountService.php` (satu-satunya pembuat akun mentor dan undangannya), `mentor_applications`. Tautan CV atau portofolio wajib di formulir lamaran. Undangan memakai broker sandi `mentor_invites` (7 hari) |
| Label layar staf | `app/Support/StaffLabel.php`: aksi log, peran, status AI, dan konsep soal dalam bahasa Indonesia. Aksi `logActivity` baru wajib diberi label di sini. Tag seperti `TEMP_PARADOX` hanya untuk pengelompokan, tidak dicetak ke layar |
| Angka kelas di Ruang mentor | `ClassInsights.php`: satu sumber untuk rekap CSV, empat kartu, miskonsepsi, dan hasil ujian. Cakupannya (`?cakupan=saya` atau `semua`) dipilih di `MentorController::insightScope` dan berlaku sama untuk semuanya. Panel admin tidak memakai cakupan ini |
| Slot dan arsip | `CurriculumSeeder::slotConflict`, `SlotAudit.php` (`nyakola:slot-check`), `ModuleArchive.php` (arsipkan dan kembalikan draf), `Module::isArchived`, slot yang dicadangkan `CurriculumSeeder::RESERVED`, `database/data/README.md` |
| Revisi dan kepemilikan modul mentor | `ModuleRevision.php` (salinan, beda, terbit, batal), `ModuleHistory.php` (riwayat, penyusun asal, alih kepemilikan), `Module::{isRevision,editBlock,internal}`, `mentor/partials/{revision-changes,module-history}.blade.php` |
| Server | `DOCKER.md`, `compose.yaml` (volume `nyakola_module_files` untuk `storage/app/modules`), `docker/entrypoint.sh` |
| Teks aman | `app/Support/SafeText.php` (`plain` untuk `{{ }}`/`x-text`, `inline` untuk HTML mentah dan pesan siswa) |
| Studio Modul (mentor) | `ModuleStudioController.php`, `ModuleReadiness.php`, `ExtraMaterial.php`, `app/Support/ModulePrompt.php` (prompt terisi dari Langkah 1), `QuestionGenerator::draft` (draf soal AI), `resources/views/mentor/studio*.blade.php`, `resources/module-kit/` |
| Halaman galat | `resources/views/errors/*` (403/404/419/429 memakai `errors/partials/body`; 500/503 berdiri sendiri) |
| Personalisasi | `app/Support/LearnerProfile.php`, `OnboardingController.php` |
| Ilustrasi kartu modul | `app/Support/ModuleArt.php`, `components/module-art.blade.php`, animasi `ma-*` di `public/css/nyakola.css` |
| Beranda dan hero 3D | `resources/views/welcome.blade.php`, `components/hero-world.blade.php`, `public/js/nyakola-hero-world.js`; pratinjau 2D `public/images/nyakola/hero/*.webp` dibuat ulang dengan `tools/hero_poster.mjs` bila adegan, cahaya, atau kamera berubah |

## Aturan yang tidak boleh dilanggar

1. **Tanpa gimik dan tanpa jalan buntu.** Tidak ada data palsu di akun nyata, tombol tanpa tujuan, atau fitur setengah jadi yang tampil ke siswa. Fitur yang belum siap disembunyikan.
2. **Skor dihitung server.** Skor, jawaban, dan misi bernilai dinilai di server (`TopicFlow`, `MissionCheck`, `AssessmentService`). Kunci jawaban dan pembahasan dikirim ke klien hanya setelah langkahnya dijawab (`Chapter::clientContent`, `TopicFlow::answered`, `QuestionItem::toClientArray`).
3. **Tetes idempoten.** Selalu lewat `Gamification::award()` dengan kunci unik per langkah. Staf tidak mendapat tetes.
4. **Seeder aman diulang.** `CurriculumSeeder` dijalankan di setiap deploy (`docker/entrypoint.sh`). Ia tidak menimpa slot yang sudah diklaim mentor atau data siswa, dan memakai `updateOrCreate` dengan kunci stabil.
5. **Soal sungguhan.** Setiap soal bank benar secara ilmiah, punya pembahasan, dan pengecohnya beralasan. Uraian dinilai Gemini menurut rubrik dan masuk ke skor. Tanpa `GEMINI_API_KEY` atau saat API gagal, uraian dikeluarkan dari skor; siswa memeriksa sendiri dengan jawaban model dan rubrik.
6. **Satu atmosfer.** Ikuti DESIGN.md: palet, huruf, kosakata, satu tombol kuning per layar, tanpa pustaka tur pihak ketiga, teks UI berbahasa Indonesia.
7. **Rahasia tetap rahasia.** `.env` tidak di-commit. Nilai kunci API tidak tampil di log atau UI. Tautan undangan mentor tidak disimpan di log email. Nama siswa hanya tampil ke mentor untuk modul yang ia susun; di rekap modul lain namanya diganti kode.
8. **Waktu WIB.** `APP_TIMEZONE=Asia/Jakarta`. Runtut dan target harian bergantung padanya.
9. **Mutu hanya naik.** Modul bab tetap modul bab; studio, Bara, video pengiring, dan label benda tidak dikurangi demi keseragaman. Yang lebih lemah dinaikkan.

## Menambah modul

1. Mentor memilih slot kurikulum di **Studio Modul** (`/mentor/studio/baru`), atau membuat modul di luar peta dengan kode yang ditetapkan server (`Curriculum::nextCode`), mengisi identitas, dan memilih ilustrasi.
2. Paket HTML disusun lewat chat AI dengan prompt yang terisi otomatis dari Langkah 1 (`resources/module-kit/MASTER_PROMPT_NYAKOLA.txt`, bagian *STANDAR PLATFORM*), lalu diunggah. Berkas di `resources/module-kit/` dibaca guru: jangan menulis perintah terminal atau path repo di sana. `PackageInspector` memeriksa struktur, fungsi jembatan, dan jumlah topik (harus tepat 3); `PackageImporter` menulis satu bab per topik dan soal paket.
3. Materi pendalaman (langkah 2) dan bank soal (langkah 3, target saran kualitas ≥100 soal, ≥30% HOTS, ≥5 uraian) disusun di Studio Modul. Soal bank ditulis lewat *+ Tambah soal* atau dibuat drafnya dengan AI (*Buat draf soal dengan AI*); impor JSON tidak tampil di layar mentor dan hanya dipakai tim lewat `BankImporter` dan seeder; draf berstatus *Perlu ditinjau* dan tidak tampil ke siswa sampai disetujui. Untuk modul resmi, berkasnya ditaruh di `extra/<berkas>.json` dan `database/data/bank/<KODE>.json`, lalu diperiksa dengan `php artisan nyakola:bank-check <KODE>`.
4. Ajukan. Admin hanya bisa menerbitkan bila semua syarat wajib `ModuleReadiness` terpenuhi (termasuk *Studio tiap topik lengkap*) **dan** menyatakan sudah meninjau isinya. Modul bab buatan mentor tidak bisa terbit. Sesudah terbit, mentor hanya bisa mengubahnya lewat **revisi** yang ditinjau admin; versi terbit dan progres siswa tidak berubah sebelum disetujui.
5. Untuk modul resmi yang ikut repo: daftarkan di `CurriculumSeeder::PACKAGES`, jalankan `node tools/studio_pass_sets.mjs resources/<folder>`, lalu `php artisan test --filter=TopicMissionTest`. Langkah adegan, label, dan video ada di skill [`nyakola-studio`](.claude/skills/nyakola-studio/SKILL.md).

## Jebakan yang sudah pernah terjadi

- `strip_tags()` memotong teks sesudah `<=` atau `<3`. Pakai `SafeText` untuk soal, materi, dan pesan siswa.
- Relasi ke `modules` memakai `cascadeOnDelete`, jadi menghapus baris modul ikut menghapus bab, soal, dan progres siswa. Draf disingkirkan lewat `ModuleArchive`; modul terbit diubah lewat `ModuleRevision`.
- Data pengelolaan modul (arsip, revisi, riwayat, penyusun asal, pengajuan) ada di `simulation_config_json`. Buang kunci `Module::INTERNAL_CONFIG` sebelum mengirim kolom itu ke browser, dan jangan menimpa kolomnya utuh.
- `User::where(...)->delete()` dan SQL langsung melewati pencatatan penyusun modul. Hapus akun lewat `$user->delete()`.
- `docker compose down -v` menghapus database dan unggahan mentor.
- Galat di `CurriculumSeeder` membuat server gagal menyala saat deploy. Jalankan `nyakola:slot-check` terhadap database tujuan lebih dulu.
- Draf Mikrohidro (EBT-03) adalah arsip rujukan. Modul resmi E11-07 memakai baris sendiri, dan slotnya ada di `RESERVED` sampai paketnya terdaftar di `PACKAGES`.
- Layout membaca `$title` untuk judul tab. Judul halaman dikirim controller sebagai data `title`; `@section('title')` tidak dibaca. Variabel loop di view bernama lain (`$topicName`), karena `@foreach(... as $title)` menimpa judul tab.
- Blade: pakai blok `@php ... @endphp`. Direktif yang menempel pada kata (`misi@if`) tidak dikenali; beri spasi sebelum `@`.
- Tailwind: `hidden` bersama `inline-flex` saling menimpa. Untuk elemen yang ditampilkan lewat JS, pakai `style="display:none"`. Kelas baru tidak muncul sebelum `npm run build`.
- Flexbox kolom: `flex-1` membuat `h-[...]` diabaikan sehingga tinggi jatuh ke `min-h`. Pasang `flex-1` hanya di breakpoint yang memang membagi ruang (`lg:flex-1`).
- Pengungkap gulir memakai `data-aos` buatan sendiri (DESIGN.md bagian 4). Pustaka AOS dan Lenis sengaja dicabut demi performa dan *kurangi gerak*.
- Menyisipkan JS ke HTML paket: pakai `substr_replace` berposisi, bukan `preg_replace` (karakter `$` dan `\` di JS rusak).
- Nama berkas paket berbeda dari slug modul (`kinematika.html` ↔ `kinematika-gerak`). Materi pendalaman dan nilai lulus misi dikunci dengan nama berkas.
- Iframe adegan ber-origin `null`. Pesan ke adegan dikirim dengan target `'*'`, dan pesan dari adegan diterima hanya bila `e.source === iframe.contentWindow`.
- Alpine memperbarui `:disabled` secara asinkron. Skrip uji browser memberi jeda sebelum mengklik tombol berikutnya.
- Repo memakai LF (`.gitattributes`). Di Windows, tulis berkas dengan `newline='\n'`.
- Migrasi dibuat dengan `php artisan make:migration`. Sampai 27 Desember 2026 lewat, beri stempel `2026_12_28_000001`, `_000002`, dan seterusnya, berurutan setelah migrasi terakhir. Migrasi hanya mengubah skema; pengisian data ada di `CurriculumSeeder`. Migrasi yang sudah berjalan di server tidak diganti namanya.
- `migrate:fresh` untuk database lokal dan tes. Server produksi dan database bersama hanya `migrate`.
- Jalur lama yang sudah dicabut tetap dicabut: pembuatan modul "format lama" dari dasbor mentor, pendaftaran mentor lewat `/daftar`, diskusi per modul (`/modul/{slug}/diskusi` diarahkan ke Balai Karsa), ubah status modul bebas di panel admin, dan pemutar paket utuh (`/modul/{slug}/belajar` diarahkan ke halaman modul).
- Folder `docs/` berisi bahan kerja tim dan tidak selalu ikut di-commit. Kode dan tes tidak bergantung padanya.

## Definisi selesai

- `php artisan test` lolos dan `npm run build` berhasil.
- Dicoba di browser sebagai peran terdampak (siswa baru, siswa aktif, mentor, admin, tamu), di 390 px dan 1440 px.
- Teks mengikuti kosakata DESIGN.md. Tidak ada jalan buntu.
- Dokumentasi dan skill diperbarui bila perilaku atau aturan berubah.
- Laporan menyebut apa yang sudah dicek, apa yang belum, dan keputusan yang diambil beserta alasannya.
