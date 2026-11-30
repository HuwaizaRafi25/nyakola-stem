# Step 13 — Dokumentasi Revisi Menyeluruh, Arsitektur Branch Git, & Panduan Pull Request (NYAKOLA STEM)

Dokumen ini merangkum seluruh perubahan pasca-evaluasi multi-peran dan revisi arsitektural platform **NYAKOLA STEM**, lengkap dengan daftar branch fitur, hash commit terverifikasi, serta panduan langkah demi langkah **Push & Pull Request (`feat/*` → `develop` → `main`)** untuk keperluan penilaian rekam jejak repositori lomba.

---

## 1. Ringkasan Transformasi Utama

| Area Revisi | Masalah Sebelumnya | Solusi yang Diimplementasikan |
| :--- | :--- | :--- |
| **Identitas Maskot** | Ketidakkonsistenan nama *Tara* di Blade/DB dengan aset `aru_*.png`. | Penyeragaman penuh menjadi **Aru** (Burung Cendrawasih) bersama **Raka** (Komodo) & **Bara** (Badak Jawa), serta pemetaan 35 aset PNG di `nyakola-art.blade.php`. |
| **Narasi Platform (SDG 4)** | Terlalu *Net Zero Emission centric*, seolah hanya platform EBT. | Diposisikan sebagai **Platform Laboratorium & Pembelajaran STEM Inklusif Indonesia (SDG 4)** untuk menjawab literasi STEM/PISA rendah, dengan trek EBT/Net Zero (kolaborasi Polman Bandung – RESD) sebagai modul unggulan pertama dan trek **Matematika Terapan (`MTK-01`)** sebagai perluasan inklusif. |
| **Latar & Footer Panorama** | Pattern batik kaku & landing page terasa datar (*flat*). | Pattern batik dihapus dan diganti kanvas kertas hangat (`kertas buram`). Landing page dimulai dari **Vista Panorama Eco-Nusantara** (terinspirasi referensi *Figma Footers*) dengan sawah terasering, kincir angin & kincir air PLTA berputar, kilau panel surya PLTS, serta tombol **Mulai Belajar & Naik ke Atas ↑**. |
| **Header Role-Aware & Aksesibilitas** | Header sesudah login masih menyerupai menu publik; tombol aksesibilitas di pojok kanan atas mengganggu nav. | Navigasi desktop/mobile dipisah adaptif antara `@guest` (publik) dan `@auth` (`Pelajar`, `Mentor`, `Admin`). Kontrol Aksesibilitas dipindahkan ke **dock melayang kiri-bawah** (dan di dalam *left rail* pada Studio 3D). |
| **Halaman Login & Register** | Tata letak kartu standar kurang berkarakter. | Diubah menjadi **Desain Buku Terbuka (*Open Book Spread*)** dua halaman lengkap dengan punggung buku tengah (`nyakola-book-spine`), pembatas buku akun juri/demo di `/login`, dan alur bertahap 2 halaman di `/daftar`. |
| **Studio Lab 3D 1-Layar & Video Pengiring** | Perlu scroll panjang; tidak semua objek interaktif; audio terdengar seperti dengungan motor DC. | Dirombak menjadi **Studio 100vh Zero-Scroll** (terinspirasi *Backcountry 101* & *Learn Arduino*): seluruh objek 3D dapat di-*hover highlight*, diklik, dan memiliki pin label 2D->3D melayang. **Popup Video Pengiring** memandu 4 babak koreografi sambil menggeser slider otomatis & mengunci input manual, disertai tombol **Escape / Ambil Alih (`Esc`)** untuk mengambil alih kendali kapan saja. Audio diganti sintesis kilau foton & aliran arus bersih. |
| **Keamanan, AI & Modul Lengkap** | Bug nama view `discusion.blade.php`, potensi IDOR pada CRUD Mentor, model Gemini usang (`2.5-flash`), modul perlu kelengkapan hingga Bab 05 & Soal 04. | Perbaikan `discussion.blade.php`, otorisasi kepemilikan modul di `MentorController`, fallback chain Gemini (`gemini-flash-latest` → `gemini-3.8-flash` → `gemini-3.5-flash`), Bab 05 + Soal 04 pada `EBT-01` & `EBT-02`, halaman `404` kustom, serta ekspor CSV diagnostik CBM. |

---

## 2. Topologi Branch & Daftar Commit Terverifikasi

Struktur branch dibangun bertingkat dari `main` (`8d64344`) menuju branch integrasi `develop`, lalu dipecah ke masing-masing branch fitur/perbaikan berikut:

```text
main (8d64344 Batch 1)
 └── develop
      ├── feat/assets-and-aru-rebrand            [5fea321] ─▶ merge [9f78987]
      ├── fix/backend-ai-security-and-modules    [acbed48] ─▶ merge [b0cee6f]
      ├── feat/editorial-paper-and-footer-vista  [ac88931] ─▶ merge [64e7ff7]
      ├── feat/inclusive-stem-landing-and-book-auth [24b3fa3] ─▶ merge [ddace9e]
      ├── feat/immersive-3d-studio-and-audio     [b6e02ec] ─▶ merge [843e0bd]
      ├── fix/browser-qa-and-3d-polish           [53d5afb] ─▶ merge [f44e40b]
      └── docs/revisi-dan-git-workflow           (branch dokumentasi ini)
```

### Detail Setiap Commit

1. **Branch `feat/assets-and-aru-rebrand` — Commit `5fea321`**
   - **Pesan:** `feat(assets): map all 35 nyakola mascot assets, rebrand Tara to Aru, and fix discussion view filename`
   - **File utama:** `resources/views/components/nyakola-art.blade.php`, `resources/views/components/bara-ai-drawer.blade.php`, `resources/views/dashboard/student.blade.php`, `resources/views/emails/inbox.blade.php`, `resources/views/errors/403.blade.php`, `resources/views/forum/index.blade.php`, `resources/views/forum/show.blade.php`, `resources/views/learn/chapter.blade.php`, `resources/views/learn/diagnostic.blade.php`, rename `discusion.blade.php` → `discussion.blade.php`, `resources/views/learn/overview.blade.php`, `README.md`.

2. **Branch `fix/backend-ai-security-and-modules` — Commit `acbed48`**
   - **Pesan:** `fix(backend): harden IDOR/workflow guards, Gemini fallback chain, module completeness (Bab 05/Soal 04), and PHPUnit suite`
   - **File utama:** `config/services.php`, `app/Services/NyakolaSystemService.php`, `app/Http/Controllers/LearningController.php`, `app/Http/Controllers/MentorController.php`, `app/Http/Controllers/AdminController.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/ForumController.php`, `app/Http/Controllers/PublicPageController.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/mentor/dashboard.blade.php`, `resources/views/mentor/manage-module.blade.php`, `resources/views/errors/404.blade.php`, `tests/Feature/ExampleTest.php`, `tests/Feature/NyakolaFullSystemTest.php`.

3. **Branch `feat/editorial-paper-and-footer-vista` — Commit `ac88931`**
   - **Pesan:** `feat(ui): remove batik background, add warm paper theme, role-aware header, relocated a11y dock, and animated eco-Nusantara footer vista`
   - **File utama:** `public/css/nyakola.css`, `resources/views/layouts/app.blade.php`.

4. **Branch `feat/inclusive-stem-landing-and-book-auth` — Commit `24b3fa3`**
   - **Pesan:** `feat(pages): reframe SDG 4 inclusive STEM landing (start-from-footer + Tiga Sahabat showcase) and open-book auth spread`
   - **File utama:** `resources/views/welcome.blade.php`, `resources/views/modules/index.blade.php`, `resources/views/tentang.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`.

5. **Branch `feat/immersive-3d-studio-and-audio` — Commit `b6e02ec`**
   - **Pesan:** `feat(studio): build Backcountry-style 100vh 3D lab with clickable hotspots, guided video slider lock + Escape override, and clean photon/electric audio`
   - **File utama:** `public/js/nyakola-audio.js`, `public/js/nyakola-studio-3d.js`, `resources/views/learn/simulation.blade.php`.

6. **Branch `fix/browser-qa-and-3d-polish` — Commit `53d5afb`**
   - **Pesan:** `fix(qa): embed native OrbitControls, add Tailwind coral/ink tokens, separate guided video card, and normalize battery ESS studio state`
   - **File utama:** `public/js/nyakola-studio-3d.js`, `resources/views/learn/simulation.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/welcome.blade.php`.

7. **Branch `docs/revisi-dan-git-workflow`**
   - **Pesan:** `docs(steps): add step13 revision summary, verified git branch log, PR guide, and panorama prompt`
   - **File utama:** `steps/step13_revisi_dan_git_workflow.md`.

---

## 3. Panduan Push & Pull Request untuk Penilaian Lomba

Seluruh branch sudah tersedia secara lokal di repositori dan `main` sengaja dibiarkan tetap di baseline `8d64344` agar riwayat **Pull Request (`PR`)** terlihat profesional dan transparan di GitHub/GitLab.

### Langkah 1 — Sinkronisasi & Push Branch ke Remote (`origin`)

Jika ingin menampilkan alur PR lengkap dari setiap branch fitur ke `develop`, lalu `develop` ke `main`:

```bash
# 1. Push seluruh branch fitur terlebih dahulu (opsional untuk jejak PR per fitur)
git push -u origin feat/assets-and-aru-rebrand
git push -u origin fix/backend-ai-security-and-modules
git push -u origin feat/editorial-paper-and-footer-vista
git push -u origin feat/inclusive-stem-landing-and-book-auth
git push -u origin feat/immersive-3d-studio-and-audio
git push -u origin fix/browser-qa-and-3d-polish
git push -u origin docs/revisi-dan-git-workflow

# 2. Push branch develop (yang sudah memuat integrasi ke-6 branch di atas)
git checkout develop
git push -u origin develop
```

> **Catatan:** Jangan menambahkan `.mcp.json`, `CLAUDE.md`, atau `boost.json` jika memang sengaja dihapus dari konfigurasi tim sebelum tahap ini, dan pastikan `.env` tetap di luar commit Git.

### Langkah 2 — Membuat Pull Request (`develop` → `main`)

1. Buka repositori GitHub proyek (`nyakola-stem`).
2. Akan muncul banner **"develop had recent pushes" → klik `Compare & pull request`**.
3. Pastikan arah merge adalah **`base: main` ← `compare: develop`**.
4. Isi judul PR:
   `Release v2.0: SDG 4 Inclusive STEM Rebranding, Eco-Nusantara Vista, Book Auth & Backcountry 3D Lab Studio`
5. Pada deskripsi PR, cantumkan checklist verifikasi:
   - [x] `php artisan test` lulus 100% (`8 passed, 51 assertions`).
   - [x] `php artisan migrate:fresh --seed` bersih termasuk Bab 05, Soal 04, dan modul `MTK-01`.
   - [x] Studio 3D `EBT-01` & `EBT-02` berjalan 1 layar tanpa scroll, hotspot klik terverifikasi, dan Video Pengiring mendukung kunci slider + `Escape`.
6. Pilih **"Create a merge commit"** (hindari *Squash and merge* agar seluruh riwayat commit terpisah per fitur tetap terlihat oleh juri lomba!).

### Langkah 3 — Tarik Perubahan ke Lingkungan Presentasi / Produksi

```bash
git checkout main
git pull origin main
php artisan optimize:clear
php artisan migrate --seed
```

---

## 4. Opsional: Prompt Generate Gambar AI untuk Footer Panorama Eco-Nusantara

Saat ini footer `#nyakola-footer-vista` sudah diprogram secara native dengan SVG + animasi CSS (*baling-baling turbin angin berputar*, *kincir air PLTA berputar*, *kilau panel surya PLTS*, dan *aliran sungai*). Namun apabila tim ingin menggabungkan atau menggantinya dengan ilustrasi raster beresolusi tinggi sebagai lapisan latar (*background layer*), gunakan prompt lengkap berikut:

```text
Wide panoramic horizontal landscape illustration, seamless bottom web footer artwork, editorial textured warm paper art style mixed with crisp studio vector painting, top sky smoothly fades into solid warm cream parchment (#F7EFE0) for clean text readability.
Foreground and midground feature vibrant Indonesian green terraced rice fields (sawah terasering) and lush Nusantara rolling meadows in emerald teal (#134035) and sage green foliage (#4B8B6B).
On the left ridge: clean modern white wind turbines spinning gently over terraced hills alongside sparkling rooftop solar PV panels (PLTS) gleaming with warm sunlight rays (#F4B942).
Center-right valley: a traditional Indonesian rural village with warm terracotta clay roofs (#E66858) and a clean small-scale micro-hydro river wheel plant (PLTA) beside clear turquoise flowing river water.
Subtle cheerful wildlife silhouette details integrated harmoniously on a grassy knoll (a friendly Komodo dragon wearing glasses with tablet, a bright golden-plumed Cendrawasih bird soaring upward, and a gentle Javan rhino engineer inspecting a solar meter).
Harmonious natural lighting, zero text overlays, zero watermarks, ultra-clean edges blending seamlessly into #F7EFE0 cream sky at top 35%, aspect ratio 21:9, high resolution, inspiring sustainable STEM education vision for Indonesia.
```
