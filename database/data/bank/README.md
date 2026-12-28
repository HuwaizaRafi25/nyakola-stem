# Bank soal NYAKOLA

Setiap file `<KODE>.json` di folder ini berisi soal untuk satu modul. Soalnya dipakai di **Ujian Ketuntasan** dan **Latihan Asah**. Isinya dimasukkan ke tabel `question_items` oleh `App\Services\BankImporter`, yang dipanggil di akhir `CurriculumSeeder`. Impor bisa diulang dengan aman (`updateOrCreate` per `external_id`).

Soal latihan yang sudah ada di dalam paket HTML modul (30 soal per modul) tetap diimpor oleh `PackageImporter`. Siswa sudah pernah melihat soal-soal itu, jadi ujian mendahulukan soal dari bank ini.

## Standar minimal per modul

| Ukuran | Target |
| --- | --- |
| Jumlah soal terverifikasi (paket + bank) | ≥ 100 |
| Soal HOTS (level C4–C6) | ≥ 30% |
| Soal uraian | ≥ 5 |
| Sebaran per topik | seimbang, tiap topik ≥ 20 bila modul punya 3 topik |
| Bentuk soal | campuran: pilihan ganda, pilihan ganda kompleks, benar/salah, isian, uraian |

`App\Services\ModuleReadiness` memeriksa angka-angka ini dan menampilkannya di Studio Modul. Untuk modul mentor, semuanya wajib sebelum bisa diajukan, kecuali sebaran per topik yang minimalnya 5 soal.

## Format file

```json
{
  "module": "S10-01",
  "format": "Lihat database/data/bank/README.md",
  "topics": ["opsional, judul topik untuk modul native"],
  "items": [ { ...soal... } ]
}
```

Setiap soal memakai kunci pendek:

| Kunci | Isi |
| --- | --- |
| `t` | indeks topik, mulai 0. Untuk modul paket: urutan topik di paket. Untuk modul native: urutan bab (bab 1 = 0). `null` untuk soal lintas topik. |
| `y` | tipe: `mcq`, `multi`, `truefalse`, `short`, `essay` |
| `l` | level kognitif `C1`–`C6`. C4–C6 dihitung HOTS. |
| `c` | konsep singkat (dipakai untuk analitik dan Latihan Asah) |
| `q` | teks soal |
| `o` | opsi untuk `mcq` dan `multi`: `[[teks, alasan], ...]`. Kunci A, B, C… diberikan otomatis sesuai urutan. **Opsi benar: alasan kosong `""`. Opsi salah: alasan wajib diisi**, karena alasan itulah yang ditampilkan saat siswa memilih opsi itu. |
| `a` | jawaban, lihat di bawah |
| `e` | pembahasan yang ditampilkan setelah dinilai |
| `d` | opsional, tingkat kesulitan 1–3. Jika kosong: C1–C2 = 1, C3–C4 = 2, C5–C6 = 3. |

Bentuk `a` per tipe:

- `mcq`: satu huruf, misalnya `"B"`.
- `multi`: daftar huruf, misalnya `["A","C","E"]`. Minimal dua yang benar.
- `truefalse`: `"B"` (benar) atau `"S"` (salah). Tidak perlu `o`.
- `short`: `{"accepted": ["15", "15 m/s"], "numeric": 15, "tolerance": 0.01}`. Jawaban siswa cocok jika sama persis dengan salah satu `accepted` (abaikan huruf besar, spasi, koma/titik) **atau** angkanya berselisih ≤ `max(tolerance, |numeric| × tolerance)`.
- `essay`: `{"model_answer": "...", "rubric": ["kriteria 1", "kriteria 2", ...]}`. Minimal dua kriteria. Uraian dinilai oleh `EssayGrader` (Gemini) bila `GEMINI_API_KEY` diisi. Jika tidak, uraian tidak diberi nilai palsu: siswa melihat jawaban model dan rubrik untuk memeriksa sendiri, dan uraian itu tidak dihitung ke skor ujian.

## Aturan menulis soal

1. **Soal nyata, bukan pengisi.** Setiap soal harus bisa dijawab dari materi modul dan menguji satu konsep yang jelas.
2. **Pengecoh berasal dari miskonsepsi nyata.** Alasan pada opsi salah menjelaskan mengapa siswa bisa tergoda memilihnya.
3. **Angka harus benar.** Hitung ulang setiap soal isian. Simpan hasil tanpa pembulatan di `numeric` dan tulis bentuk yang dibulatkan di `accepted`.
4. **HOTS itu menganalisis, menilai, atau merancang** (data, kasus, keputusan, rancangan). Soal hitungan biasa tetap C3 walau angkanya rumit.
5. **Uraian berkonteks Indonesia** (desa, sekolah, Posyandu, pasar) dan menuntut alasan, bukan definisi.
6. **Bahasa:** kalimat pendek, istilah dijelaskan sekali, tanpa jebakan kata.
7. **Kunci tidak bisa ditebak dari bentuknya.** Sebar huruf kunci merata, jangan tiga kali sama berturut-turut, dan buat panjang pengecoh setara dengan kunci. Pilihan angka tetap urut. "Keduanya" dan "Tidak ada" selalu terakhir.

Sebelum mengirim file baru, jalankan `php artisan nyakola:bank-check` untuk memeriksa kunci, alasan, dan jumlahnya, lalu `php artisan nyakola:quality-check <KODE> --strict` untuk memeriksa mutu isinya. Cara membaca hasilnya ada di `database/data/quality/README.md`.
