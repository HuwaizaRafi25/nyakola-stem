<?php

namespace App\Support;

use App\Models\Module;

/**
 * Peta kurikulum NYAKOLA: Kelas → Rumpun → Modul → Topik.
 * Kode modul: huruf rumpun + kelas + urutan, mis. S10-04 = Sains kelas 10 modul ke-4.
 */
class Curriculum
{
    public const STRANDS = [
        'science' => ['label' => 'Sains', 'letter' => 'S', 'hint' => 'Fisika, kimia, dan biologi dari fenomena sekitar'],
        'technology' => ['label' => 'Teknologi', 'letter' => 'T', 'hint' => 'Berpikir komputasional, pemrograman, data, dan sistem digital'],
        'engineering' => ['label' => 'Rekayasa', 'letter' => 'E', 'hint' => 'Merancang, membangun, dan menguji solusi nyata'],
        'mathematics' => ['label' => 'Matematika', 'letter' => 'M', 'hint' => 'Bahasa untuk menalar pola, perubahan, dan peluang'],
    ];

    public const GRADES = [
        10 => ['phase' => 'Fondasi', 'focus' => 'Memahami konsep dari fenomena konkret di sekitar.'],
        11 => ['phase' => 'Eksplorasi', 'focus' => 'Menguji hubungan antarvariabel lewat eksperimen dan data.'],
        12 => ['phase' => 'Inovasi', 'focus' => 'Memilih dan memperbaiki solusi dengan banyak batasan nyata.'],
    ];

    public const PASS_SCORE = 75;

    /** Jeda minimal (hari) sebelum ujian ulang dapat mengokohkan penguasaan. */
    public const DURABLE_GAP_DAYS = 3;

    public static function strandLabel(?string $strand): string
    {
        return self::STRANDS[$strand]['label'] ?? 'STEM';
    }

    public static function strandFromLetter(string $letter): ?string
    {
        foreach (self::STRANDS as $key => $meta) {
            if ($meta['letter'] === strtoupper($letter)) {
                return $key;
            }
        }

        return null;
    }

    /** Mengurai kode seperti "S10-04" menjadi [strand, grade, urutan]. */
    public static function parseCode(string $code): ?array
    {
        if (! preg_match('/^([STEM])(1[0-2])-(\d{2})$/', strtoupper(trim($code)), $m)) {
            return null;
        }

        return [self::strandFromLetter($m[1]), (int) $m[2], (int) $m[3]];
    }

    /**
     * Kode berikutnya untuk modul di luar peta: urutan terbesar di peta kurikulum dan tabel modules, ditambah satu.
     * null bila nomor dua digitnya sudah habis.
     */
    public static function nextCode(string $strand, int $grade): ?string
    {
        return self::nextCodes()[$strand][$grade];
    }

    /** @return array<string, array<int, ?string>> kode berikutnya per rumpun dan kelas */
    public static function nextCodes(): array
    {
        $map = array_map(fn ($line) => str_getcsv($line)[0], file(database_path('data/peta-kurikulum.csv')));
        $last = [];
        foreach ([...$map, ...Module::whereNotNull('code')->pluck('code')] as $code) {
            if ($parsed = self::parseCode((string) $code)) {
                [$strand, $grade, $order] = $parsed;
                $last[$strand][$grade] = max($last[$strand][$grade] ?? 0, $order);
            }
        }

        $next = [];
        foreach (self::STRANDS as $strand => $meta) {
            foreach (array_keys(self::GRADES) as $grade) {
                $order = ($last[$strand][$grade] ?? 0) + 1;
                $next[$strand][$grade] = $order > 99 ? null : sprintf('%s%d-%02d', $meta['letter'], $grade, $order);
            }
        }

        return $next;
    }

    /** note: yang dikerjakan di tahap ini. unlock: syarat meraih tahap ini, ditampilkan selama belum diraih. */
    public static function stageMeta(string $stage): array
    {
        return [
            'mulai' => ['label' => 'Mulai', 'note' => 'Ikuti alur belajar modul sampai evaluasinya lulus.', 'unlock' => 'Kerjakan cek awal.'],
            'paham' => ['label' => 'Paham', 'note' => 'Buktikan lewat Ujian Ketuntasan dengan soal yang diacak.', 'unlock' => 'Skor Evaluasi minimal 70%, misi berhasil, dan tidak ada jawaban yang yakin tapi keliru.'],
            'tuntas' => ['label' => 'Tuntas', 'note' => 'Ujian lagi minimal '.self::DURABLE_GAP_DAYS.' hari kemudian supaya pemahamanmu tidak mudah luntur.', 'unlock' => 'Lulus Ujian Ketuntasan dengan skor minimal '.self::PASS_SCORE.'% tanpa jawaban yang yakin tapi keliru.'],
            'kokoh' => ['label' => 'Kokoh', 'note' => 'Pemahamanmu bertahan melewati waktu. Bantu teman di Balai Karsa.', 'unlock' => 'Lulus uji ingatan minimal '.self::DURABLE_GAP_DAYS.' hari setelah Tuntas.'],
        ][$stage] ?? ['label' => ucfirst($stage), 'note' => '', 'unlock' => ''];
    }
}
