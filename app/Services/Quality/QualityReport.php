<?php

namespace App\Services\Quality;

/** Menuliskan hasil gerbang mutu: satu baris di terminal, Markdown untuk dibaca, JSON untuk alat lain. */
class QualityReport
{
    public const RULES = [
        'STR-01' => 'Berkas dan struktur wajib', 'STR-02' => 'Kunci JSON tidak dikenal', 'STR-03' => 'Nomor topik', 'STR-04' => 'Sisa penyusunan di soal', 'STR-05' => 'Kode modul di berkas', 'STR-06' => 'Teks terpotong tanda <',
        'OPS-01' => 'Opsi kembar', 'OPS-02' => 'Opsi merujuk opsi lain', 'OPS-03' => 'Menyebut huruf opsi yang diacak', 'OPS-04' => 'Kunci mencolok paling panjang',
        'ALS-01' => 'Alasan cetakan', 'ALS-02' => 'Alasan sama untuk dua opsi', 'ALS-03' => 'Alasan tanpa isi', 'ALS-04' => 'Alasan mengulang opsi', 'ALS-05' => 'Alasan belum menerangkan', 'ALS-06' => 'Alasan mungkin membocorkan jawaban',
        'PEM-01' => 'Pembahasan tanpa isi', 'PEM-02' => 'Pembahasan menyalin jawaban model', 'PEM-03' => 'Pembahasan cetakan', 'PEM-04' => 'Pembahasan HOTS tanpa penalaran',
        'ISI-01' => 'Kunci isian bertentangan', 'ISI-02' => 'Toleransi isian longgar', 'HIT-01' => 'Hitungan keliru',
        'MOD-01' => 'Jawaban model tanpa isi', 'MOD-02' => 'Jawaban model tanpa penalaran',
        'RUB-01' => 'Jumlah kriteria', 'RUB-02' => 'Kriteria kembar', 'RUB-03' => 'Kriteria tidak terukur', 'RUB-04' => 'Kriteria berupa judul singkat', 'RUB-05' => 'Rubrik dipakai ulang',
        'DUP-01' => 'Soal kembar dalam modul', 'DUP-02' => 'Soal berbeda angka saja', 'DUP-03' => 'Soal kembar antarmodul',
        'JML-01' => 'Jumlah soal', 'JML-02' => 'Porsi HOTS', 'JML-03' => 'Jumlah uraian', 'JML-04' => 'Sebaran topik', 'JML-05' => 'Pola benar/salah',
        'STU-01' => 'Langkah studio kurang', 'STU-02' => 'Uji A sama dengan Uji B', 'STU-03' => 'Pertanyaan studio rusak', 'STU-04' => 'Label benda',
        'MIS-01' => 'Berkas nilai lulus', 'MIS-02' => 'Misi tanpa nilai lulus', 'MIS-03' => 'Rentang misi tidak cocok', 'MIS-04' => 'Nilai lulus tak terjangkau', 'MIS-05' => 'Misi tidak bisa gagal', 'MIS-06' => 'Batas misi bocor', 'MIS-07' => 'Nilai awal sudah lulus', 'MIS-08' => 'Misi mudah ditebak', 'MIS-09' => 'Jawaban di ujung penggeser', 'MIS-10' => 'Petunjuk memuat jawaban',
        'MAT-01' => 'Kelengkapan materi pendalaman', 'MAT-02' => 'Paragraf kembar', 'MAT-03' => 'Bacaan belum menjawab mengapa', 'MAT-04' => 'Sisa penyusunan di materi', 'MAT-05' => 'Contoh satu langkah', 'MAT-06' => 'Bacaan modul bab lebih tipis',
        'KON-01' => 'Isi topik tertukar', 'KON-02' => 'Kosakata condong ke topik lain', 'KON-03' => 'Istilah tidak dipakai lagi',
        'INT-01' => 'Peta kurikulum', 'INT-02' => 'Ilustrasi kartu', 'REG-01' => 'Soal terbit hilang', 'REG-02' => 'Soal terbit berubah',
    ];

    public function line(Finding $f): string
    {
        $color = $f->level === Finding::SIGNAL ? 'yellow' : ($f->known ? 'gray' : 'red');
        $tag = $f->level === Finding::SIGNAL ? 'isyarat' : ($f->known ? 'utang lama' : 'GALAT');
        $esc = fn (string $s) => str_replace('<', '\\<', $s);

        return '  <fg='.$color.'>'.$tag.' '.$f->rule.'</> '.$f->module.' '.$f->file.($f->line ? ':'.$f->line : '').' · '.$esc($f->where).' · '.$esc($f->reason).($f->excerpt !== '' ? ' «'.$esc(mb_substr($f->excerpt, 0, 110)).'»' : '');
    }

    public function json(array $result, QualityGate $gate): string
    {
        $review = [];
        foreach (array_keys($result['modules']) as $code) {
            $review[$code] = $gate->humanReview($code);
        }

        return json_encode([
            'modul' => $result['modules'],
            'temuan' => array_map(fn (Finding $f) => $f->toArray(), $result['findings']),
            'tinjauan_manusia' => $review,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";
    }

    public function markdown(array $result, QualityGate $gate): string
    {
        $cell = fn (string $s) => str_replace(['|', "\n"], ['\\|', ' '], $s);
        $md = "# Laporan gerbang mutu NYAKOLA\n\n";
        $md .= "Galat baru menahan modul. Utang lama sudah tercatat di garis dasar. Isyarat perlu dilihat, tetapi tidak menahan.\n\n";
        $md .= "| Modul | Soal | Galat baru | Utang lama | Isyarat | Hasil |\n| --- | ---: | ---: | ---: | ---: | --- |\n";
        foreach ($result['modules'] as $code => $m) {
            $md .= "| $code | {$m['questions']} | {$m['errors_new']} | {$m['errors_known']} | {$m['signals']} | ".($m['pass'] ? 'lolos' : '**tertahan**')." |\n";
        }
        foreach (array_keys($result['modules']) as $code) {
            $md .= "\n## $code\n";
            $mine = array_filter($result['findings'], fn ($f) => $f->module === $code);
            if ($mine) {
                $md .= "\n### Pemeriksaan mesin\n\n| Tingkat | Aturan | Letak | Alasan | Kutipan |\n| --- | --- | --- | --- | --- |\n";
                foreach ($mine as $f) {
                    $level = $f->level === Finding::SIGNAL ? 'isyarat' : ($f->known ? 'utang lama' : '**galat**');
                    $md .= '| '.$level.' | '.$f->rule.' '.self::RULES[$f->rule].' | '.$f->file.($f->line ? ':'.$f->line : '').'<br>'.$cell($f->where).' | '.$cell($f->reason).' | '.$cell(mb_substr($f->excerpt, 0, 160))." |\n";
                }
            }
            $md .= "\n### Perlu penilaian manusia\n\n";
            foreach ($gate->humanReview($code) as $r) {
                $md .= '- [ ] '.$r['hal'].' · '.$r['letak'].' · '.$r['tanya']."\n";
            }
        }

        return $md;
    }
}
