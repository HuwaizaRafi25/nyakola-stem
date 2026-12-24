# CLAUDE.md

@AGENTS.md
@DESIGN.md

## Khusus untuk Claude

- Balas dan tulis teks UI dalam bahasa Indonesia, kecuali pengguna meminta lain.
- Skill tim ada di `.claude/skills/`. Pakai `nyakola-arah` saat permintaan menyentuh mutu, aturan, atau fakta yang perlu dicek; `nyakola-ui` sebelum mengubah tampilan atau teks; `nyakola-modul` sebelum menyusun modul, materi pendalaman, atau bank soal; `nyakola-studio` sebelum mengubah studio, adegan, label, video pengiring, atau Panduan Aru.
- Setelah mengubah view, jalankan `npm run build`, lalu lihat halamannya di browser sebagai peran yang terdampak. Tes yang lolos belum membuktikan tampilannya benar.
- Commit dan push hanya bila diminta. `.env` dan isi folder `docs/` di-commit hanya dengan izin pemilik repo.
