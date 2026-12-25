# Panduan pengelola server

Untuk siapa pun yang memasang, memperbarui, atau mencadangkan server NYAKOLA. Panduan menulis kode dan modul ada di [CONTRIBUTING.md](CONTRIBUTING.md).

Semua perintah dijalankan dari folder repo dan berlaku sama di PowerShell dan Bash, kecuali ditulis lain.

## Data yang wajib dijaga

| Data | Tempat di kontainer | Volume | Bila hilang |
| --- | --- | --- | --- |
| Akun, progres siswa, soal, status modul, riwayat penyusun | MySQL | `nyakola_mysql_data` | Semua akun dan progres hilang |
| Paket unggahan mentor, materi pendalamannya, dan arsip versi (`_versi/`) | `/app/storage/app/modules` | `nyakola_module_files` | Studio dan materi modul mentor tidak bisa dibuka |

Cadangkan keduanya bersamaan. Database menyimpan letak berkas, jadi database hari ini dengan berkas minggu lalu bisa tidak cocok. Modul resmi ikut di dalam image dan tidak perlu dicadangkan.

> **Jangan jalankan `docker compose down -v` di server.** Opsi `-v` menghapus kedua volume. Perintah `docker compose down` tanpa `-v` aman. `migrate:fresh` juga mengosongkan database dan hanya untuk komputer pengembang.

## Memasang pertama kali

Butuh Docker Desktop, atau Docker Engine dengan Compose v2.

1. Buat berkas `.env` di folder repo. Compose membacanya, dan berkas ini tidak di-commit.

   ```bash
   APP_KEY=base64:...               # kunci sendiri, lihat perintah di bawah
   NYAKOLA_ADMIN_EMAIL=...          # admin pertama
   NYAKOLA_ADMIN_PASSWORD=...
   NYAKOLA_DEMO_LOGIN=false
   GEMINI_API_KEY=                  # boleh kosong, Bara memakai tutor lokal
   ```

   Membuat `APP_KEY`:

   ```bash
   docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32));"
   ```

   Simpan `APP_KEY` di tempat aman dan jangan diganti di server yang sudah berjalan, karena semua sesi masuk akan gugur. Tanpa `APP_KEY`, Compose memakai kunci bawaan yang tertulis di repo dan diketahui umum.

2. Di `compose.yaml`, ganti `nyakola_secret` dan `root_secret` (masing-masing muncul di dua tempat) serta `APP_URL`. Lakukan sebelum pertama kali dijalankan: MySQL hanya membaca kata sandi itu saat volumenya masih kosong.

3. Jalankan, lalu ikuti lognya sampai server menyala.

   ```bash
   docker compose up -d --build
   docker compose logs -f app
   ```

Alamat bawaannya `http://localhost:18080`. Untuk port lain, ubah angka kiri pada `"18080:8080"`. Akun contoh tidak dibuat di server. Bila admin belum diisi saat pemasangan pertama, isi `.env`, jalankan `docker compose up -d`, lalu `docker compose exec app php artisan db:seed --force`.

## Pertama kali memakai volume berkas modul

Bagian ini hanya untuk server yang sudah berjalan **sebelum** `nyakola_module_files` ada. Di server itu, unggahan mentor masih berada di dalam kontainer lama dan akan hilang bila kontainer langsung dibuat ulang. Salin dulu, selagi kontainer lama masih ada:

```bash
docker compose cp app:/app/storage/app/modules ./cadangan-modules
```

Periksa isi `cadangan-modules`. Pesan bahwa foldernya tidak ditemukan berarti belum ada unggahan. Setelah itu:

```bash
docker compose up -d --build
docker compose cp ./cadangan-modules/. app:/app/storage/app/modules
```

Buka satu modul mentor sampai studionya tampil. Simpan folder cadangannya sampai Anda yakin.

## Mencadangkan

```bash
# 1. Tutup sementara supaya database dan berkas sejalan
docker compose exec app php artisan down

# 2. Database
docker compose exec db sh -c 'mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" > /tmp/nyakola.sql'
docker compose cp db:/tmp/nyakola.sql ./cadangan/nyakola.sql

# 3. Berkas modul
docker compose cp app:/app/storage/app/modules ./cadangan/modules

# 4. Buka lagi
docker compose exec app php artisan up
```

Buat folder `cadangan` baru untuk setiap tanggal, dan simpan salinannya di luar server. Isinya data pribadi siswa, jadi batasi siapa yang bisa membukanya dan jangan di-commit. Simpan juga `.env`.

Cadangkan setiap minggu dan setiap kali akan deploy. Coba pulihkan di komputer lain sesekali: cadangan yang belum pernah dicoba belum bisa diandalkan.

## Memulihkan

Memulihkan **menimpa** database yang ada. Cadangkan keadaan sekarang lebih dulu, walau sedang rusak.

```bash
# 1. Database. Aplikasi dihentikan supaya tidak menulis di tengah pemulihan
docker compose stop app
docker compose cp ./cadangan/nyakola.sql db:/tmp/nyakola.sql
docker compose exec db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" < /tmp/nyakola.sql'

# 2. Berkas modul
docker compose start app
docker compose cp ./cadangan/modules/. app:/app/storage/app/modules

# 3. Periksa
docker compose exec app php artisan nyakola:slot-check
```

Berkas yang ada di server tetapi tidak ada di cadangan tidak ikut terhapus. Setelah itu, buka satu modul mentor sebagai siswa sampai studionya tampil.

### Mengembalikan satu versi modul mentor

Setiap revisi yang terbit menyimpan versi sebelumnya di `storage/app/modules/_versi/<id modul>/versi-<n>`: paket, materi pendalaman, dan `modul.json` (identitas, bab, dan soal). Mengembalikannya belum punya tombol. Mintalah penyusun membuat revisi baru dari berkas itu, supaya tetap melalui tinjauan admin.

## Deploy versi baru

1. Baca perubahan pada `compose.yaml` dan `.env.example`.
2. Cadangkan (lihat di atas).
3. Bangun image baru tanpa mengganti aplikasi yang sedang berjalan, lalu periksa slot dengan kode baru terhadap database server:

   ```bash
   git pull
   docker compose build app
   docker compose run --rm --no-deps --entrypoint php app artisan nyakola:slot-check
   ```

   Lanjutkan hanya bila tidak ada `TAHAN`. Arti hasilnya ada di [database/data/README.md](database/data/README.md).
4. Jalankan `docker compose up -d`. Kontainer menjalankan migrasi dan `CurriculumSeeder` sendiri setiap kali menyala.
5. Periksa log, jalankan `docker compose exec app php artisan nyakola:slot-check` (jumlah slot harus 72), lalu buka satu modul resmi dan satu modul mentor.

Bila gagal, kembali ke commit sebelumnya, pulihkan cadangan, lalu `docker compose up -d --build`.

## Railway atau layanan lain tanpa Compose

`railway.toml` memakai `Dockerfile` yang sama, tetapi **volume di `compose.yaml` tidak berlaku di sana**. Tambahkan volume permanen dengan titik pasang `/app/storage/app/modules` lewat pengaturan layanannya, dan isi variabel lingkungan yang sama. Bila server sudah berjalan tanpa volume itu, salin unggahan mentor lebih dulu.

Menjalankan satu kontainer lewat `docker run` tanpa volume hanya untuk mencoba: database SQLite dan unggahannya hilang bersama kontainernya.

## Masalah yang sering muncul

| Gejala | Tindakan |
| --- | --- |
| Aplikasi terus menyala ulang | `docker compose logs app`. Pesan dari `CurriculumSeeder` berarti ada slot bermasalah; jalankan slot-check. |
| Port sudah dipakai | Ubah angka kiri pada `ports` di `compose.yaml`. |
| Tampilan lama setelah `git pull` | `docker compose up -d --build`. |
| Studio modul mentor kosong setelah deploy | Berkasnya tidak ada di volume. Pulihkan folder `modules` dari cadangan. |
| `docker compose build` berhenti di tengah | Periksa ruang disk. Image yang dibangun saat disk penuh bisa rusak tanpa pesan galat. |
