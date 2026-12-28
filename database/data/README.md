# Slot kurikulum dan `nyakola:slot-check`

Peta kurikulum (`peta-kurikulum.csv`) berisi 72 slot: kelas 10 ada 18, kelas 11 ada 27, dan kelas 12 ada 27. Setiap kode hanya boleh dipakai satu baris di tabel `modules`. `CurriculumSeeder` menjaga ini di setiap deploy.

## Memeriksa sebelum deploy

Jalankan dengan **kode rilis baru** yang terhubung ke **database tujuan**. Server sudah menjalankan `CurriculumSeeder` saat menyala, jadi pemeriksaan setelah deploy sudah terlambat.

```bash
php artisan nyakola:slot-check           # yang perlu diketahui saja
php artisan nyakola:slot-check --rinci   # ke-72 slot
php artisan nyakola:slot-check --json    # untuk skrip
```

Perintah ini hanya membaca. Pemilik ditulis sebagai peran (*mentor*, *mentor contoh*, *akun tim*), bukan nama atau email.

| Hasil | Arti | Tindakan |
| --- | --- | --- |
| `aman` | Tidak ada perubahan di luar pembaruan biasa | Tidak ada |
| `CATATAN` | Aman, tetapi ada yang berubah atau perlu diketahui | Baca kolom terakhir |
| `TAHAN` | Seeder akan berhenti sehingga server gagal menyala, atau slotnya akan salah | Jangan deploy sebelum selesai |

Kode keluar: `0` aman, `1` ada `TAHAN`, `2` database tidak bisa dibaca.

## Urutan deploy yang aman

1. Cadangkan database dan folder `storage/app/modules` (paket unggahan mentor dan arsip versinya). Perintahnya ada di [DOCKER.md](../../DOCKER.md).
2. Jalankan `nyakola:slot-check`. Lanjutkan hanya bila tidak ada `TAHAN`.
3. Deploy, lalu jalankan `nyakola:slot-check` sekali lagi. Jumlah slot di database harus 72.

## Slot dengan riwayat khusus

| Kode | Keadaan |
| --- | --- |
| E11-05, E12-01 | Modul bab resmi. Dibuat `DatabaseSeeder`, tidak pernah dibuat ulang oleh `CurriculumSeeder`. |
| E11-06, E12-02 | Slot kosong yang masih memakai slug dan judul lama. Dialihkan bersama rilis paket resminya. Mendaftarkannya di `PACKAGES` sebelum itu menghentikan seeder. |
| E11-07 | Slot resmi kosong `e11-07-energi-air`. Selalu dibuat, dengan atau tanpa akun contoh. **Dicadangkan** (`CurriculumSeeder::RESERVED`): tidak tampil di pilihan slot mentor, dan arsip tidak bisa dikembalikan ke sini. |
| EBT-03 | Draf contoh Mikrohidro, di luar peta. Arsip rujukan untuk E11-07: ID, pemilik, slug, bab, dan isinya tetap. |

Draf Mikrohidro diarsipkan otomatis hanya bila slug, judul, dan pemiliknya masih bawaan contoh. Draf milik mentor sungguhan di slot itu tidak disentuh.

## Slot yang dicadangkan

`CurriculumSeeder::RESERVED` berisi slot kosong yang disimpan untuk modul resmi. `slot-check` selalu menampilkannya beserta jumlahnya. Saat ini ada sebelas: sepuluh slot Batch 10 (`docs/brief/batch-10-modul.md`) dan E11-07. Setelah paketnya terdaftar di `PACKAGES`, hapus slotnya dari `RESERVED`.

Pencadangan hanya mencegah klaim baru. Bila mentor sudah lebih dulu memakai slot itu, karyanya tidak disentuh dan `slot-check` memberi `CATATAN`; bicarakan dulu dengan mentornya sebelum paket resminya dirilis.

## Revisi modul mentor

Salinan revisi adalah baris `modules` tersendiri berkode `<KODE>-REV` tanpa kelas dan rumpun, jadi tidak dihitung sebagai slot. `slot-check` menampilkan jumlahnya. Barisnya hilang setelah revisi terbit atau dibatalkan; versi yang digantikan tersimpan di `storage/app/modules/_versi/<id modul>`.

## Arsip

"Arsipkan draf" di panel admin menggantikan penghapusan. `ModuleArchive` memberi kode `ARSIP-<id>`, melepas slotnya, dan memindahkan folder paketnya supaya unggahan mentor berikutnya tidak menimpanya. ID, penyusun, bab, soal, dan progres tetap. Arsip hanya bisa dibaca, dan bisa dikembalikan selama slotnya masih kosong. Modul resmi tidak bisa diarsipkan.
