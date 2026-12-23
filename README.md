# NYAKOLA

Belajar STEM SMA dari nol sampai paham, gratis.

NYAKOLA adalah platform belajar Science, Technology, Engineering, dan Mathematics untuk siswa SMA/sederajat di Indonesia. Setiap modul membawa siswa dari cek awal, materi, studio 3D, dan misi mandiri sampai evaluasi. Setelah itu siswa membuktikan pemahamannya lewat Ujian Ketuntasan dengan soal acak, lalu uji ingatan beberapa hari kemudian. NYAKOLA tidak dirancang untuk lulus tes tertentu. Tujuannya membentuk pelajar yang paham, jujur pada dirinya, tekun, dan mau membantu teman.

## Untuk siapa dan apa yang bisa dilakukan

### Siswa

- Memilih modul per kelas (10–12) dan rumpun. Setiap kartu modul menunjukkan isinya dengan ilustrasi.
- Mengikuti satu langkah jelas di setiap saat ("Langkahmu sekarang"). Kemajuan tersimpan otomatis.
- Menandai *seberapa yakin* pada setiap jawaban. Jawaban yang yakin tapi keliru ditandai agar diluruskan.
- Tangga penguasaan **Mulai → Paham → Tuntas → Kokoh**.
- Latihan Asah dengan pembahasan langsung. Soal latihan buatan AI menyesuaikan bentuk soal yang paling membantu siswa.
- Tetes, runtut harian dengan hari jeda, target harian, lencana karakter, dan Papan Pekan yang bisa dimatikan.
- Balai Karsa untuk bertanya dan menjawab, serta Ruang Bersama untuk sesi belajar video terjadwal.
- Profil dan tautan **pendamping** baca-saja untuk orang tua atau kakak.

### Mentor

- Studio Modul: pilih slot kurikulum → identitas dan ilustrasi → unggah paket (diperiksa otomatis) → lengkapi bank soal → ajukan.
- Meninjau soal buatan AI sebelum dipakai di ujian, dan menambah soal sendiri ke bank modulnya.

### Admin

- Menerbitkan modul yang memenuhi syarat wajib, mengelola pengguna, memoderasi Balai Karsa dan laporan Ruang Bersama.

## Isi saat ini

| Modul | Kode | Bentuk | Bank soal |
| --- | --- | --- | --- |
| Besaran dan Pengukuran | S10-01 | paket 3 topik + studio 3D | 100 |
| Vektor | S10-02 | paket 3 topik + studio 3D | 100 |
| Kinematika Gerak | S10-03 | paket 3 topik + studio 3D | 100 |
| Hukum Newton | S10-04 | paket 3 topik + studio 3D | 100 |
| Solar Cell — Konversi Energi Fotovoltaik | E11-05 | 5 bab + studio 3D + video pemandu | 40 |
| Battery Energy Storage System | E12-01 | 5 bab + studio 3D + video pemandu | 38 |

Peta kurikulum lengkap berisi 72 slot modul (`database/data/peta-kurikulum.csv`). Slot yang belum ditulis tidak tampil ke siswa dan bisa diklaim mentor di Studio Modul.

## Menjalankan

### Docker

```bash
docker compose up -d --build
```

Buka `http://localhost:18080`. Container menjalankan migrasi dan seeder secara otomatis. Atur admin pertama lewat `NYAKOLA_ADMIN_EMAIL` dan `NYAKOLA_ADMIN_PASSWORD`. Lihat [DOCKER.md](DOCKER.md).

### Lokal

Butuh PHP 8.3+, Composer, Node.js 20+, dan SQLite atau MySQL.

```bash
composer setup
php artisan migrate:fresh --seed
composer dev
```

Di luar produksi, seeder membuat akun contoh dengan sandi `nyakola2026`: `siswa.baru@nyakola.id`, `siswa.aktif@nyakola.id`, `mentor.ebt@nyakola.id`, `admin@nyakola.id`. Akun contoh tidak dibuat di produksi.

Fitur AI (Bara, soal latihan AI, penilaian uraian) aktif bila `GEMINI_API_KEY` diisi. Tanpa kunci itu, Bara memakai tutor lokal, dan siswa memeriksa uraiannya sendiri dengan jawaban model dan rubrik (uraian itu tidak dihitung ke skor ujian).

### Tes

```bash
php artisan test
php artisan nyakola:bank-check
```

## Untuk kontributor

- [AGENTS.md](AGENTS.md): peta kode, aturan yang tidak boleh dilanggar, alur menambah modul.
- [DESIGN.md](DESIGN.md): prinsip desain, kosakata baku, palet, komponen, gamifikasi, dan suara teks.
- [database/data/bank/README.md](database/data/bank/README.md): format dan standar bank soal.
- `resources/module-kit/`: master prompt untuk menyusun paket modul.

## Teknologi

Laravel 12, Blade, Alpine.js, Tailwind CSS v4 (Vite), Three.js, SQLite/MySQL, Docker. AI opsional lewat Gemini.
