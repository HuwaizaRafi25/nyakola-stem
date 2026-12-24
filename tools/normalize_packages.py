"""Samakan istilah paket modul v9.3 dengan kosakata platform NYAKOLA (lihat DESIGN.md).
Idempoten: dijalankan dua kali, putaran kedua tidak mengubah apa pun.
Pakai: python tools/normalize_packages.py resources/nyakola-sains-10
"""
import re, sys, pathlib

RULES = [
    # stage tabs
    (r"\['Konsep Modul','Diagnostik','Materi & Lab','Evaluasi Akhir','Rangkuman'\]",
     "['Mulai','Cek awal','Belajar 3 topik','Evaluasi','Hasil']"),
    (r"← Konsep Modul", "← Halaman awal modul"),
    (r"Sains Kelas 10 · (S10-0\d) · STEM Foundation", r"Sains Kelas 10 · \1"),
    (r"<span>Kelas 10 · STEM Foundation · [A-Z-]+\d+</span>", "<span></span>"),
    (r"Raka \(Komodo · Ing Ngarsa Sung Tuladha\):", "Raka:"),
    (r'(<small style="color:#125b45;font-weight:700">)Materi \+ Demo Aru \+ Uji A/B \+ Misi \+ 5 Soal →(</small>)',
     r"\1Baca materi → coba di studio → misi → 5 soal\2"),
    (r"\$\{L\.tag\} · TAHU", "${L.tag} · Materi"),
    (r"'Ramah pemula'", "'Belum dibaca'"),
    (r"Percobaan \$\{mode\} · PAHAM", "Percobaan ${mode}"),
    (r"Analisis · PAHAM", "Analisis"),
    (r"Independent Mission · BERDAMPAK", "Misi mandiri"),
    (r"<small>Indeks CBM</small>", "<small>Skor keyakinan</small>"),
    (r"<small>Miskonsepsi Kritis</small>", "<small>Yakin tapi keliru</small>"),
    (r"critical_misconception:'Miskonsepsi Kritis'", "critical_misconception:'Yakin tapi keliru'"),
    (r"<b>Syarat tuntas \(sesuai main\):</b> Evaluasi Akhir ≥ 70%, Indeks CBM ≥ 85, tanpa miskonsepsi kritis, dan 3 misi mandiri lulus\.",
     "<b>Syarat Paham:</b> skor Evaluasi minimal 70%, skor keyakinan minimal 85, tidak ada jawaban yang yakin tapi keliru, dan ketiga misi mandiri berhasil. Setelah Paham, Ujian Ketuntasan di menu modul terbuka untuk membuktikan Tuntas."),
    (r"'★ NYAKOLA TUNTAS'", "'★ Paham'"),
    (r"' · Nyakola Tuntas ✓'", "' · Paham ✓'"),
    (r"'Belum tuntas'", "'Belum Paham'"),
    (r"<span[^>]*>Tahu · Paham · Berdampak</span>", ""),
    # sentence case untuk judul dan tombol (DESIGN.md bagian 6)
    (r"Peta Perjalananmu", "Peta perjalananmu"),
    (r"Tabel Pembanding Hasilmu", "Tabel pembanding hasilmu"),
    (r"<small>Misi Mandiri</small>", "<small>Misi mandiri</small>"),
    (r"Coba Misi Mandiri →", "Coba misi mandiri →"),
    (r"▶ Putar Demo", "▶ Putar demo"),
    # tombol putar di panel Aru paket Teknologi; "▶ Panduan Aru" sudah ada di kepala studio
    (r'onclick="demo\(\)">▶ (?:Demo|Panduan) Aru</button>', 'onclick="demo()">▶ Putar demo</button>'),
    # istilah baku pemandu studio: Panduan Aru (DESIGN.md bagian 2)
    (r"Demo Animasi Aru", "Panduan Aru"),
    # judul panel Aru paket Teknologi saat memperagakan langkah Amati
    (r"Aru · \$\{m==='story'\?'Demo tanpa nilai':'Petunjuk'\}", "${m==='story'?'Panduan Aru · tanpa nilai':'Aru · Petunjuk'}"),
    (r"Demo Aru", "Panduan Aru"),
    (r"'Diagnostik Awal', '5 soal pemetaan awal tanpa nilai akhir\.', 'Selesaikan Diagnostik'",
     "'Cek awal', '5 soal singkat untuk melihat apa yang sudah kamu tahu. Tidak dinilai, salah pun tidak apa-apa: jawab sejujurnya dan pilih seberapa yakin kamu.', 'Selesai, lanjut belajar'"),
    (r"'Evaluasi Akhir Modul', '10 soal baru untuk menguji penguasaan seluruh (?:Modul 0\d|bab)\.', 'Selesaikan Evaluasi Akhir'",
     "'Evaluasi', '10 soal baru dari ketiga topik. Skor minimal 70% dan tidak ada jawaban yang yakin tapi keliru untuk mendapat status Paham.', 'Kirim evaluasi'"),
    (r"<small>Diagnostik</small>", "<small>Cek awal</small>"),
    (r"<small>Evaluasi Akhir</small>", "<small>Evaluasi</small>"),
    (r"<span>Topik \$\{ROMAN\[j\]\}</span>", "<span>${ROMAN[j]}. ${TITLES[j]}</span>"),
    (r">📖 Materi</button>", ">Materi</button>"),
    (r"tp\.missionTries>=2", "tp.missionTries>=(window.NYAKOLA_SLOW?1:2)"),
    (r"Tinjau Evaluasi Akhir<", "Lihat lagi evaluasi<"),
    (r"onclick=\"goMain\(\$\{s\.diag\.done\?2:1\}\)\">\$\{s\.diag\.done\?'Lanjut ke Materi & Lab →':'Mulai Diagnostik Awal →'\}</button>",
     "onclick=\"(window.NYAKOLA_NEXT||function(){goMain(s.diag.done?2:1)})()\">${s.diag.done?'Lanjutkan dari langkah terakhir →':'Mulai cek awal →'}</button>"),
    (r'\s*<button style="background:transparent;color:#fff;border-color:#a5cbb5" onclick="openTopic\(\d,\'story\'\)">[^<]*</button>', ""),
    (r"'Tidak ada miskonsepsi kritis pada fase ini!'", "'Tidak ada jawaban yang yakin tapi keliru. Bagus!'"),
    (r"Tinjau kembali: \$\{res\.criticalTags\.join\(', '\)\}\.", "Kamu yakin tapi keliru di: ${res.criticalTags.join(', ')}. Baca lagi bagian itu sebelum lanjut."),
    (r" · CBM: <b>", " · <b>"),
    (r"key==='post'\?'Lihat Rangkuman Modul →'", "key==='post'?'Lihat hasil dan syarat Paham →'"),
    (r"mastery:'Penguasaan Mantap', lucky_guess:'Benar tapi Kurang Yakin', knowledge_gap:'Perlu Penguatan'", "mastery:'Benar dan yakin', lucky_guess:'Benar tapi ragu', knowledge_gap:'Salah dan ragu: wajar, pelajari lagi'"),
]

def main(d):
    # Konsol Windows memakai cp1252; tanpa ini tanda "→" di laporan menghentikan skrip.
    if hasattr(sys.stdout, 'reconfigure'):
        sys.stdout.reconfigure(encoding='utf-8')
    total_bad = 0
    for p in sorted(pathlib.Path(d).glob('*.html')):
        s = p.read_text(encoding='utf-8')
        report = []
        for pat, rep in RULES:
            s, n = re.subn(pat, rep, s)
            if n:
                report.append(f"{n}x {pat[:50]}")
        p.write_text(s, encoding='utf-8', newline='\n')
        print(f"== {p.name}: {len(report)} rules applied")
        for r in report:
            print('   ', r)
        # leftovers
        for bad in ['Konsep Modul', 'STEM Foundation', 'Indeks CBM', 'NYAKOLA TUNTAS', 'Nyakola Tuntas', 'Diagnostik Awal', 'Independent Mission', 'sesuai main', 'Demo Aru', 'Putar Demo']:
            c = s.count(bad)
            if c:
                total_bad += c
                print(f'    LEFTOVER {bad}: {c}')
    print('leftovers:', total_bad)

if __name__ == '__main__':
    main(sys.argv[1])
