# Gerbang mutu isi modul

Gerbang mutu memeriksa isi modul resmi: soal, rubrik, misi, materi, dan kecocokan antarbagiannya. Ia hanya membaca berkas repo dan tidak membuka database, jadi aman dijalankan kapan saja.

## Menjalankan

```bash
php artisan nyakola:quality-check                  # semua modul terbit, ±10 detik
php artisan nyakola:quality-check M11-01 T11-05    # modul tertentu
php artisan nyakola:quality-check S11-02 --strict  # modul baru atau modul yang sedang dirapikan: utang lama ikut menahan
php artisan nyakola:quality-check M10-04 --rinci   # tampilkan juga isyarat dan utang lama
php artisan nyakola:quality-check --laporan=laporan.md   # laporan lengkap (.md atau .json)
node tools/studio_pass_sets.mjs --periksa          # cocokkan nilai lulus misi dengan rumus paket, tanpa menulis
```

Kode keluar: `0` lolos, `1` ada galat yang menahan, `2` perintahnya keliru. Pemeriksaan semua modul juga berjalan di `php artisan test` (`QualityGateTest`).

Modul baru didaftarkan dulu di `CurriculumSeeder::PACKAGES`. Mendaftarkan belum menerbitkan; seeder tidak perlu dijalankan.

## Membaca hasilnya

| Hasil | Arti | Menahan? |
| --- | --- | --- |
| **Galat** | Bisa dipastikan mesin: alasan cetakan, kunci bertentangan, misi tanpa nilai lulus, soal kembar | Ya |
| **Utang lama** | Galat yang sudah ada sebelum gerbang ini dibuat dan tercatat di `baseline.json` | Hanya dengan `--strict` |
| **Isyarat** | Ukuran mesin yang patut dilihat. Bisa keliru, jadi putusannya di tangan manusia | Tidak |
| **Perlu penilaian manusia** | Daftar centang di laporan: uraian, soal HOTS yang ringkas, 10 contoh soal tetap, kebenaran ilmiah, dan dasar misi | Tidak pernah dinyatakan lolos oleh mesin |

**Lolos bukan berarti benar secara ilmiah.** Mesin tidak bisa memastikan konsepnya benar, kuncinya masuk akal, soalnya sungguh HOTS, atau adegannya wajar. Bagian itu dibaca guru atau peninjau sebelum modul terbit.

## Yang diperiksa

| Awalan | Isi | Galat | Isyarat |
| --- | --- | --- | --- |
| `STR` | struktur berkas, kunci JSON, nomor topik, sisa penyusunan, tanda `<` yang terbaca sebagai tag | 01–06 | |
| `OPS` | opsi kembar, opsi yang merujuk opsi lain, huruf opsi (urutannya diacak), kunci paling panjang | 01–03 | 04 |
| `ALS` | alasan cetakan, sama untuk dua opsi, tanpa isi, mengulang opsi; alasan yang belum menerangkan atau membocorkan jawaban | 01–04 | 05, 06 |
| `PEM` | pembahasan tanpa isi, menyalin jawaban model, cetakan; pembahasan HOTS tanpa penalaran | 01–03 | 04 |
| `ISI`, `HIT` | kunci isian yang bertentangan, hitungan angka polos yang keliru; toleransi longgar | ISI-01, HIT-01 | ISI-02 |
| `MOD`, `RUB` | jawaban model tanpa isi; jumlah kriteria, kriteria kembar, tidak terukur, rubrik dipakai ulang | MOD-01, RUB-01–03, 05 | MOD-02, RUB-04 |
| `DUP`, `JML` | soal kembar dalam dan antarmodul; ≥100 soal, ≥30% HOTS, ≥5 uraian, sebaran topik | DUP-01, 03, JML-01–04 | DUP-02, JML-05 |
| `STU`, `MIS` | langkah studio, label; nilai gagal, lulus, dan batasnya diuji lewat `MissionCheck` server | STU-01–04, MIS-01–07 | MIS-08–10 |
| `MAT`, `KON` | kelengkapan bacaan, paragraf kembar; topik yang tertukar, istilah yang tidak dipakai lagi | MAT-01, 02, 04, KON-01 | MAT-03, 05, 06, KON-02, 03 |
| `INT`, `REG` | peta kurikulum, ilustrasi kartu; soal terbit yang hilang atau berubah teks, opsi, atau kuncinya | semua | |

Panjang teks tidak pernah menjadi satu-satunya alasan. "ΣF = 0" lolos, sedangkan "Jawaban ini kurang tepat, periksa kembali konsepnya" tertahan.

Modul bab (E11-05, E12-01) diperiksa bank soal dan bacaannya saja. Isi bab dan studionya tidak berupa paket, jadi ditinjau manusia.

## Garis dasar

`baseline.json` berisi sidik utang lama (`debt`) dan sidik tiap soal terbit (`questions`). Berkas ini dibuat perintah, bukan disunting tangan.

- Memperbaiki alasan, pembahasan, atau rubrik tidak memerlukan pembaruan garis dasar.
- Teks bermasalah yang diganti dengan teks bermasalah lain dihitung sebagai galat baru.
- Mengubah teks soal, opsi, atau kunci soal terbit menyalakan `REG-02`. Bila perubahannya disengaja **dan sudah ditinjau**, perbarui per modul, lalu periksa jumlah utangnya di diff:

```bash
php artisan nyakola:quality-check M10-04 --perbarui-garis-dasar
```

- Modul baru dicatat setelah lolos `--strict`, supaya tidak membawa utang.
- Jangan memperbarui garis dasar hanya supaya pemeriksa diam.

## Bukan untuk modul mentor

Gerbang ini membaca berkas modul resmi di repo. Modul mentor diperiksa `ModuleReadiness` (struktur, jumlah dan bentuk soal, materi pendalaman), lalu ditinjau admin sebelum terbit. Keadaan slotnya diperiksa `nyakola:slot-check`, lihat [database/data/README.md](../README.md).

## Bila gerbang keliru

Buka letak yang disebut dan baca teksnya. Bila teksnya memang baik, perbaiki aturannya di `app/Services/Quality/` dan tambahkan contohnya ke `tests/Feature/QualityGateTest.php`. Jangan merusak kalimat yang baik demi aturan.
