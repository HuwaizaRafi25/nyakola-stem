---
name: nyakola-modul
description: Use when producing or revising a NYAKOLA learning module, its deeper material (extra JSON), or its question bank (database/data/bank/*.json). Enforces the platform module standard, scientific accuracy, and question bank targets.
---

# Menyusun modul NYAKOLA

## Sumber aturan
- Paket HTML: `resources/module-kit/MASTER_PROMPT_NYAKOLA.txt`, terutama bagian **STANDAR PLATFORM NYAKOLA** dan **BERKAS PENDAMPING WAJIB** di akhir.
- Bank soal: `database/data/bank/README.md`.
- Acuan jadi: `resources/nyakola-sains-10/hukum-newton.html`, `resources/nyakola-sains-10/extra/hukum-newton.json`, `database/data/bank/S10-04.json`.

## Urutan kerja
1. Tetapkan kode kurikulum dari `database/data/peta-kurikulum.csv` dan tiga topik yang paling mendasar.
2. Untuk tiap topik, tulis dulu apa yang harus bisa *dilakukan* siswa (menghitung, membedakan, memprediksi, merancang). Semua materi, misi, dan soal mengarah ke kemampuan itu.
3. Susun paket HTML. Jalankan `python tools/normalize_packages.py <folder>` agar istilahnya sama dengan platform.
4. Tulis materi pendalaman: per topik ≥4 bagian yang menjawab "mengapa", ≥2 contoh soal berlangkah, 1 kaitan sehari-hari di Indonesia.
5. Tulis bank soal: ≥70 soal tambahan (total ≥100 dengan 30 soal paket), ≥30% level C4–C6, ≥5 uraian berrubrik, bentuk campuran, seimbang per topik.
6. Periksa: `php artisan nyakola:bank-check <KODE>` harus 0 masalah. Hitung ulang setiap soal isian secara manual.
7. Muat ulang dan uji: `php artisan db:seed --class=CurriculumSeeder`, lalu buka modul di browser sebagai siswa baru dan selesaikan satu topik penuh, Evaluasi, dan Ujian Ketuntasan.

## Standar mutu soal
- Satu konsep jelas per soal. Bisa dijawab dari materi modul.
- Pengecoh berasal dari miskonsepsi nyata, dan alasannya ditulis.
- HOTS berarti menganalisis data, menilai klaim, atau merancang solusi. Hitungan rumit tetap C3.
- Uraian berkonteks Indonesia dan menuntut alasan. Rubrik 3–4 kriteria yang bisa diperiksa.
- Jangan menyalin soal paket dengan angka diganti.

## Larangan
Simulasi tempelan tanpa tujuan belajar, soal asal jadi untuk mengejar jumlah, istilah internal di layar siswa (TAHU/PAHAM/BERDAMPAK, Indeks CBM, NYAKOLA Tuntas), dan klaim yang tidak bisa dibuktikan.
