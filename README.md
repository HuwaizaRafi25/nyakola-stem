# NYAKOLA — Platform Pembelajaran STEM Inklusif

> **Laboratorium STEM Gratis dari Ruang Belajar Desa Hingga Teknologi Masa Depan**
>
> *HORIZON 2026 Web Development • SDG 4 (Pendidikan Berkualitas & Inklusif)*

## Latar Belakang Pembuatan

Pembelajaran **STEM** (*Science, Technology, Engineering, and Mathematics*) di Indonesia masih sering terjebak pada pendekatan hafalan rumus di atas kertas tanpa pengalaman eksperimen visual yang kontekstual. Di sisi lain, keterbatasan fasilitas laboratorium fisik di berbagai sekolah—terutama di wilayah pedesaan dan daerah tertinggal—membuat banyak pelajar kesulitan membayangkan cara kerja teknologi nyata, seperti pembangkit listrik tenaga surya (Fotovoltaik), penyimpanan energi baterai (*Battery ESS*), maupun pembangkit listrik tenaga mikrohidro (PLTMH).

Berangkat dari semangat pendidikan vokasi **Politeknik Manufaktur Bandung (Polman Bandung — RESD)** dan falsafah pendidikan Ki Hadjar Dewantara (*Ing Ngarsa Sung Tuladha, Ing Madya Mangun Karsa, Tut Wuri Handayani*), **NYAKOLA** hadir untuk menjembatani kesenjangan tersebut. Dengan menggabungkan pedagogi diagnostik miskonsepsi, simulasi laboratorium interaktif 3D/SVG yang ringan, serta desain inklusif yang ramah bagi penyandang disabilitas dan perangkat berspesifikasi rendah, NYAKOLA mewujudkan visi **SDG 4 (Pendidikan Berkualitas yang Inklusif dan Merata)**.

## Tujuan Dibuatnya Website

1. **Mendemokratisasi Akses Laboratorium STEM:** Menyediakan ruang eksperimen virtual gratis dan ringan berbasis web sehingga siswa di mana pun dapat menguji parameter sains secara langsung tanpa bergantung pada alat laboratorium fisik yang mahal.
2. **Mengubah Hafalan Menjadi Pemahaman Konseptual:** Membantu pelajar memahami hubungan sebab-akibat antarvariabel fisika dan teknik melalui simulasi interaktif *real-time* yang dipandu oleh tiga sahabat belajar Nusantara (**Raka**, **Aru**, dan **Bara**).
3. **Mendeteksi & Memulihkan Miskonsepsi Siswa Secara Personal:** Menerapkan alur belajar berbasis diagnostik awal (*pre-test*), misi praktik studio, dan evaluasi akhir (*post-test*) untuk memetakan kesalahan konsep spesifik tiap siswa dan memberikan umpan balik yang tepat sasaran.
4. **Menjamin Inklusivitas & Aksesibilitas Digital:** Menyediakan fitur aksesibilitas terpadu (mode kontras tinggi, pengaturan ukuran font, dan pengurangan animasi/*reduced motion*) agar nyaman digunakan oleh seluruh pelajar dengan beragam kebutuhan.
5. **Memberdayakan Pendidik & Komunitas Belajar:** Memfasilitasi mentor/guru dengan analitik miskonsepsi kelas dan manajemen modul mandiri, serta membuka ruang diskusi terbuka melalui **Balai Karsa**.

## Penjelasan Fitur Website

### 1. Alur Belajar Pedagogis Terstruktur (Diagnostik → Materi → Studio → Evaluasi)
* **Diagnostik Awal & Akhir (Pemetaan Keyakinan / CBM):** Mengukur pemahaman awal siswa dan mengidentifikasi miskonsepsi spesifik sebelum maupun sesudah praktikum.
* **Bab Materi & Video Pengiring:** Penyajian konsep inti STEM yang ringkas, terstruktur, dan dilengkapi pemutar media/panduan terkoreografi mentor.
* **Pelacakan Progres Otomatis:** Menyimpan riwayat capaian misi, skor diagnostik, dan status ketuntasan modul setiap siswa.

### 2. Studio Simulasi Interaktif (3D WebGL & Diagram SVG Dinamis)
* **Simulasi 3D (*Three.js*):** Eksplorasi komponen teknologi energi bersih (seperti *Solar Cell Photovoltaic* dan *Battery Energy Storage System*) secara 360 derajat dengan pengaturan parameter langsung (iradiasi matahari, sudut kemiringan, suhu, beban, dll.).
* **Mesin *Interactive Diagram* (SVG + Telemetri Real-Time):** Simulasi ringan tanpa beban GPU berat untuk modul seperti *Mikrohidro PLTMH Desa*, lengkap dengan *hotspot* inspeksi komponen, perhitungan rumus aman (*NyakolaSafeMath*), dan kurva performa dinamis.
* **Misi Praktik Terpandu & Asisten Bara AI:** Tantangan eksperimen interaktif dengan panel inspektor komponen dan laci bantuan **Bara** yang kontekstual.

### 3. Katalog Modul STEM & Rumpun Keilmuan
* Mengelompokkan pembelajaran ke dalam rumpun **Fotovoltaik 3D**, **Penyimpanan Baterai**, **Matematika Terapan**, serta **Mekatronika & Fluida**.
* Dilengkapi pencarian dan filter tingkat kesulitan agar siswa mudah memilih jalur belajar.

### 4. Dashboard Peran Ganda & Pembatas Buku Penguji (4 Peran Instan)
* **Pelajar Pemula & Pelajar Aktif:** Menguji alur panduan dari nol maupun akun dengan riwayat progres, diskusi, dan rapor email terisi.
* **Mentor Pendidik:** Manajemen modul & bab, penyuntingan bank soal diagnostik beserta penjelasan ilmiah dan judul miskonsepsi, peta miskonsepsi siswa, serta ekspor CSV.
* **Administrator Nyakola:** Kurasi modul, pengaturan RBAC, dan pemantauan *audit activity log*.
* **Pembatas Buku Penguji & Mode Penguji Cepat:** Akses masuk satu klik untuk menguji keempat peran tanpa perlu mengisi formulir pendaftaran manual.

### 5. Balai Karsa (Forum Diskusi Kolaboratif)
* Ruang tanya-jawab dan berbagi temuan eksperimen antar-pelajar dan mentor untuk menumbuhkan budaya literasi sains bersama.

### 6. Aksesibilitas Inklusif & Optimasi Performa
* **Panel Aksesibilitas Global:** Mendukung mode **Kontras Tinggi** (*High Contrast*), penyesuaian skala teks, serta toggle **Kurangi Gerak** (*Reduced Motion*) yang menonaktifkan animasi paralaks/gulir halus secara instan.
* **Desain Responsif & Ramah Kuota:** Aset visual dioptimalkan ke format modern **WebP** dan **SVG**, dilengkapi dukungan PWA (`manifest.webmanifest`) dan transisi halaman yang cepat.

## Tech Stack

| Lapisan | Teknologi yang Digunakan |
| :--- | :--- |
| **Backend & Framework** | PHP 8.3, Laravel 12, Blade Template Engine |
| **Frontend & Styling** | Tailwind CSS v4, Custom CSS (`nyakola.css`), Alpine.js / Vanilla JS |
| **Grafis & Simulasi Interaktif** | Three.js (WebGL 3D), Custom Interactive SVG Engine, Lenis Smooth Scroll, AOS |
| **Database** | MySQL 8.0 (Produksi/Docker) & SQLite (Pengujian Otomatis) |
| **Build Tool & Asset Pipeline** | Vite, WebP Image Optimization, SVG Vector Assets |
| **Containerization & Server** | Docker, Docker Compose, PHP OPcache |

## Galeri Tampilan Aplikasi

### 1. Halaman Utama — Panorama Visi & Falsafah NYAKOLA
![Halaman Utama — Panorama Visi NYAKOLA](docs/screenshots/01-landing-panorama.png)

*Ilustrasi panorama energi terbarukan Nusantara (turbin angin, kincir mikrohidro, panel surya pedesaan) bersama tiga sahabat maskot NYAKOLA: Raka, Aru, dan Bara.*

### 2. Halaman Masuk & Pembatas Buku Penguji (4 Peran Instan)
![Halaman Masuk & Pembatas Buku Penguji](docs/screenshots/02-login-role-switcher.png)

*Antarmuka buku catatan belajar untuk masuk ke ruang belajar sekaligus fitur **Coba 4 Peran Secara Instan** (Pelajar Pemula, Pelajar Aktif, Mentor Pendidik, dan Administrator).*

### 3. Hero Beranda & Katalog Modul STEM
![Hero Beranda & Katalog Modul STEM](docs/screenshots/03-hero-katalog.png)

*Daftar modul pembelajaran STEM terstruktur berdasarkan rumpun keilmuan dan tingkat kesulitan.*

### 4. Studio Simulasi Interaktif (3D & Diagram Telemetri)
![Studio Simulasi Interaktif](docs/screenshots/04-studio-simulasi.png)

*Ruang laboratorium virtual interaktif untuk menguji parameter fisika secara real-time dengan panduan misi.*

### 5. Dashboard Mentor & Analitik Miskonsepsi
![Dashboard Mentor & Analitik Miskonsepsi](docs/screenshots/05-dashboard-mentor.png)

*Panel analitik pendidik untuk memantau pemetaan miskonsepsi siswa dan menyunting bank soal.*

## Cara Penggunaan

### Opsi A — Menjalankan dengan Docker (Direkomendasikan)

Pastikan **Docker Desktop** sudah terpasang dan berjalan di perangkat Anda.

1. **Clone repository ini:**
   ```bash
   git clone <url-repository-github-anda>
   cd nyakola-stem
   ```

2. **Jalankan container aplikasi dan database:**
   ```bash
   docker compose up -d --build
   ```
   *(Container otomatis menjalankan instalasi dependensi, migrasi database, dan pengisian data awal/seeder modul STEM).*

3. **Buka aplikasi di browser:**
   Akses **`http://localhost:18080`** (atau sesuaikan mapping port di `compose.yaml` jika port `18080` sedang digunakan aplikasi lain).

### Opsi B — Menjalankan Secara Lokal (PHP & Node.js)

Pastikan **PHP >= 8.4.1** (disarankan PHP 8.5 / 8.6), **Composer**, **Node.js >= 20**, dan **MySQL/SQLite** telah terpasang.

1. **Install dependensi backend dan frontend:**
   ```bash
   composer install
   npm install
   ```

2. **Siapkan file konfigurasi `.env` dan kunci aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Jalankan migrasi database beserta data seeder:**
   ```bash
   php artisan migrate --seed
   ```

4. **Build aset frontend dan jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```

5. **Akses di browser:**
   Buka **`http://127.0.0.1:8000`**.

### Akun Demo & Mode Penguji

Untuk mempermudah eksplorasi fitur setiap peran tanpa perlu mendaftar dari awal:
* Buka halaman **Masuk** (`/login`) untuk menggunakan fitur **Coba 4 Peran Secara Instan** (*Galih Pratama — Pelajar Pemula*, *Nadia Suryani — Pelajar Aktif*, *Ir. Hendra Wijaya — Mentor Pendidik*, atau *Administrator Nyakola*), atau gunakan tombol **Mode Penguji** di pojok kiri bawah layar.