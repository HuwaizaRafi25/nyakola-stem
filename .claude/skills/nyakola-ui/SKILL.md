---
name: nyakola-ui
description: Use before creating or changing any NYAKOLA page, Blade view, component, UI copy, flow, or gamification element. Enforces the NYAKOLA design system, vocabulary, and no-dead-end rules from DESIGN.md.
---

# Mengubah UI NYAKOLA

1. Baca `DESIGN.md` bagian 1–4 bila belum dibaca di sesi ini. Perubahan di Studio juga membaca skill `nyakola-studio`.
2. Tentukan peran yang memakai halaman ini (siswa baru, siswa aktif, mentor, admin, pendamping, tamu) dan tulis satu kalimat: *pengguna ini sedang apa, untuk apa, dan setelah ini ke mana*. Kalau kalimat itu belum bisa ditulis, desainnya belum jelas.
3. Pakai komponen yang sudah ada sebelum membuat yang baru:
   - tombol dan panel: `.nyakola-btn-primary/secondary`, `.nyakola-surface`, `.nyakola-surface-mint`, `.nyakola-input`;
   - isian: `<x-password-input id>` untuk setiap kata sandi, `<x-file-input name accept>` untuk setiap unggahan;
   - modul: `<x-module-art>`, `<x-module-tier :module>`;
   - panduan dan gamifikasi: `<x-page-guide>`, `<x-tetes-icon>`, `<x-runtut-icon>`, `<x-lencana>`, `<x-a11y-dock>`;
   - halaman galat 403/404/419/429: `errors/partials/body`.
   Tambahkan `hc-ink`, `hc-muted`, atau `hc-panel` pada teks dan panel baru agar mode kontras tinggi tetap terbaca.
4. Langkah berikutnya untuk siswa diambil dari `App\Services\LearningJourney` (di studio topik: `TopicFlow`), bukan dihitung ulang di view.
5. Judul tab dikirim controller sebagai data `title`. Variabel loop di view memakai nama lain (`$topicName`), supaya judul tab tidak tertimpa.
6. Teks mengikuti kosakata DESIGN.md bagian 2: *sentence case*, sapaan "kamu", tombol menyebut tujuannya. Istilah internal (CBM, pre-test, coming soon, SDG, nama lomba) dihapus dari layar siswa.
7. Gamifikasi hanya lewat `Gamification::award()` dengan kunci unik per langkah belajar.
8. Menyamakan dua halaman berarti menaikkan yang lebih lemah. Bila perubahan akan mengurangi sesuatu yang sudah dipakai siswa, pakai skill `nyakola-arah` dulu.

## Selesai bila

- `npm run build` berhasil dan `php artisan test` lolos;
- halaman dilihat lewat `node tools/browser_check.mjs <langkah.json>` (atau browser biasa) di 390 px dan 1440 px sebagai peran terdampak, termasuk keadaan kosong (akun baru) dan keadaan penuh, tanpa galat konsol;
- daftar periksa DESIGN.md bagian 7 terpenuhi;
- laporan menyebut apa yang dilihat dan apa yang belum.

Tanda bahaya yang diperbaiki sebelum selesai: dua tombol kuning di satu layar, tombol yang mengarah ke `#`, teks berbahasa Inggris, tombol "Choose File" bawaan browser, angka contoh di akun nyata, pustaka tur pihak ketiga, halaman yang warnanya atau hurufnya berbeda dari halaman lain.
