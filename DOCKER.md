# Panduan Menjalankan NYAKOLA dengan Docker

Panduan ini disiapkan agar seluruh tim dapat melakukan `git pull` dan menjalankan **NYAKOLA** di mesin mana pun (Windows, macOS, atau Linux) tanpa perlu menginstal PHP 8.5, Composer, MySQL, atau Node.js di host lokal.

---

## Prasyarat
- **Docker Desktop** (Windows/macOS) atau **Docker Engine + Docker Compose v2** (Linux) sudah berjalan.
- **Git** terpasang.

> Tidak perlu menyamakan versi PHP lokal (mis. Laragon PHP 8.6.0) atau Composer (`2.10.3`) di komputer masing-masing, karena `Dockerfile` sudah memakai **PHP 8.5 (`php:8.5-cli`)**, **Composer 2**, **Node 22 (`vite build`)**, dan **MySQL 8.0** yang kompatibel penuh dengan `composer.lock` (Laravel 13 & Symfony 8.2, yang mensyaratkan `php >= 8.4.1`).

---

## Cara 1 (Direkomendasikan): Docker Compose (Aplikasi + MySQL 8.0)

### 1. Clone atau Pull Terbaru
```bash
git pull origin develop
```

### 2. *(Opsional)* Isi API Key Gemini
Jika ingin mengaktifkan AI tutor dengan API Gemini asli (bukan fallback lokal), buat file `.env` atau set variabel lingkungan sebelum menjalankan Compose:
```bash
# PowerShell (Windows)
$env:GEMINI_API_KEY="AIzaSy..."

# Bash (Linux/macOS)
export GEMINI_API_KEY="AIzaSy..."
```

### 3. Build & Jalankan Container
```bash
docker compose up -d --build
```
Proses awal akan otomatis:
1. Mem-build CSS produksi Tailwind v4 lewat `npm ci && npm run build` (tanpa Tailwind CDN).
2. Menginstal dependensi PHP produksi via `composer install --no-dev --optimize-autoloader`.
3. Menunggu container `db` (MySQL 8.0) siap, lalu menjalankan `php artisan migrate --force` dan `db:seed --force` (saat tabel modul masih kosong).
4. Mengaktifkan `config:cache`, `route:cache`, `view:cache`, dan menjalankan server pada port `8080`.

### 4. Buka di Browser
Akses:
- **http://localhost:8080**

Gunakan tombol **Mode Penguji** di pojok kiri bawah atau buka `/login` untuk masuk cepat ke akun demo (`siswa.baru@nyakola.id`, `siswa.aktif@nyakola.id`, `mentor.ebt@nyakola.id`, `admin@nyakola.id`, password: `nyakola2026`).

### 5. Cek Log & Hentikan Container
```bash
# Lihat log aplikasi (memastikan migrasi & seeder selesai)
docker compose logs -f app

# Menghentikan container (data database tetap aman di volume)
docker compose down

# Menghentikan & mereset database ke kondisi awal
docker compose down -v
```

---

## Cara 2: Standalone (`docker build` + `docker run` Tanpa MySQL)
Jika ingin menjalankan satu container saja memakai SQLite bawaan:

```bash
docker build -t nyakola-app .
docker run -d --name nyakola-standalone -p 8080:8080 nyakola-app
```
Container akan otomatis menyalin `.env.example`, membuat `database/database.sqlite`, menghasilkan `APP_KEY`, menjalankan migrasi + seeder, dan melayani di **http://localhost:8080**.

---

## Troubleshooting Singkat
- **Port `8080` sudah dipakai aplikasi lain (mis. Laragon/Nginx):**
  Ubah mapping port di `compose.yaml` bagian `app.ports` dari `"8080:8080"` menjadi misalnya `"8081:8080"`, lalu jalankan `docker compose up -d`.
- **Baru `git pull` perubahan CSS/Blade/JS:**
  Jalankan ulang `docker compose up -d --build` agar `public/build` dan cache Laravel ikut diperbarui.
- **Perlu menjalankan ulang seeder dari nol:**
  Jalankan:
  ```bash
  docker compose exec app php artisan migrate:fresh --seed --force
  ```
