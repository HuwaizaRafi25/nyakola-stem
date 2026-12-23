# CLAUDE.md

@AGENTS.md
@DESIGN.md

## Khusus untuk Claude

- Balas dan tulis teks UI dalam bahasa Indonesia, kecuali pengguna meminta lain.
- Sebelum mengubah tampilan atau teks, pakai skill `nyakola-ui`. Sebelum menyusun modul, materi pendalaman, atau bank soal, pakai skill `nyakola-modul`.
- Setelah mengubah view, jalankan `npm run build`, lalu lihat halamannya di browser sebagai peran yang terdampak. Tes yang lolos belum membuktikan tampilannya benar.
- Jangan commit atau push kecuali diminta. Jangan commit `.env` atau isi folder `docs/` tanpa izin pemilik repo.
