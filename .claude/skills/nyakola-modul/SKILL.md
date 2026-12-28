---
name: nyakola-modul
description: Use when producing or revising a NYAKOLA learning module, its deeper material (extra JSON), its studio mission data, or its question bank (database/data/bank/*.json). Enforces the platform module standard, scientific accuracy, and question bank targets.
---

# Menyusun modul NYAKOLA

Paket HTML adalah bahan, bukan halaman yang dilihat siswa. Platform membaca datanya, merender halaman topik dan soal sendiri, menilai di server, dan hanya mengambil adegan 3D untuk Studio. Jadi mutu modul ditentukan oleh isi datanya dan adegannya.

## Sumber aturan

- Paket HTML: `resources/module-kit/MASTER_PROMPT_NYAKOLA.txt`, bagian **STANDAR PLATFORM NYAKOLA** dan **BERKAS PENDAMPING**. Kedua bagian itu mengalahkan bagian di atasnya. Berkas ini dibaca guru dan disalin ke chat AI, jadi perintah terminal dan path repo ditulis di sini, bukan di sana.
- Bank soal: `database/data/bank/README.md` (versi untuk mentor: `resources/module-kit/FORMAT_BANK_SOAL.txt`; ubah keduanya bersamaan).
- Acuan jadi: `resources/nyakola-sains-10/hukum-newton.html`, `resources/nyakola-sains-10/extra/hukum-newton.json`, `resources/nyakola-sains-10/studio/hukum-newton.json`, `database/data/bank/S10-04.json`.
- Adegan, label, video pengiring, dan Panduan Aru: skill `nyakola-studio`.

## Urutan kerja

1. Tetapkan kode kurikulum dari `database/data/peta-kurikulum.csv` dan tiga topik yang paling mendasar.
2. Untuk tiap topik, tulis dulu apa yang harus bisa *dilakukan* siswa (menghitung, membedakan, memprediksi, merancang). Materi, Uji A/B, misi, dan soal mengarah ke kemampuan itu.
3. Susun paket. Setiap `LESSONS[k]` wajib punya Uji A, Uji B, pertanyaan bandingkan, misi, dan refleksi; tanpa itu `ModuleReadiness` menahan terbit. Benda yang disebut di materi diberi label.
4. Jalankan `python tools/normalize_packages.py resources/<folder>` lalu `node tools/studio_pass_sets.mjs resources/<folder>`. Alat kedua gagal bila ada misi tanpa nilai yang lulus; perbaiki rumus atau rentangnya, jangan berkas hasilnya.
5. Tulis materi pendalaman di `resources/<folder>/extra/<nama-berkas-html>.json`: per topik ≥4 bagian yang menjawab "mengapa", ≥2 contoh soal berlangkah, 1 kaitan sehari-hari di Indonesia.
6. Tulis bank soal: ≥70 soal tambahan (total ≥100 bersama 30 soal paket), ≥30% level C4–C6, ≥5 uraian berrubrik, bentuk campuran, seimbang per topik.
7. Periksa: `php artisan nyakola:bank-check <KODE>` harus 0 masalah. Hitung ulang setiap soal isian secara manual.
8. Modul resmi didaftarkan di `CurriculumSeeder::PACKAGES`. Jalankan `php artisan db:seed --class=CurriculumSeeder`, `php artisan test --filter=TopicMissionTest`, lalu buka modulnya sebagai siswa baru: satu topik penuh sampai Refleksi, Evaluasi, dan Ujian Ketuntasan.

## Standar mutu soal

- Satu konsep jelas per soal, bisa dijawab dari materi modul.
- Pengecoh berasal dari miskonsepsi nyata, dan alasannya ditulis.
- HOTS berarti menganalisis data, menilai klaim, atau merancang solusi. Hitungan rumit tetap C3.
- Uraian berkonteks Indonesia dan menuntut alasan. Rubrik 3–4 kriteria yang bisa diperiksa.
- Soal paket tidak disalin dengan angka diganti.
- Kunci tidak bisa ditebak dari bentuknya. Posisinya tersebar merata, tidak sama tiga kali berturut-turut, dan tidak seragam dalam satu studio topik. Panjang dan gaya bahasa pengecoh setara dengan kunci. Pilihan angka tetap urut, dan "Keduanya" atau "Tidak ada" di posisi terakhir. `AnswerKeyBalanceTest` memeriksanya untuk modul resmi.
- Urutan pilihan soal resmi boleh diubah. Seeder memindahkan jawaban siswa yang tersimpan lewat `SavedAnswerRemapper`. Urutan soal di berkas bank tidak diubah, karena nomornya menjadi `external_id`. Untuk soal modul bab, tambahkan sidik versi lama ke `replaces` di `database/data/diagnostik/<KODE>.json`.

## Keadaan yang perlu diketahui

- Ke-20 modul resmi sudah memenuhi target bank (≥100 soal, ≥30% HOTS, ≥5 uraian; E11-05 100, E12-01 101), dan `php artisan nyakola:bank-check` melaporkan 0 masalah. Modul baru mengikuti angka yang sama.
- E11-05 (Solar Cell) dan E12-01 (Battery Energy Storage) adalah modul bab dengan studio lengkap. Mengubah keduanya menjadi paket berarti studio lengkapnya hilang, jadi tidak dilakukan.
- Semua paket kelas 10 sudah berlabel dan semua misinya, termasuk misi pilihan Teknologi, diperiksa server. Paket baru wajib setara sebelum didaftarkan.
- Modul buatan mentor memakai mesin yang sama. Misinya dinilai dari putusan adegan sampai tim membuatkan nilai lulusnya.

Yang tidak ikut terbit: simulasi tanpa tujuan belajar, soal asal jadi untuk mengejar jumlah, istilah internal di layar siswa (TAHU/PAHAM/BERDAMPAK, Indeks CBM, NYAKOLA Tuntas), dan klaim yang tidak bisa dibuktikan.
