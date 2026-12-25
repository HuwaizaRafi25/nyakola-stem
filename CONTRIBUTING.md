# Panduan kontributor

Untuk pengembang, penyusun modul, dan peninjau NYAKOLA, termasuk yang bekerja dengan agen AI. Memasang dan mencadangkan server ada di [DOCKER.md](DOCKER.md).

## Sebelum mulai

1. Baca [AGENTS.md](AGENTS.md) (peta kode dan aturan yang tidak boleh dilanggar) dan [DESIGN.md](DESIGN.md) (kosakata, tampilan, alur belajar).
2. Pasang proyek secara lokal: `composer setup`, `php artisan migrate:fresh --seed`, `composer dev`.
3. Bekerja di cabang sendiri dan kirim lewat pull request. `main` tidak diubah langsung.

`migrate:fresh` hanya untuk database di komputermu sendiri. Database bersama dan server memakai `migrate`.

## Standar pengembangan

- Skor, kunci jawaban, dan misi dinilai di server.
- `CurriculumSeeder` berjalan di setiap deploy, jadi harus aman diulang dan tidak menimpa data mentor atau siswa.
- Jangan menghapus baris `modules`. Bab, soal, dan progres siswa ikut terhapus. Draf diarsipkan lewat `ModuleArchive`, dan modul terbit berubah lewat `ModuleRevision`.
- Jangan menghapus akun lewat SQL langsung atau `User::where(...)->delete()`. Cara itu melewati pencatatan penyusun. Pakai `$user->delete()`.
- Data pengelolaan modul (`Module::INTERNAL_CONFIG`) tidak dikirim ke browser siswa.
- Teks dari mentor dan siswa melewati `SafeText`.

## Alur tinjauan modul mentor

```
Modul baru     draf ─► diajukan ─► ditinjau admin ─► terbit
                 ▲                        │
                 └── dikembalikan ◄───────┘  dengan catatan

Modul terbit   Buat revisi ─► ubah ─► Ajukan revisi ─► ditinjau admin ─► menggantikan versi terbit
               (siswa tetap memakai versi terbit sampai revisi disetujui)
```

- Kiriman yang sedang ditinjau terkunci. Penyusun memilih *Tarik kiriman* untuk mengubahnya lagi. Persetujuan hanya berlaku untuk kiriman yang dibuka admin.
- Admin melihat *Beda dengan versi terbit*, membuka studio revisinya, lalu menerbitkan atau mengembalikan dengan catatan.
- Bila revisi dikembalikan atau dibatalkan, versi terbit tidak berubah.
- Saat revisi terbit, ID modul tetap, jadi progres siswa tidak hilang. Nilai langkah yang sudah selesai dibekukan. Soal yang isinya berubah menjadi soal baru, dan soal lama disimpan bersama jawaban siswa. Akibatnya soal yang diubah pindah ke urutan akhir topiknya.
- Riwayat modul mencatat terbit, revisi, pengembalian, penghapusan akun penyusun, dan pengalihan kepemilikan.

Yang dibaca peninjau: kebenaran konsep, kunci dan pembahasan, alasan pengecoh, rubrik uraian, serta studio tiap topik sampai Refleksi. Mesin hanya memeriksa kelengkapan dan bentuknya.

## Aturan produksi modul resmi

Urutan lengkapnya ada di skill [`nyakola-modul`](.claude/skills/nyakola-modul/SKILL.md). Ringkasnya:

1. Ambil satu slot dari 72 slot kurikulum. Cek keadaannya dengan `php artisan nyakola:slot-check --rinci`.
2. Tulis kemampuan yang dituju dan batas materinya terhadap modul terdekat sebelum menulis isi.
3. Paket, materi pendalaman, dan bank ≥100 soal memenuhi standar yang sama dengan modul yang sudah terbit.
4. Gerbang mutu lolos dengan `--strict`, lalu guru atau peninjau membaca isinya.
5. Coba sebagai siswa di 390 px dan 1440 px sampai Ujian Ketuntasan.

Slot di `CurriculumSeeder::RESERVED` disimpan untuk modul resmi dan tidak bisa diklaim mentor. Isinya slot gelombang produksi berikutnya menurut [roadmap](docs/master-production-roadmap.md), ditambah E11-07 (Energi Air/Mikrohidro). Setelah paket resminya terdaftar di `PACKAGES`, hapus slotnya dari `RESERVED`. Draf Mikrohidro lama tersimpan sebagai arsip `EBT-03` dan tidak boleh ditimpa.

## Pengujian sebelum pull request

```bash
php artisan test
php artisan nyakola:bank-check
php artisan nyakola:quality-check
php artisan nyakola:slot-check
npm run build
```

Perubahan pada query, transaksi, atau kolom JSON juga diuji di MySQL, karena server memakainya. Siapkan MySQL 8 lokal dan database kosong yang namanya diawali `nyakola_tes`. Isinya akan dihapus.

```bash
# Bash
NYAKOLA_TEST_MYSQL=127.0.0.1:3306/nyakola_tes NYAKOLA_TEST_MYSQL_USER=root NYAKOLA_TEST_MYSQL_PASSWORD= php artisan test --filter=ModuleRevisionTest
```

```powershell
# PowerShell
$env:NYAKOLA_TEST_MYSQL = "127.0.0.1:3306/nyakola_tes"; $env:NYAKOLA_TEST_MYSQL_USER = "root"
php artisan test --filter=ModuleRevisionTest
```

Perubahan tampilan dicoba di browser sebagai peran yang terdampak. Di pull request, tulis apa yang sudah dicek, apa yang belum, dan alasan keputusanmu.
