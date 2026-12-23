# DESIGN.md: pegangan desain NYAKOLA

Dokumen ini berlaku untuk setiap halaman, komponen, teks, dan modul NYAKOLA. Baca sebelum mengubah tampilan atau alur. Kalau ada aturan yang perlu diubah, ubah dokumen ini dulu dalam PR yang sama.

## 1. Lima prinsip

1. **Siswa selalu bisa menjawab tiga pertanyaan:** *Aku sedang apa? Untuk apa? Setelah ini ke mana?* Setiap halaman belajar punya satu tombol utama (kuning) yang menjawab "ke mana". Kalau ada dua tombol kuning di satu layar, salah satunya salah.
2. **Tidak ada gimik.** Tidak ada angka palsu, data contoh di akun nyata, tombol yang tidak ke mana-mana, fitur "segera hadir" yang tampil ke siswa, atau label teknis yang tidak berarti bagi siswa. Fitur yang belum selesai disembunyikan, bukan dipajang.
3. **Nilai luhur dihidupi, tidak dipamerkan.** Kejujuran muncul sebagai pilihan "seberapa yakin" dan lencana *Jujur pada diri*. Ketekunan muncul sebagai runtut dan uji ingatan. Gotong royong muncul sebagai Balai Karsa dan Ruang Bersama. Jangan menulis slogan nilai di UI.
4. **Satu atmosfer.** Semua halaman, termasuk paket modul di dalam iframe, Studio 3D, dan email, memakai palet, huruf, dan suara yang sama. Halaman yang "tiba-tiba terasa beda" dianggap bug.
5. **Belajar sampai paham, bukan sampai halaman terakhir.** Status diberikan dari bukti (ujian acak, uji ulang berjeda), bukan dari klik.

## 2. Kosakata baku

Pakai istilah ini persis. Jangan menciptakan sinonim.

| Istilah | Arti | Jangan pakai |
| --- | --- | --- |
| **Cek awal** | Soal pemetaan sebelum belajar. Tidak dinilai. | Pre-test, Diagnostik Awal |
| **Evaluasi** | Soal akhir di dalam modul. | Post-test, Evaluasi Akhir (sebagai label tombol) |
| **Mulai → Paham → Tuntas → Kokoh** | Tangga penguasaan. *Paham* dari Evaluasi + misi. *Tuntas* dari Ujian Ketuntasan. *Kokoh* dari uji ulang ≥3 hari kemudian. | NYAKOLA Tuntas, Mastered, Lulus |
| **Ujian Ketuntasan** | 20 soal acak dari bank, termasuk uraian. Lulus ≥75% dan tidak ada jawaban yang yakin tapi keliru. | Final test |
| **Uji ingatan** | Ujian Ketuntasan ulang setelah ≥3 hari untuk status Kokoh. | Remedial |
| **Latihan Asah** | Latihan dengan pembahasan langsung per soal. Tidak mengubah status. | Drill, Quiz |
| **Seberapa yakin** | Pilihan *Masih ragu / Cukup yakin / Sangat yakin*. | CBM (di UI siswa) |
| **Yakin tapi keliru** | Salah dengan "Sangat yakin". Menghalangi Paham dan Tuntas. | Miskonsepsi kritis (di UI siswa) |
| **Skor keyakinan** | Rata-rata poin keyakinan (0–100). | Indeks CBM |
| **Misi mandiri** | Tantangan terukur di studio pada tiap topik. | Independent Mission |
| **Tetes** | Poin belajar. Didapat dari langkah belajar nyata, satu kali per langkah. | XP, koin |
| **Runtut** | Hari belajar berturut-turut. | Streak (di UI) |
| **Hari jeda** | Penjaga runtut saat satu hari terlewat. Didapat tiap 7 hari runtut, maksimal 2. | Freeze |
| **Papan Pekan** | Peringkat tetes minggu ini, per kelas atau sekolah. Hanya bagi yang memilih tampil. | Leaderboard |
| **Balai Karsa** | Forum tanya-jawab. | Forum |
| **Menunggu jawaban → Ada jawaban → ✓ Diperiksa mentor** | Status pertanyaan di Balai Karsa. *Diperiksa mentor* berarti dijawab langsung oleh mentor atau ada jawaban yang diverifikasi mentor. | Terjawab, Solved |
| **Pilihan penanya** | Jawaban yang dipilih oleh penanya sendiri. Terpisah dari pemeriksaan mentor. | Jawaban terbaik |
| **Dijawab mentor** | Jawaban yang ditulis akun mentor. Otomatis dianggap sudah diperiksa. | Verified |
| **Ruang Bersama** | Sesi belajar video terjadwal. | Meet, kelas online |
| **Studio** | Lab 3D interaktif di dalam modul. | Lab, simulasi (boleh sebagai keterangan) |
| **Pendamping** | Orang tua atau kakak yang melihat kemajuan lewat tautan khusus. | Wali |

Tokoh: **Raka** si Komodo (menjelaskan dengan analogi), **Aru** si Cendrawasih (pemandu di paket modul), **Bara** si Badak Jawa (pendamping AI di Studio). Jangan menambah tokoh baru.

## 3. Alur belajar

```
Katalog modul ─► Halaman modul (alur + "Langkahmu sekarang")
                   │
                   ├─ Cek awal (tidak dinilai)
                   ├─ Belajar: 3 topik (paket) atau N bab (native)
                   │     materi → "Baca lebih dalam" → studio → misi mandiri → 5 soal
                   ├─ Evaluasi ──► Paham
                   ├─ Ujian Ketuntasan ──► Tuntas      (terbuka setelah Paham)
                   └─ Uji ingatan (≥3 hari) ──► Kokoh
```

Aturan:

- **Satu sumber "langkah berikutnya":** `App\Services\LearningJourney`. Dasbor, halaman modul, dan pemutar paket membaca dari sana atau dari `package-bridge.js` (`guide()`). Jangan menulis logika langkah kedua di view.
- **Kemajuan selalu tersimpan otomatis.** Jangan menambah tombol "Simpan" untuk progres belajar.
- **Tidak ada jalan buntu.** Setiap halaman hasil berakhir dengan tombol ke langkah berikutnya. Setiap error menjelaskan apa yang bisa dilakukan.
- **Halaman staf dibedakan jelas.** Mentor/admin yang membuka modul melihat bar "Pratinjau" dan tidak menghasilkan progres atau tetes.

## 4. Visual

**Palet** (token Tailwind di `resources/css/app.css`, prefix `nyakola-`):

| Token | Hex | Pakai untuk |
| --- | --- | --- |
| forest | `#123F30` | teks utama, panel gelap, tombol sekunder gelap |
| fresh | `#398B60` | aksen, tautan, status berhasil |
| leaf | `#68AC7B` | ilustrasi, progres |
| yellow | `#FED13A` | **hanya** tombol utama dan sorotan penting |
| cream | `#FDF4E3` | latar hangat, teks di panel forest |
| paper | `#FFFDF8` | kartu |
| mint | `#E9F2DF` | latar info, chip |
| coral | `#E66858` | peringatan, salah, Studio aktif |
| sky | `#3B8EC9` | data, grafik |

**Huruf:** Bricolage Grotesque (`font-display`) untuk judul dan angka besar; Plus Jakarta Sans untuk teks. Huruf disleksia tetap tersedia lewat menu aksesibilitas.

**Bentuk:** kartu `rounded-[1.75rem]`–`rounded-[2rem]`, tombol berbentuk pil, chip `rounded-full`. Bayangan tipis hanya saat hover. Logo tanpa bayangan.

**Komponen yang wajib dipakai ulang:**

| Komponen | Untuk |
| --- | --- |
| `.nyakola-btn-primary` / `.nyakola-btn-secondary` | tombol utama / sekunder |
| `.nyakola-surface`, `.nyakola-surface-mint` | kartu dan panel |
| `.nyakola-input` | semua input |
| `<x-module-art :module>` | ilustrasi 2D beranimasi kartu modul (adegan di `App\Support\ModuleArt::SCENES`) |
| `<x-page-guide key title :steps>` | panduan "cara memakai halaman ini" pada kunjungan pertama, bisa dibuka ulang dengan tombol `?` |
| `<x-tetes-icon>`, `<x-runtut-icon>`, `<x-lencana>` | ikon gamifikasi |
| `<x-a11y-dock>` | widget aksesibilitas; satu bentuk untuk semua halaman, termasuk Ruang Belajar |
| kelas `hc-ink`, `hc-muted`, `hc-panel` | dukungan mode kontras tinggi; tambahkan pada teks dan panel baru |

**Dilarang:** pustaka tur pihak ketiga (driver.js, intro.js), teks UI berbahasa Inggris, warna di luar palet, kuning untuk dekorasi, animasi yang tidak berhenti saat *kurangi gerak* aktif, dan tampilan Bootstrap/default browser yang tidak bertema.

**Paket modul (iframe):** `PackagePlayerController` menyisipkan `resources/css/package-theme.css` (palet, huruf, header paket disembunyikan) dan `resources/js/package-bridge.js`. Jangan mengatur gaya paket dari dalam paket bila tema platform sudah mengaturnya.

## 5. Gamifikasi

Tujuannya membuat siswa betah dan kembali besok, bukan membuat mereka mengejar angka.

- Tetes hanya untuk langkah belajar nyata, dengan kunci idempoten (`Gamification::award($user, $key, ...)`). Tidak ada tetes untuk login, membuka halaman, atau mengulang langkah yang sama.
- Besaran tetes mengikuti usaha: soal 1–2, bab 8, cek awal 10, evaluasi 20, misi 25, Paham 40, Tuntas 50, Kokoh 80, pilihan penanya di Balai Karsa 20.
- Runtut dihitung per hari WIB (`APP_TIMEZONE=Asia/Jakarta`). Hari jeda menutup hari yang terlewat secara otomatis dan tercatat di kalender.
- Target harian (20/40/80 tetes) dipilih siswa di onboarding dan bisa diubah di profil.
- Lencana menghargai karakter dan ketekunan (jujur pada diri, berani meralat, penolong, teman belajar), bukan sekadar jumlah.
- Papan Pekan direset tiap Senin, hanya menampilkan siswa yang memilih tampil, dan bisa dilihat per kelas atau per sekolah.
- Staf tidak pernah mendapat tetes.

## 6. Suara dan teks

- Bahasa Indonesia akrab, sapa dengan **kamu**. Kalimat pendek. Satu gagasan per kalimat.
- **Sentence case** untuk judul dan tombol: "Mulai cek awal", bukan "Mulai Cek Awal".
- Tombol menyebut tindakan dan tujuannya: "Lanjut ke Bab 3 →", "Simpan misi & lanjut ke Evaluasi →".
- Jelaskan *mengapa* sekali, di tempat yang dibutuhkan: "Cek awal ini tidak dinilai. …"
- Angka jujur. Kalau belum ada data, tulis apa yang perlu dilakukan untuk mendapatkannya, bukan angka nol yang menakutkan.
- Jangan menulis "sedang disusun", "coming soon", SDG, nama lomba, atau istilah internal tim di halaman siswa.
- Pesan galat: apa yang terjadi + apa yang bisa dilakukan. Contoh: "Gagal menyimpan. Periksa koneksi lalu coba lagi."

## 7. Daftar periksa sebelum menggabungkan perubahan UI

- [ ] Halaman menjawab "sedang apa, untuk apa, ke mana" dalam 5 detik.
- [ ] Hanya satu tombol kuning.
- [ ] Semua teks memakai kosakata di bagian 2.
- [ ] Tidak ada tombol, tautan, atau fitur buntu.
- [ ] Tampil benar di 390 px dan 1440 px, mode kontras tinggi, dan *kurangi gerak*.
- [ ] Dicoba sebagai siswa baru, siswa aktif, mentor, admin, dan tamu.
- [ ] `npm run build` dan `php artisan test` lolos.
