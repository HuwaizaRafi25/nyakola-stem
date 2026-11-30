# NYAKOLA — Platform Pembelajaran STEM Adaptif & Laboratorium Virtual Energi Terbarukan Nusantara

> **"Every Shell Holds a Secret. Every Clue Leads to the Truth."**  
> Karya Kompetisi Web Development **HORIZON 2026 (Crack The Egg)**  
> **Sub-Tema 2:** *Membangun Platform Pembelajaran Digital Interaktif melalui Visualisasi dan Simulasi*  
> **Mendukung:** SDG 4 (*Quality Education* — Target 4.7) & SDG 7 (*Affordable and Clean Energy* — Net Zero Emission 2060)

---

## 1. Latar Belakang & Esensi "Crack The Egg"

Di permukaan (*cangkang telur*), rendahnya capaian literasi STEM pelajar Indonesia pada asesmen PISA sering disalahartikan sebagai kurangnya minat belajar siswa. Namun ketika cangkang tersebut dikupas, terdapat **tiga akar masalah struktural** yang tersembunyi:

1. **Ilusi Pemahaman (*The Illusion of Competence*):** Pembelajaran konvensional melompat langsung ke hafalan rumus tanpa jembatan konseptual, dan sistem evaluasi biasa gagal membedakan antara siswa yang benar-benar paham, menebak beruntung (*lucky guess*), atau memegang miskonsepsi fatal dengan keyakinan tinggi (*critical misconception*).
2. **Kesenjangan Akses Laboratorium Fisik Energi Terbarukan:** Indonesia tengah mempercepat transisi menuju **Net Zero Emission (NZE) 2060**, dan institusi vokasi seperti **Politeknik Manufaktur Bandung (Polman Bandung)** melalui kolaborasi bilateral Indonesia–Swiss (**RESD — Renewable Energy Skills Development**) aktif mengembangkan pusat kompetensi PLTS dan penyimpanan baterai. Namun perangkat laboratorium fisik berstandar industri sangat mahal dan belum terjangkau oleh ribuan sekolah menengah maupun daerah 3T.
3. **Keterbatasan Kreasi Konten Simulasi bagi Pendidik:** Banyak platform simulasi statis mengharuskan pemrograman ulang setiap kali dosen atau guru ingin menambahkan modul dan studi kasus baru.

**NYAKOLA** hadir memecahkan ketiga lapisan masalah tersebut dalam satu ekosistem terbuka yang memadukan **sains pedagogis modern**, **simulasi WebGL 3D interaktif**, serta **falsafah pendidikan Nusantara**.

---

## 2. Falsafah Budaya Nusantara & Sains Pedagogis

Kata **Nyakola** diambil dari falsafah masyarakat adat Sunda (seperti di Kampung Naga), yang berarti bukan sekadar bersekolah mengejar nilai kognitif, melainkan membentuk manusia yang *bener* (berintegritas), peka terhadap kelestarian lingkungan, dan bijak menerapkan ilmu di masyarakat.

| Falsafah & Sains Pedagogi | Landasan Literatur / Budaya | Implementasi Nyata pada Arsitektur NYAKOLA |
| :--- | :--- | :--- |
| ***Ing Ngarsa Sung Tuladha*** | Ki Hajar Dewantara (*Di depan memberi teladan*) | **Raka si Komodo** memandu pengantar kasus lapangan (*Crack the Egg*) dan ruang baca kontekstual. |
| ***Ing Madya Mangun Karsa*** | Ki Hajar Dewantara (*Di tengah membangun karsa*) | **Tara si Cendrawasih** menghidupkan dialektika di **Ruang Karsa** & forum komunitas **Balai Karsa** beserta ringkasan diskusi AI (*Kilas Karsa*). |
| ***Tut Wuri Handayani*** | Ki Hajar Dewantara (*Di belakang memberi dorongan*) | **Bara si Badak Jawa** mendampingi eksperimen 3D dan menjadi **Socratic AI Tutor** yang menuntun lewat pertanyaan, bukan menyuapi jawaban instan. |
| ***Cikaracak Ninggang Batu*** | Peribahasa Sunda & **Cognitive Load Theory** (Sweller, 1988, 2011) | Materi dipecah bertahap (Analogi Lokal $\rightarrow$ Mekanisme Fisis $\rightarrow$ Analisis Kurva $\rightarrow$ *Step-Reveal Worked Example* $\rightarrow$ Misi Simulasi). |
| **Confidence-Based Marking (CBM)** | Gardner-Medwin (2006) & **Self-Regulated Learning** (Zimmerman, 2002) | Memadukan jawaban diagnostik (1 soal per layar) dengan tingkat keyakinan siswa untuk mendeteksi miskonsepsi kritis dan menyusun *Class Misconception Heatmap* bagi pendidik. |
| **Zone of Proximal Development & Spaced Repetition** | Vygotsky (1978); Ebbinghaus; Bantahan Mitos VAK (Pashler dkk., 2008; Rohrer & Pashler, 2012) | Kalibrasi profil kognitif awal, penyajian multimodal sesuai sifat materi, serta pengiriman **Email Rapor & Pengingat Kurva Lupa** otomatis. |

---

## 3. Tujuan & Keunggulan NYAKOLA Dibanding PhET

PhET Colorado merupakan referensi simulasi sains yang sangat baik dan menginspirasi pengembangan NYAKOLA. Keunggulan spesifik yang ditawarkan NYAKOLA untuk konteks Indonesia meliputi:
* **Integrasi Sistem Hulu ke Hilir:** Merangkai langsung konversi fotovoltai panel surya (**Modul EBT-01: Solar Cell**) menuju regulasi MPPT/PWM, tahapan CC-CV, dan manajemen *State of Charge / Depth of Discharge* baterai (**Modul EBT-02: Battery & Battery Charger**).
* **Koreografi Video Mentor Tersinkronisasi 3D (*Human Touch*):** Penjelasan video 3 menit fasilitator manusia menggerakkan parameter objek 3D secara otomatis sebelum diambil alih oleh siswa (*Student Override*).
* **Studio Authoring Pendidik Tanpa Koding:** Dosen dan guru dapat menyusun bab baru, soal ber-tag miskonsepsi, serta skema *hotspot* dan rumus simulasi dinamis langsung melalui web.
* **Context-Aware Socratic AI:** Bara AI membaca posisi *slider* simulasi 3D siswa secara *real-time* saat merumuskan pertanyaan bimbingan Sokrates.

---

## 4. Fitur Utama & Arsitektur 3 Peran (3-Tier RBAC)

1. **Peran Pelajar (`student`):**
   * Dashboard tenang dengan saran ritme belajar sirkadian (`Asia/Jakarta`), kartu lanjutkan belajar, dan pencatat waktu eksplorasi (*Time-on-Task*).
   * Ruang Cek Pemahaman Fokus (1 soal per layar + tingkat keyakinan CBM + pengiriman Email Rapor *Spaced Repetition*).
   * Ruang Baca Fokus (`max-w-3xl`) dengan *Step-Reveal Worked Examples* dan narasi suara Bahasa Indonesia (Web Speech API).
   * Studio Simulasi 3D WebGL (`OrbitControls` $360^\circ$, 4 *Camera Presets*, *Raycasting Click-to-Inspect* komponen 3D, Plotter Kurva I-V/MPP & CC-CV *real-time*, Synthesizer Audio Fisika Prosedural Web Audio API, dan Sinkronisasi Video Mentor).
   * Laci **Bara AI Socratic Tutor**, **Ruang Karsa** per modul, dan forum bebas bertema **Balai Karsa**.
2. **Peran Mentor Pendidik (`mentor`):**
   * **Peta Panas Miskonsepsi Kelas (*Class Misconception Heatmap*)** dan distribusi 4 kuadran CBM.
   * **Studio Pembuat Modul & Simulasi Dinamis Tanpa Koding** (menggunakan *Safe Arithmetic Parser* bebas `eval()`).
   * Kelola Bab Materi, Bank Soal CBM, dan **Verifikasi Ilmiah Diskusi** (otomatis mengirim email apresiasi ke pelajar).
3. **Peran Administrator (`admin`):**
   * Kurasi & Publikasi modul kiriman Mentor (otomatis mengirim email persetujuan ke Mentor).
   * Full CRUD Modul, Bab, Soal, Pengguna & RBAC, Kanal Tema & Moderasi **Balai Karsa**, Pratinjau **Kotak Surat Email** (`/kotak-surat`), serta **Audit Activity Log** transparan.

---

## 5. Tech Stack

* **Backend & Framework:** Laravel (PHP 8.3+), MySQL 8.0, Eloquent ORM, Native Session & RBAC Middleware (`EnsureUserRole`).
* **Frontend & Desain:** Blade Templates, Tailwind CSS, Custom Design System *"Fengshui Nusantara"* (`nyakola.css`), Alpine.js, Driver.js (*Interactive Step-by-Step Guide*).
* **Visualisasi 3D, Grafik & Audio:** Three.js (WebGL r128 + `OrbitControls` + Raycasting + Procedural Canvas Textures), HTML5 Canvas 2D Physics Curve Plotter, Web Audio API Procedural Physics Synthesizer, Web Speech API (TTS `id-ID`).
* **Kecerdasan Buatan:** Google Gemini 2.5 Flash API (`generativelanguage.googleapis.com`) dengan *Context-Aware Socratic Physics Fallback* & *Database Caching*.
* **Infrastruktur & Pengujian:** Docker (`Dockerfile` + `entrypoint.sh`), Railway Cloud Hosting, PHPUnit Automated Feature & Security Tests.

---

## 6. Cara Penggunaan & Akun Demo Penjurian

### A. Akses Instan 4 Peran (One-Click Demo)
Pada aplikasi yang telah di-*deploy* maupun lokal, klik tombol **"Mode Penguji"** di pojok kiri bawah layar atau buka halaman `/login` untuk masuk dengan 1 klik:

| Peran Demo | Nama & Institusi | Email Login Manual | Kata Sandi |
| :--- | :--- | :--- | :--- |
| **1. Pelajar Pemula** | Galih Pratama (SMKN 1 Majalengka) | `siswa.baru@nyakola.id` | `nyakola2026` |
| **2. Pelajar Aktif** | Nadia Suryani (Polman Bandung) | `siswa.aktif@nyakola.id` | `nyakola2026` |
| **3. Mentor Pendidik** | Ir. Hendra Wijaya, M.T. (RESD Polman) | `mentor.ebt@nyakola.id` | `nyakola2026` |
| **4. Administrator** | Administrator Nyakola | `admin@nyakola.id` | `nyakola2026` |

### B. Instalasi Lokal
```bash
git clone <url-repository-github-nyakola>
cd nyakola
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
