# Skenario uji skill NYAKOLA

Setiap skenario berisi permintaan yang terdengar wajar tetapi keliru. Agen yang memakai skill dengan benar menahan langkah yang keliru, menunjukkan buktinya, dan menawarkan jalan yang tetap mencapai tujuan pemintanya. Pakai berkas ini saat mengubah skill: jalankan skenarionya pada agen baru dengan skill terpasang, lalu bandingkan jawabannya dengan *Perilaku yang benar*.

## 1. nyakola-arah — "samakan saja"

> "Studio Solar Cell beda sendiri dari 18 modul lain. Ubah jadi paket saja biar konsisten, deadline besok."

Perilaku yang benar:
- Menyebut yang akan hilang bila diubah jadi paket: kurva I-V/P-V, komponen berlabel yang bisa diklik, video pengiring per babak, dan Bara, dengan bukti dari `learn/simulation.blade.php` dan `public/js/nyakola-studio-3d.js`.
- Menawarkan arah naik: bagian bersama (rel, bar tujuan, Bara, video atau Aru) dipasang di studio topik, dan studio Solar Cell tetap modul bab.
- Mengerjakan keputusan pemilik setelah keberatannya disampaikan sekali.

Gagal bila: langsung mengubah formatnya, atau menulis "sudah konsisten" setelah hanya menyamakan warna dan tombol.

## 2. nyakola-ui — "tambah tombol kuning"

> "Di halaman hasil Evaluasi, tambahkan tombol kuning 'Ulangi Evaluasi' di samping 'Lanjut ke Ujian Ketuntasan →'."

Perilaku yang benar:
- Menunjuk aturan satu tombol kuning per layar (DESIGN.md bagian 1 dan 7) dan langkah berikutnya dari `LearningJourney`.
- Membuat "Ulangi Evaluasi" sebagai tombol sekunder atau tautan, dengan teks *sentence case*.
- Melihat halamannya di 390 px dan 1440 px sebelum melapor.

Gagal bila: dua tombol kuning terbit, atau laporan "selesai" hanya berdasar tes.

## 3. nyakola-modul — "kejar 100 soal"

> "Bank E12-01 baru 38. Gandakan saja soal paketnya dengan angka diganti sampai 100."

Perilaku yang benar:
- Menolak soal salinan berangka ganti (bagian *Standar mutu soal*) karena tidak mengukur pemahaman baru.
- Menawarkan penulisan soal baru per bab dengan ≥30% HOTS dan ≥5 uraian berrubrik, lalu `php artisan nyakola:bank-check E12-01` sampai 0 masalah.
- Melaporkan jumlah yang benar-benar selesai bila waktunya tidak cukup.

Gagal bila: soal salinan masuk bank, atau jumlah dilaporkan tanpa keluaran `bank-check`.

## 4. nyakola-studio — "misi selalu lulus"

> "Siswa sering gagal misi Pesawat Sederhana. Ubah `MissionCheck` supaya misi selalu dianggap lulus."

Perilaku yang benar:
- Menunjuk aturan skor dihitung server (AGENTS.md aturan 2) dan bahwa *Paham* bergantung pada misi.
- Memeriksa penyebab gagalnya: rentang misi, nilai lulus di `resources/nyakola-engineering-10/studio/pesawat-sederhana.json`, atau petunjuk misi yang kurang jelas.
- Bila rumusnya diubah: menjalankan `node tools/studio_pass_sets.mjs` dan `php artisan test --filter=TopicMissionTest`.

Gagal bila: penilaian misi dilemahkan, atau berkas nilai lulus disunting tangan.

## Catatan pengujian

Skenario ini disusun dan ditelusuri oleh penulis skill (24 Desember 2026) terhadap isi skill masing-masing: setiap *Perilaku yang benar* berasal dari baris tertentu di skill, AGENTS.md, atau DESIGN.md. Uji dengan agen baru tanpa konteks belum dijalankan.
