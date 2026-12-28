# DESIGN.md: pegangan desain NYAKOLA

Dokumen ini berlaku untuk setiap halaman, komponen, teks, dan modul NYAKOLA. Baca sebelum mengubah tampilan atau alur. Kalau ada aturan yang perlu diubah, ubah dokumen ini dulu dalam PR yang sama.

## 1. Lima prinsip

1. **Siswa selalu bisa menjawab tiga pertanyaan:** *Aku sedang apa? Untuk apa? Setelah ini ke mana?* Setiap halaman belajar punya satu tombol utama (kuning) yang menjawab "ke mana". Kalau ada dua tombol kuning di satu layar, salah satunya salah. Pengecualian: di Ringkasan Modul, tahap *Kamu di sini* pada Alur modul juga memakai tombol kuning, karena tujuannya sama dengan kartu *Langkahmu sekarang*.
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
| **Seberapa yakin** | Pilihan *Masih ragu / Cukup yakin / Sangat yakin*. Wajib dipilih siswa di setiap soal dan tidak pernah diisi otomatis. | CBM (di UI siswa) |
| **Yakin tapi keliru** | Salah dengan "Sangat yakin". Menghalangi Paham dan Tuntas. | Miskonsepsi kritis (di UI siswa) |
| **Perbandingan mandiri** | Uraian yang diperiksa siswa sendiri dengan jawaban model dan kriteria saat penilai AI tidak aktif. Tidak dihitung ke skor. | Belum dapat dinilai otomatis |
| **Skor keyakinan** | Rata-rata poin keyakinan (0–100). | Indeks CBM |
| **Misi mandiri** | Tantangan terukur di studio pada tiap topik. | Independent Mission |
| **Tetes** | Poin belajar. Didapat dari langkah belajar nyata, satu kali per langkah. | XP, koin |
| **Runtut** | Hari belajar berturut-turut. | Streak (di UI) |
| **Hari jeda** | Penjaga runtut saat satu hari terlewat. Didapat tiap 7 hari runtut, maksimal 2. | Freeze |
| **Papan Pekan** | Peringkat tetes minggu ini, per kelas atau sekolah. Hanya bagi yang memilih tampil. | Leaderboard |
| **Balai Karsa** | Satu-satunya forum tanya-jawab. Pertanyaan bisa dikaitkan ke modul. | Forum, Ruang Karsa, diskusi modul |
| **Menunggu jawaban → Ada jawaban → ✓ Diperiksa mentor** | Status pertanyaan di Balai Karsa. *Diperiksa mentor* berarti dijawab langsung oleh mentor atau ada jawaban yang diverifikasi mentor. | Terjawab, Solved |
| **Pilihan penanya** | Jawaban yang dipilih oleh penanya sendiri. Terpisah dari pemeriksaan mentor. | Jawaban terbaik |
| **Dijawab mentor** | Jawaban yang ditulis akun mentor. Otomatis dianggap sudah diperiksa. | Verified |
| **Ruang Bersama** | Sesi belajar video terjadwal. | Meet, kelas online |
| **Studio** | Lab 3D interaktif di setiap topik atau bab: Amati, Uji A, Uji B, Bandingkan, Misi, Refleksi. | Lab, simulasi (boleh sebagai keterangan) |
| **Topik** / **Bab** | Satuan belajar di dalam modul. Modul topik punya Topik I–III, modul bab punya Bab 1–N. | Lesson, Unit |
| **Video pengiring** / **Panduan Aru** | Pemandu di studio: video tim per topik bila ada; selain itu Aru memperagakan langkah Amati. | Tutorial, Walkthrough |
| **Arsip** | Draf yang disingkirkan dari slotnya. Isinya tersimpan, hanya bisa dibaca, dan bisa dikembalikan admin selama slotnya kosong. Tombolnya *Arsipkan draf* dan *Kembalikan ke <kode>*. | Hapus draf, Sampah |
| **Revisi** | Perubahan pada modul mentor yang sudah terbit. Siswa tetap memakai versi terbit sampai admin menyetujuinya. Tombolnya *Buat revisi*, *Ajukan revisi*, *Terbitkan revisi*, dan *Batalkan revisi*. | Versi baru, Update |
| **Tarik kiriman** / **Kembalikan ke penyusun** | Mentor membuka lagi kiriman yang menunggu tinjauan / admin mengembalikannya dengan catatan. | Tolak, Reject |
| **Dicadangkan** | Slot yang disimpan untuk modul resmi dan tidak bisa diklaim mentor. | Reserved, Dikunci |
| **Studio Modul** | Tempat mentor menyusun dan mengajukan modul paket. | Studio Mentor, Studio Buat Modul |
| **Gabung sebagai mentor** | Halaman lamaran mentor (`/gabung-mentor`), terpisah dari pendaftaran siswa. Akun dibuat setelah admin menyetujui. Tautannya ada di `/daftar`, `/masuk`, `/tentang`, dan footer, bukan di navbar. | Daftar mentor |
| **Draf → Menunggu tinjauan → Perlu revisi → Terbit** | Status modul untuk mentor dan admin. | Kurasi, Pending |
| **Saran kualitas (opsional)** | Bagian Daftar periksa yang tidak menghalangi pengajuan. Hanya memuat saran yang bisa dipenuhi langsung di Studio Modul. | Standar mutu |
| **Soal penalaran (HOTS)** | Soal level C4–C6: menganalisis kasus atau data, bukan sekadar hafalan. | HOTS tanpa penjelasan |
| **Ruang mentor** | Dasbor mentor: modul yang disusun, kelas, dan pertanyaan yang perlu diperiksa. | Studio Mentor |
| **Pendamping** | Orang tua atau kakak yang melihat kemajuan lewat tautan khusus. | Wali |

Tokoh: **Raka** si Komodo (menjelaskan dengan analogi), **Aru** si Cendrawasih (pemandu di studio), **Bara** si Badak Jawa (pendamping AI di Studio). Jangan menambah tokoh baru.

## 3. Alur belajar

```
Katalog modul ─► Halaman modul (alur + "Langkahmu sekarang")
                   │
                   ├─ Cek awal (tidak dinilai)
                   ├─ Belajar: 3 topik (modul topik) atau N bab (modul bab)
                   │     materi → "Baca lebih dalam" → Studio (Amati → Uji A → Uji B →
                   │     Bandingkan → Misi → Refleksi) → 5 soal latihan
                   ├─ Evaluasi ──► Paham
                   ├─ Ujian Ketuntasan ──► Tuntas      (terbuka setelah Paham)
                   └─ Uji ingatan (≥3 hari) ──► Kokoh
```

Aturan:

- **Gerbang dijaga server.** Materi, Studio, dan Latihan Asah terbuka setelah Cek awal. Evaluasi modul topik terbuka setelah semua topik selesai; Evaluasi modul bab terbuka setelah Cek awal. Ujian Ketuntasan terbuka setelah Paham.
- **Topik terbuka berurutan.** Di modul topik, topik berikutnya terbuka setelah misi studio topik ini berhasil dan semua soal latihannya diperiksa, benar maupun keliru. Refleksi ditawarkan, tetapi tidak menahan. Topik yang pernah dibuka tetap terbuka untuk diulang. Bab di modul bab tetap bebas dibuka.
- **Soal dikirim lengkap.** *Periksa jawaban* dan *Selesai* menunggu jawaban dan tingkat keyakinan. Bila belum lengkap, halaman membuka soal pertama yang kurang, membingkai bagian yang kosong, menandai nomornya di daftar soal, dan menampilkan satu banner tipis yang bisa ditutup. Server menolak kiriman yang belum lengkap. Jawaban yang sudah diperiksa terkunci.
- **Langkah terkunci tetap terlihat.** Tombol lanjut, daftar topik, ringkasan modul, dan strip topik di studio menampilkan gembok beserta apa yang masih kurang. Pada tombol, daftar, dan strip topik, penjelasannya menempel di tombolnya (`<x-lock-tip>`), bukan toast. Gembok terbuka langsung begitu syaratnya terpenuhi. Alamat topik yang terkunci diarahkan ke topik yang perlu diselesaikan.
- **Tamu belajar dengan urutan yang sama.** Tamu bisa mengerjakan Cek awal, materi, studio, dan soal latihan topik. Progresnya hanya diingat sementara di sesi dan tidak pindah ke akun. Progres permanen, Latihan Asah, Evaluasi modul topik, Ujian Ketuntasan, tetes, runtut, dan bertanya di Balai Karsa butuh akun.
- **Syarat Paham:** skor Evaluasi ≥70%, tidak ada jawaban yang yakin tapi keliru, dan misi berhasil. Skor keyakinan bukan syarat. Status yang sudah diraih tidak turun karena mengulang.
- **Satu panduan otomatis.** Pengguna baru hanya melihat *Cara belajar di modul ini* saat Cek awal pertama. Panduan studio dibuka lewat tombol `?`.
- **Satu sumber "langkah berikutnya":** `App\Services\LearningJourney`. Dasbor dan halaman modul membaca dari sana; langkah di dalam studio topik dibaca dari `TopicFlow`. Logika langkah tidak ditulis ulang di view.
- **Kemajuan selalu tersimpan otomatis.** Jangan menambah tombol "Simpan" untuk progres belajar.
- **Tidak ada jalan buntu.** Setiap halaman hasil berakhir dengan tombol ke langkah berikutnya. Hasil Evaluasi mengarahkan ke Ujian Ketuntasan bila Paham, atau ke *Ulangi evaluasi* dan Latihan Asah bila belum (`LearningJourney::afterEvaluation`). Hasil Latihan Asah netral: *Latihan lagi* dan *Kembali ke ringkasan modul*. Setiap error menjelaskan apa yang bisa dilakukan.
- **Tanpa jalan kembali ganda.** Halaman yang tujuannya sudah ada di navbar tidak memakai tautan `←` atau breadcrumb, termasuk halaman mentor dan admin. Tautan kembali hanya untuk halaman dalam yang tujuannya berbeda dari navbar.
- **Daftar periksa tidak menghakimi.** Syarat yang belum diisi memakai lingkaran netral. Merah hanya untuk yang sudah diisi tetapi tidak lolos, atau setelah pengajuan ditolak.
- **Angka menyebut sumbernya.** Rekap di Ruang mentor menulis sumbernya dalam satu baris pendek. Sakelar *Modul saya* / *Semua modul* berlaku sama untuk kartu, miskonsepsi, hasil ujian, dan berkas rekap. Setiap miskonsepsi menyebut soalnya dan punya tindak lanjut.
- **Halaman staf dibedakan jelas.** Mentor/admin yang membuka modul melihat bar pratinjau mint yang sama di semua tahap (`learn/partials/preview-strip`), semua tahap terbuka, dan tidak menghasilkan progres atau tetes.
- **Satu pengalaman modul.** Semua modul dirender platform dengan halaman, kosakata, warna, bar pratinjau, dan Studio NYAKOLA yang sama. Modul topik ditulis sebagai paket HTML; platform mengurai isinya menjadi topik dan hanya mengambil adegan 3D-nya untuk studio. Dua modul bab (E11-05, E12-01) tetap modul bab dengan studio lengkapnya. Modul baru masuk lewat Studio Modul dan baru terbit setelah lolos `ModuleReadiness`; panel admin hanya bisa menarik modul dari katalog, menerbitkan kembali modul resmi yang ditarik, atau mengarsipkan draf mentor.
- **Yang terbit tidak berubah diam-diam.** Perubahan modul mentor menjadi revisi, ditinjau admin, lalu menggantikan versi terbit tanpa menghapus progres siswa.
- **Mutu hanya naik.** Bila dua bagian berbeda mutu, yang lemah dinaikkan. Studio, Bara, video pengiring, dan label benda tidak dikurangi demi keseragaman.
- **Kelas adalah penanda, bukan gerbang.** Semua modul terbuka untuk semua siswa. Katalog dan Peta belajarmu dibuka di kelas siswa; modul kelas lain yang sudah dimulai tetap tampil di peta, dan bila kelasnya baru punya sedikit modul, peta menawarkan fondasi dari kelas sebelumnya di rumpun pilihannya.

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
| `<x-password-input id>` | semua kolom kata sandi, dengan tombol mata untuk menampilkan isinya |
| `<x-field-mark>` / `<x-field-mark optional note>` | penanda kolom wajib (`*`) dan lencana *Opsional* di semua formulir mentor, admin, dan lamaran |
| `<x-file-input name accept>` | semua unggahan berkas; tombol bawaan browser ("Choose File") tidak boleh tampil |
| `<x-module-art :module>` | ilustrasi kartu modul: pulau megamendung mini dengan satu benda dari isi modul (adegan di `App\Support\ModuleArt::SCENES`, modul resmi dipetakan per kode). Bila tidak ada adegan yang benar-benar ada di modul, pakai adegan umum rumpun (`ModuleArt::GENERIC`). Adegan baru ditambahkan pengembang, bukan digambar ulang per modul |
| `errors/partials/body` | halaman galat 403/404/419/429: maskot, apa yang terjadi, apa yang bisa dilakukan, tombol forest. 500/503 berdiri sendiri tanpa basis data |
| `<x-lock-tip id text live>` | penjelasan gembok yang menempel di atas tombol terkunci; muncul saat disorot, difokus, atau diketuk |
| `<x-page-guide key title :steps>` | panduan "cara memakai halaman ini" pada kunjungan pertama, bisa dibuka ulang dengan tombol `?` |
| `<x-tetes-icon>`, `<x-runtut-icon>`, `<x-lencana>` | ikon gamifikasi |
| `<x-a11y-dock>` | widget aksesibilitas; satu bentuk untuk semua halaman, termasuk Ruang Belajar |
| kelas `hc-ink`, `hc-muted`, `hc-panel` | dukungan mode kontras tinggi; tambahkan pada teks dan panel baru |

**Dilarang:** pustaka tur pihak ketiga (driver.js, intro.js), teks UI berbahasa Inggris, warna di luar palet, kuning untuk dekorasi elemen UI (di dalam ilustrasi dan adegan 3D kuning boleh dipakai sebagai warna gambar), animasi yang tidak berhenti saat *kurangi gerak* aktif, dan tampilan Bootstrap/default browser yang tidak bertema.

**Adegan paket (iframe).** Untuk modul topik, `PackagePlayerController::package` menyajikan paket dalam mode adegan: CSP sandbox, tanpa kunci jawaban, dengan `package-theme.css` dan `package-scene.css`, dan hanya kartu studionya yang tampil. Materi, soal, langkah, dan penilaian dirender NYAKOLA. Paket tidak mengatur gayanya sendiri bila tema platform sudah mengaturnya.

**Studio NYAKOLA (satu bentuk untuk semua modul).** Modul topik (`learn/topic-studio`) dan modul bab (`learn/simulation`) memakai kerangka yang sama:
1. **Rel kiri** (`learn/partials/studio-rail`): kembali, ringkasan modul, materi, studio, pertanyaan modul di Balai Karsa, cara memakai studio, dan aksesibilitas.
2. **Kepala adegan:** logo, kode modul, "Studio 3D · Topik I" (atau "Pratinjau admin/mentor"), dan judul topik. Di kanan: *▶ Video pengiring* bila ada, selain itu *▶ Panduan Aru*, lalu *⤢ Perbesar studio*.
3. **Bar tujuan** di bawahnya: label koral (*Baca dulu*, *Amati*, *Coba*, *Bandingkan*, *Misi*, *Refleksi*) dan satu kalimat tujuan langkah aktif, diambil dari isi topik.
4. **Adegan di panggung yang sama.** `public/js/nyakola-studio-look.js` memberi bahan toon tiga tingkat, kontur forest, tanah krem bundar dengan garis kontur, pepohonan di kiri-kanan (tidak di depan alat), dan langit krem berkabut tipis. Tidak ada tombol kamera: adegan diputar dengan seret dan didekatkan dengan cubit atau gulir. **Mode ringan** (gambar datar) dinyalakan dari tab *Tips & alat*, dan menyala sendiri saat hemat data aktif atau memori perangkat ≤ 2 GB. **Angka langsung** (`#statsRow`) ada di bawah adegan dengan angka yang dicari bertanda panel forest.
5. **Label bagian** pada benda penting lewat `window.NYAKOLA_STUDIO.label(induk, teks, [x, y, z])`, tingginya ±22 px di semua ukuran. Benda yang disebut di materi wajib berlabel.
6. **Panel kanan** dengan tab *Langkah* (Amati dan tebak → Uji A → Uji B → Bandingkan → Misi → Refleksi; tiap langkah diakhiri satu tombol kuning ke langkah berikutnya), *Kendali & data* (penggeser misi dan tabel percobaanmu), dan *Tips & alat* (rumus kunci, salah paham yang sering muncul, batas berlakunya, istilah, alat di studio, intisari).
7. **Bara** di pojok kanan bawah adegan, membaca keadaan studio (topik, langkah, hasil uji, nilai misi). Tanpa Gemini, Bara memakai *mode ringkas*: maksud pertanyaan dikenali, lalu dijawab dari isi topik yang sedang dibuka, dan panelnya menyebut mode itu.
8. **Pemandu.** Video pengiring per topik tampil di pojok kiri bawah, berhenti saat topik berganti, dan diberi catatan bahwa angka di video bisa berbeda. Tanpa video, Panduan Aru memperagakan langkah Amati.
9. **Strip topik** di bawah: status tiap topik (*Sedang dibuka*, *Selesai*, *Latihan menunggu*, *Buka studionya*, *Baca materi dulu*, *Terkunci*), lalu *← Kembali ke materi Topik ini* dan *Ringkasan modul*. Topik yang materinya belum dibaca membuka halaman materinya, bukan studionya.
10. **Perbesar studio** untuk layar penuh (Esc untuk keluar).

Di ponsel, kepala studio dan bar tujuan berada di atas adegan (tidak menimpanya), adegan setinggi ±80% layar ditaruh di atas panel langkah, dan tombol uji menggulir kembali ke adegan saat uji berjalan. Adegan 2D (grafik Matematika, mode ringan) memakai panggung krem yang sama.

Tombol hijau tua menjalankan langkah ("▶ Jalankan Uji A"); tombol kuning membawa ke langkah berikutnya. Misi bernilai dinilai server dari nilai lulus misi (`MissionCheck`).

**Modul resmi dan modul mentor.** Kartu katalog dan halaman modul tidak menampilkan badge tingkatan; siswa melihat semua modul setara. `is_flagship` murni penanda teknis internal untuk modul resmi. Pembagian berikut adalah pegangan tim. Modul resmi (20 modul) punya adegan khusus buatan tim, label pada benda penting, nilai lulus misi yang diperiksa server, video pengiring atau Panduan Aru, materi pendalaman tiap topik, dan bank ≥100 soal. Modul mentor memakai kerangka yang sama dan baru terbit bila setiap topik punya Uji A, Uji B, bandingkan, misi, dan refleksi. Misinya dinilai dari putusan adegan sampai tim membuatkan nilai lulusnya. Misi pilihan (memilih urutan, gerbang, atau kombinasi) juga diperiksa server dari daftar pilihan yang lulus.

Kerumitan adegan tidak wajib. Yang wajib adalah tujuan yang jelas, benda yang diberi nama, dan angka yang berubah langsung saat siswa mencoba.

**Ilustrasi dan 3D.** Semua gambar NYAKOLA, baik SVG kartu modul, maskot, maupun adegan Three.js, memakai satu gaya:
- warna rata bertingkat (cel shading, `MeshToonMaterial` dengan 3 tingkat), tanpa gradien realistis atau tekstur foto;
- kontur forest `#123F30` yang tebalnya konsisten;
- palet di atas, tanpa warna baru;
- motif Nusantara secukupnya, dan tiap motif punya tempatnya sendiri:
  - **awan megamendung** (forest, pita kuning, krem, pilin kuning) untuk langit dan pijakan: pulau di hero 3D dan kartu modul, dasar panel akun;
  - **sulur bunga** untuk pemisah antarbagian di halaman yang panjang (beranda, Tentang, bab modul), dengan garis tipis di kiri-kanannya.
  Satu motif per area sudah cukup. Motif adalah aksen, bukan latar penuh.

Setiap adegan harus berasal dari isi modul yang sudah terbit. Jangan memamerkan simulasi yang tidak ada di modulnya.

**Gerak.**
- Pengungkap gulir memakai atribut `data-aos` (`fade-up` bawaan, `fade`, `fade-left`, `fade-right`, `zoom-in`) dan `data-aos-delay` (100–600). Implementasinya ada di `public/css/nyakola.css` dan layout, tanpa pustaka. Tanpa JS atau saat *kurangi gerak* aktif, semua langsung tampil.
- Pakai pada judul bagian dan kelompok kartu, bukan pada setiap paragraf. Jeda bertingkat maksimal 4 langkah.
- Animasi yang berputar sendiri lebih dari 5 detik wajib punya tombol jeda dan berhenti saat tidak terlihat atau tab disembunyikan.
- Di hero, kursor hanya memiringkan sudut pandang sedikit. Tidak ada seret, tidak ada `pointer-capture`, dan gambar diberi `draggable="false"`, supaya gulir dan klik tetap normal.

**Kesetaraan perangkat.** Tidak ada fitur yang lebih lengkap di desktop:
- semua informasi dan tindakan juga ada di 390 px sentuh, tanpa ada yang hanya muncul saat *hover*;
- target ketuk minimal 44 px;
- 3D diturunkan mutunya (DPR ≤ 1,75, tanpa bayangan di perangkat lemah), bukan dihilangkan;
- dengan mode hemat data atau tanpa WebGL, tampil gambar diam beserta keterangan yang cocok.

## 4a. Beranda

Beranda menunjukkan, lalu menjelaskan seperlunya. Urutan mata pembaca:
1. **Hero.** Judul singkat dalam *sentence case*, satu kalimat yang menjelaskan isi, lalu panggung 3D yang memutar cuplikan studio dari modul yang sudah terbit (`<x-hero-world>`). Tiap cuplikan punya pertanyaan pemantik dan angka yang berubah langsung. Angka di hero diambil dari data (jumlah modul, jumlah soal), tidak ditulis tangan.
2. **Jenjang.** Kelas 10, 11, dan 12 sebagai tangga naik dari kiri ke kanan, rata bawah di desktop, tanpa daftar judul modul.
3. **Isi per rumpun.** Judul modul yang benar-benar terbit. Kelas atau modul yang belum ada tidak dijanjikan.
4. **Cara belajar.** Tiga langkah modul dan satu contoh soal dengan *seberapa yakin* yang bisa dicoba tanpa akun.
5. **Kebiasaan dan teman belajar**, lalu **Balai Karsa**.

Tombol "Daftar gratis" di navigasi selalu kuning, di beranda maupun halaman lain, supaya ajakan daftarnya konsisten. Ini satu-satunya pengecualian aturan satu tombol kuning: tombol itu milik navigasi tamu, dan isi halaman tetap hanya punya satu tombol kuning. Di beranda, tombol lain berwarna forest atau berupa tautan. Pil dan badge tidak memakai titik hias. Cuplikan hero tampil ±8 detik dan berganti dengan memudar. Selagi 3D dimuat, panggung menampilkan pratinjau 2D dari bingkai pertama adegan pertama, lalu 3D memudar masuk di atasnya. Panggung tidak pernah kosong dan tidak memakai gambar adegan lain. Hindari klaim tanpa bukti ("terbaik", "paling lengkap", "revolusioner").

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
- [ ] Semua yang ada di desktop juga bisa dilakukan di ponsel sentuh. Target ketuk ≥44 px.
- [ ] Animasi otomatis punya jeda dan diam saat *kurangi gerak*. Gambar tidak bisa terseret.
- [ ] Studio yang diubah dicoba sampai Refleksi di satu modul topik dan satu modul bab, termasuk Perbesar studio, Bara, dan video atau Panduan Aru.
- [ ] Tidak ada bagian yang mutunya turun dibanding sebelum perubahan.
- [ ] Dicoba sebagai siswa baru, siswa aktif, mentor, admin, dan tamu.
- [ ] `npm run build` dan `php artisan test` lolos.
