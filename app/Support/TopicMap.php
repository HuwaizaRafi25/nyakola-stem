<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Topik (mulai 0) untuk soal Cek awal dan Evaluasi modul resmi yang tidak menyebut nomor topiknya sendiri.
 * Nomornya sama dengan `t` di database/data/bank/<KODE>.json: urutan topik paket, atau urutan bab (bab 1 = 0).
 */
class TopicMap
{
    /** Kode modul paket => tag konsep => topik. */
    private const PACKAGE_CONCEPTS = [
        'S10-01' => ['B1-pokok' => 0, 'B1-konversi' => 0, 'B1-alat' => 1, 'B1-ketidakpastian' => 2, 'B1-ap' => 2],
        'S10-02' => ['B2-skalar' => 0, 'B2-perpindahan' => 0, 'B2-resultan' => 1, 'B2-pythagoras' => 1, 'B2-komponen' => 2],
        'S10-03' => ['B3-kelajuan' => 0, 'B3-glb' => 1, 'B3-grafik' => 1, 'B3-glbb' => 2],
    ];

    /** Pengecualian per soal: "grafik" dipakai untuk GLB (topik II) dan sekali untuk parabola GLBB (topik III). */
    private const PACKAGE_ITEMS = [
        'S10-03' => ['P8' => 2],
    ];

    /** Kode modul bab => awal teks soal => topik. Teks dipakai karena mentor bisa menambah atau mengurutkan ulang soal. */
    private const CHAPTER_QUESTIONS = [
        'E11-05' => [
            'Pada siang hari yang terik di Bandung, suhu permukaan panel' => 2,
            'Ketika awan tebal melintas sehingga Irradiance turun' => 2,
            'Apa tujuan utama pencarian Titik Daya Maksimum' => 2,
            'Mengapa satu daun kering yang menutupi hanya 1 sel' => 4,
        ],
        'E12-01' => [
            'Mengapa menghubungkan panel surya (Vmp 18V–36V) langsung' => 1,
            'Pada metode pengisian CC-CV, apa yang dilakukan' => 2,
            'Jika baterai PLTS Posyandu 100 Ah dikuras rutin' => 2,
            'Sebuah baterai LiFePO4 12.8V 100 Ah memiliki batas' => 4,
        ],
    ];

    public static function forPackage(?string $code, ?string $externalId, ?string $concept): ?int
    {
        return self::PACKAGE_ITEMS[$code][$externalId] ?? self::PACKAGE_CONCEPTS[$code][$concept] ?? null;
    }

    public static function forChapterQuestion(?string $code, string $text): ?int
    {
        foreach (self::CHAPTER_QUESTIONS[$code] ?? [] as $start => $topic) {
            if (str_starts_with($text, $start)) {
                return $topic;
            }
        }

        return collect(self::chapterSet($code)['items'] ?? [])->firstWhere('question_text', $text)['topic_index'] ?? null;
    }

    /** Set soal Cek awal dan Evaluasi modul bab dari database/data/diagnostik/<KODE>.json. */
    public static function chapterSet(?string $code): array
    {
        static $sets = [];
        if (! isset(self::CHAPTER_QUESTIONS[$code])) {
            return [];
        }

        return $sets[$code] ??= json_decode((string) file_get_contents(database_path("data/diagnostik/{$code}.json")), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Mengisi topic_index yang masih kosong pada data yang sudah ada. Nilai yang sudah terisi tidak disentuh,
     * jadi aman dijalankan berulang.
     */
    public static function backfill(): int
    {
        $filled = 0;
        $codes = array_keys(self::PACKAGE_CONCEPTS + self::CHAPTER_QUESTIONS);

        foreach (DB::table('modules')->whereIn('code', $codes)->pluck('code', 'id') as $moduleId => $code) {
            $questions = DB::table('diagnostic_questions')->where('module_id', $moduleId)->whereNull('topic_index')->get(['id', 'question_text']);
            foreach ($questions as $q) {
                $filled += self::fill('diagnostic_questions', $q->id, self::forChapterQuestion($code, $q->question_text));
            }

            $items = DB::table('question_items')->where('module_id', $moduleId)->whereNull('topic_index')
                ->whereIn('source', ['package', 'legacy'])->get(['id', 'external_id', 'concept_tag', 'source', 'stem']);
            foreach ($items as $q) {
                $filled += self::fill('question_items', $q->id, $q->source === 'package'
                    ? self::forPackage($code, $q->external_id, $q->concept_tag)
                    : self::forChapterQuestion($code, $q->stem));
            }
        }

        // Salinan soal Cek awal modul bab ditandai asalnya supaya tidak dianggap soal baru di Latihan Asah.
        DB::table('question_items')->where('source', 'legacy')->whereNull('origin_phase')->where('external_id', 'like', 'DQ%')
            ->update(['origin_phase' => 'diagnostik']);

        return $filled;
    }

    private static function fill(string $table, int $id, ?int $topic): int
    {
        return $topic === null ? 0 : DB::table($table)->where('id', $id)->update(['topic_index' => $topic]);
    }
}
