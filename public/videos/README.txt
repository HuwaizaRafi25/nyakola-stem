# Daftar Penamaan File Video Pengiring Mentor NYAKOLA (5 File per Modul)

Letakkan 5 video hasil rekaman per babak ke folder modul masing-masing.
Sistem Studio 3D NYAKOLA akan mendeteksi file ini secara otomatis dan menyesuaikan durasi babak dengan durasi asli video.

## E11-05 — Solar Cell: Konversi Energi Fotovoltaik (`public/videos/e11-05/`)
- `00-opening.mp4` -> Opening: Konteks Desa & Pompa Irigasi (tampil penuh menutupi panel 3D)
- `01-babak-1.mp4` -> Babak 1: Orientasi & Panen Foton (12:00, 15°, 26°C, ~267W)
- `02-babak-2.mp4` -> Babak 2: Efek Iradiasi vs Arus Isc (16:00, 38°, ~98W)
- `03-babak-3.mp4` -> Babak 3: Thermal Derating (60°C, ~200W)
- `04-babak-4.mp4` -> Babak 4 & Penutupan: Titik MPPT Optimal Misi (25°C, 12°, MPPT, ~269W; membesar otomatis di akhir sebagai tantangan)

## E12-01 — Battery & Battery Charger: Sistem Penyimpanan Energi (`public/videos/e12-01/`)
- `00-opening.mp4` -> Opening: Posyandu & Kulkas Vaksin (tampil penuh menutupi panel 3D)
- `01-babak-1.mp4` -> Babak 1: Panen Siang & Arsitektur ESS
- `02-babak-2.mp4` -> Babak 2: Duel MPPT vs PWM (beban 180W, ~1,5A)
- `03-babak-3.mp4` -> Babak 3: Otonomi Malam & Risiko Blackout (malam, SoC 12%, 320W)
- `04-babak-4.mp4` -> Babak 4 & Penutupan: Keseimbangan Mikrogrid Aman (MPPT, SoC 78%, 140W; membesar otomatis di akhir sebagai tantangan)

## Modul Baru Masa Depan (`public/videos/{kode-modul-huruf-kecil}/`)
- Contoh: `public/videos/s10-05/00-opening.mp4`, `01-babak-1.mp4`, `02-babak-2.mp4`, `03-babak-3.mp4`, `04-babak-4.mp4`.
- Jika file babak belum tersedia, sistem otomatis jatuh ke video legacy (jika ada) atau mode narasi kartu interaktif tanpa error.
