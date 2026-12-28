---
name: nyakola-studio
description: Use when changing the NYAKOLA Studio (Studio 3D) of any module — the studio page, a package scene (adegan paket), component labels, mission checking, video pengiring, Panduan Aru, or Bara inside the studio — or when a studio looks or behaves differently between modules.
---

# Studio NYAKOLA

Studio adalah tempat siswa membuktikan konsepnya sendiri. Semua modul memakai satu kerangka (DESIGN.md bagian 4, *Studio NYAKOLA*), dan mutunya hanya naik.

## Dua jalur, satu kerangka

| | Modul topik (paket) | Modul bab (E11-05, E12-01) |
| --- | --- | --- |
| Halaman | `learn/topic-studio.blade.php` + `public/js/nyakola-topic-studio.js` | `learn/simulation.blade.php` + `public/js/nyakola-studio-3d.js` |
| Adegan | iframe mode adegan dari paket (`PackageScene::url` → `PackagePlayerController::package`) | Three.js langsung di halaman |
| Langkah dan penilaian | `TopicFlow` lewat `TopicStepController` | `LearningController` (`completeMission`) |
| Urutan topik | `TopicFlow::gates`: topik berikutnya terbuka setelah misi berhasil dan semua soal latihan diperiksa. Tamu memakai urutan yang sama, progresnya di sesi | semua bab bebas dibuka setelah Cek awal |
| Dipakai bersama | `learn/partials/studio-rail`, `components/bara-ai-drawer`, `public/js/nyakola-studio-look.js` | |

Perubahan pada bagian bersama ditulis di partial atau komponennya, supaya kedua jalur ikut berubah. Perubahan yang hanya mungkin di satu jalur dibandingkan berdampingan dengan jalur lain sebelum dianggap selesai.

## Protokol adegan

`resources/js/package-scene.js` disisipkan ke paket dalam mode adegan.

- Induk → adegan, `{nk: 'scene', cmd}`: `enter {k, mode}` (mode `story`, `A`, `B`, `mission`), `set {value}`, `run`, `stop`, `prefs {reduced, muted}`, `guide`, `light {on}` (mode ringan).
- Adegan → induk, `{nk: 'scene', ev}`: `ready {k, mode, flat, custom}`, `busy {on}`, `result {k, mode, ok, read, summary, value}`, `layout {bottom}`, `error {message}`, `light {on}`. `flat` benar bila adegan tidak punya kanvas (grafik SVG 2D).
- Iframe ber-origin `null`: kirim dengan target `'*'`, terima hanya bila `e.source === iframe.contentWindow`.
- Paket wajib punya `openTopic(k, mode)` dan salah satu `runStudentTrial`, `runTrial`, atau `run`; `PackageInspector` menolak paket tanpa keduanya. Misi bernilai juga butuh `onMissionSlide(v)`.
- Hasil uji dikirim paket sebagai `metrics: [[label, nilai, satuan]]` berbahasa Indonesia atau sebagai kalimat. Paket yang mengirim nama variabel kode diterjemahkan server di `App\Support\TrialReading::LABELS`; kunci yang tidak dikenal tidak ditampilkan.
- `result` hanya bacaan untuk ditampilkan. Server menilai misi lewat `MissionCheck` dari `resources/<folder>/studio/<berkas>.json`: misi rentang dari nilai penggeser, misi pilihan (Teknologi) dari pilihan siswa (`value` berupa angka atau daftar indeks) **dan** putusan adegan.
- Studio tidak punya tombol kamera. `tidyTools` di `package-scene.js` menyembunyikan tombol kamera dan lampu bawaan paket (`.nk-cam`); siswa memutar dengan seret dan mendekat dengan cubit atau gulir. Mode ringan dinyalakan dari tab *Tips & alat*.

## Tugas umum

**Memberi label benda.** Di kode adegan paket, setelah bendanya dibuat:
`window.NYAKOLA_STUDIO && NYAKOLA_STUDIO.label(induk, 'Nama benda', [x, y, z])`. Nama sama persis dengan istilah di materi topik. Contoh lengkap tiga topik: `resources/nyakola-engineering-10/pesawat-sederhana.html` (cari `NYAKOLA_STUDIO.label`); label yang menempel pada benda bergerak ikut bergerak, dan tingginya tetap ±22 px walau induknya diperbesar atau diperkecil. Untuk angka dan catatan data di adegan (sumbu, legenda, hasil hitung), pakai `NYAKOLA_STUDIO.note(induk, teks, [x, y, z], {px, color})`: kartu kertas bertinggi tetap di layar (bawaan 20 px). Semua paket kelas 10 sudah berlabel; paket baru wajib menyusul. Periksa label tidak bertumpuk atau tertutup bar tujuan di 390 px, 1440 px, dan saat Perbesar studio.

**Menambah video pengiring.** Taruh berkas di `public/videos/<kode>/`. Daftarkan di `CurriculumSeeder::PACKAGES['<KODE>']['videos']` dengan `topic` (0 untuk Topik I), `title`, `src` (`videos/<kode>/<berkas>.mp4`), `caption`, dan `video_by`. Jalankan `php artisan db:seed --class=CurriculumSeeder`. Topik yang punya video menampilkan *▶ Video pengiring*; topik lain tetap *▶ Panduan Aru*.

**Gambar bersama.** Gambar base64 ≥15 KB yang berkasnya ada di `public/images/paket/<12 huruf md5 base64>.png` diganti URL oleh `PackageScene::shareImages`. Gambar baru yang dipakai banyak paket diekstrak ke sana.

**Panduan Aru.** Perintah `guide` memanggil `aruReopen()` (templat Sains, Rekayasa, Matematika) atau `demo()` (templat Teknologi) di paket, hanya pada langkah Amati. Kartu Aru punya tombol ← dan → untuk pindah satu langkah; `syncAru` di `package-scene.js` menjaga ← mati di langkah pertama dan → mati di langkah terakhir. Templat Teknologi memutar demo tanpa langkah, jadi tidak punya tombol itu.

**Mengubah rumus atau rentang misi paket.** Jalankan `node tools/studio_pass_sets.mjs resources/<folder>` (untuk templat Teknologi alat ini membaca `controls(k,t)` dan `model(k,'mission',v)` dan mencoba setiap pilihan), lalu `php artisan test --filter=TopicMissionTest`. Setiap misi bernilai wajib punya ≥1 nilai lulus. Misi keputusan per baris (`mission.rows` + `mission.choices`, tanpa `min`/`max`; contoh T11-05 Topik I) dicoba di semua kombinasinya, dan pengaturnya ditaruh di `#panelCT` di dalam kartu adegan. Berkas nilai lulus selalu dibangkitkan ulang oleh alat itu; bila misi terlalu sulit, yang diperbaiki rumus, rentang, atau petunjuk misinya.

**Bara.** Keadaan studio dikirim dari `window.getNyakolaSimSnapshot()`. Tanpa Gemini, `LearningController::buildContextualFallback` memakai `App\Services\BaraFallback`: maksud pertanyaan dikenali, lalu dijawab dari isi topik yang dibuka. Petunjuk misi sengaja tidak dipakai, supaya Bara menuntun alih-alih memberi jawaban.

## Bukti selesai

Untuk setiap perubahan studio, di satu modul topik dan satu modul bab:
- sebagai siswa: Amati → Uji A → Uji B → Bandingkan → Misi (gagal sekali, lalu berhasil) → Refleksi;
- sebagai admin: pratinjau membuka semua langkah dan tidak menulis progres;
- 390 px dan 1440 px, Perbesar studio, Bara, video pengiring atau Panduan Aru;
- tanpa galat di konsol (`node tools/browser_check.mjs` mencetaknya), dan `php artisan test` lolos.
