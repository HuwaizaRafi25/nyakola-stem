---
name: nyakola-ui
description: Use before creating or changing any NYAKOLA page, Blade view, component, UI copy, flow, or gamification element. Enforces the NYAKOLA design system, vocabulary, and no-dead-end rules from DESIGN.md.
---

# Mengubah UI NYAKOLA

1. Baca `DESIGN.md` bagian 1–4 bila belum dibaca di sesi ini.
2. Tentukan untuk peran mana halaman ini (siswa baru, siswa aktif, mentor, admin, pendamping, tamu) dan tulis dalam satu kalimat: *pengguna ini sedang apa, untuk apa, dan setelah ini ke mana*. Kalau tidak bisa, desainnya belum jelas.
3. Pakai komponen yang ada sebelum membuat yang baru: `.nyakola-btn-primary/secondary`, `.nyakola-surface`, `.nyakola-input`, `<x-module-art>`, `<x-page-guide>`, `<x-tetes-icon>`, `<x-runtut-icon>`, `<x-lencana>`. Tambahkan `hc-ink`/`hc-muted`/`hc-panel` agar mode kontras tinggi tetap terbaca.
4. Langkah berikutnya untuk siswa diambil dari `App\Services\LearningJourney`, bukan dihitung ulang di view.
5. Teks: kosakata DESIGN.md bagian 2, *sentence case*, sapaan "kamu", tombol menyebut tujuan. Hapus istilah internal (CBM, pre-test, coming soon, SDG, nama lomba).
6. Gamifikasi hanya lewat `Gamification::award()` dengan kunci unik. Jangan memberi tetes untuk membuka halaman.
7. Selesai bila:
   - `npm run build` berhasil;
   - `php artisan test` lolos;
   - halaman dilihat di 390 px dan 1440 px sebagai peran terdampak, termasuk keadaan kosong (akun baru) dan keadaan penuh;
   - daftar periksa DESIGN.md bagian 7 terpenuhi.

Tanda bahaya yang harus diperbaiki sebelum selesai: dua tombol kuning di satu layar, tombol yang mengarah ke `#`, teks berbahasa Inggris, angka contoh di akun nyata, pustaka tur pihak ketiga, halaman yang warnanya atau hurufnya berbeda dari halaman lain.
