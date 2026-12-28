<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use Illuminate\Support\Facades\DB;

/**
 * Memasukkan bank soal tertulis (database/data/bank/<KODE>.json) ke tabel question_items.
 * Format file dijelaskan di database/data/bank/README.md. Impor aman diulang.
 */
class BankImporter
{
    public const TYPES = ['mcq', 'multi', 'truefalse', 'short', 'essay'];

    public function __construct(private SavedAnswerRemapper $answers) {}

    public function directory(): string
    {
        return database_path('data/bank');
    }

    /** @return array<string, array{imported:int, skipped:int, errors:list<string>}> per kode modul */
    public function importAll(): array
    {
        $out = [];
        foreach (glob($this->directory().'/*.json') ?: [] as $file) {
            $code = basename($file, '.json');
            $module = Module::where('code', $code)->first();
            if (! $module) {
                $out[$code] = ['imported' => 0, 'skipped' => 0, 'errors' => ['Modul dengan kode '.$code.' belum ada.']];

                continue;
            }
            $out[$code] = $this->import($module, $file);
        }

        return $out;
    }

    /** @return array{imported:int, skipped:int, errors:list<string>} */
    public function import(Module $module, string $file): array
    {
        $check = $this->validateFile($file);
        $imported = 0;

        DB::transaction(function () use ($module, $check, &$imported): void {
            $before = QuestionItem::where('module_id', $module->id)->where('external_id', 'like', 'BANK-%')->get()->keyBy('external_id');
            $maps = [];
            foreach ($check['items'] as $n => $raw) {
                if (isset($check['bad'][$n])) {
                    continue;
                }
                $id = sprintf('BANK-%03d', $n + 1);
                $item = QuestionItem::updateOrCreate(['module_id' => $module->id, 'external_id' => $id], $this->toAttributes($raw));
                $old = $before[$id] ?? null;
                if ($old && $old->type === $item->type && in_array($item->type, ['mcq', 'multi'], true)) {
                    $maps[$item->id] = SavedAnswerRemapper::mapOptions(
                        $old->options_json, $old->answer_json['key'] ?? null, $item->options_json, $item->answer_json['key'] ?? null
                    );
                }
                $imported++;
            }
            $this->answers->module($module, $maps);
        });

        return ['imported' => $imported, 'skipped' => count($check['bad']), 'errors' => $check['errors']];
    }

    /**
     * Memeriksa satu file tanpa menyentuh database.
     *
     * @return array{items: list<array>, bad: array<int,bool>, errors: list<string>, stats: array}
     */
    public function validateFile(string $file): array
    {
        return $this->validateJson((string) @file_get_contents($file));
    }

    /** @return array{items: list<array>, bad: array<int,bool>, errors: list<string>, stats: array} */
    public function validateJson(string $json, ?int $topicCount = null): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! is_array($data['items'] ?? null)) {
            return ['items' => [], 'bad' => [], 'errors' => ['File bukan JSON bank soal yang valid.'], 'stats' => $this->stats([])];
        }

        $items = array_values($data['items']);
        $errors = [];
        $bad = [];
        foreach ($items as $n => $q) {
            $problems = $this->problems(is_array($q) ? $q : []);
            $t = is_array($q) ? ($q['t'] ?? null) : null;
            if ($topicCount !== null && $t !== null && (! is_int($t) || $t < 0 || $t >= $topicCount)) {
                $problems[] = 'topik "t" harus 0 sampai '.($topicCount - 1).', atau null untuk lintas topik';
            }
            foreach ($problems as $p) {
                $errors[] = 'Soal #'.($n + 1).': '.$p;
                $bad[$n] = true;
            }
        }

        return ['items' => $items, 'bad' => $bad, 'errors' => $errors, 'stats' => $this->stats($items)];
    }

    /**
     * Impor dari Studio Modul. Semua soal harus lolos dulu; satu soal rusak membuat berkas ditolak utuh,
     * supaya mentor tidak perlu menebak soal mana yang sudah masuk. Kunci soal diambil dari isi teksnya,
     * jadi mengunggah ulang berkas yang sama memperbarui soal, bukan menggandakannya.
     *
     * @return array{ok:bool, created:int, updated:int, errors:list<string>, stats:array}
     */
    public function importForMentor(Module $module, string $json, int $userId): array
    {
        $topicCount = max(1, count((array) ($module->topics_json ?? [])));
        $check = $this->validateJson($json, $topicCount);
        if ($check['errors'] !== [] || $check['items'] === []) {
            return ['ok' => false, 'created' => 0, 'updated' => 0, 'errors' => array_slice($check['errors'] ?: ['Berkas tidak berisi soal.'], 0, 20), 'stats' => $check['stats']];
        }

        $created = 0;
        $updated = 0;
        foreach ($check['items'] as $raw) {
            $stem = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $raw['q'])));
            $item = QuestionItem::updateOrCreate(
                ['module_id' => $module->id, 'external_id' => 'IMP-'.substr(sha1($stem), 0, 24)],
                ['source' => 'mentor', 'review_status' => 'verified', 'created_by' => $userId] + $this->toAttributes($raw)
            );
            $item->wasRecentlyCreated ? $created++ : $updated++;
        }

        return ['ok' => true, 'created' => $created, 'updated' => $updated, 'errors' => [], 'stats' => $check['stats']];
    }

    /** @return list<string> */
    private function problems(array $q): array
    {
        $p = [];
        $type = $q['y'] ?? null;
        if (! in_array($type, self::TYPES, true)) {
            return ['tipe tidak dikenal'];
        }
        if (trim((string) ($q['q'] ?? '')) === '') {
            $p[] = 'teks soal kosong';
        }
        if (! preg_match('/^C[1-6]$/', (string) ($q['l'] ?? ''))) {
            $p[] = 'level harus C1–C6';
        }
        if (trim((string) ($q['e'] ?? '')) === '') {
            $p[] = 'pembahasan kosong';
        }
        $a = $q['a'] ?? null;

        if (in_array($type, ['mcq', 'multi'], true)) {
            $opts = is_array($q['o'] ?? null) ? array_values($q['o']) : [];
            if (count($opts) < 3) {
                $p[] = 'minimal 3 opsi';
            }
            $keys = array_map(fn ($i) => chr(65 + $i), array_keys($opts));
            $answers = $type === 'mcq' ? [(string) $a] : array_map('strval', (array) $a);
            if (array_diff($answers, $keys) || ! $answers) {
                $p[] = 'kunci jawaban tidak ada di opsi';
            }
            if ($type === 'multi' && count($answers) < 2) {
                $p[] = 'pilihan ganda kompleks butuh minimal 2 jawaban benar';
            }
            foreach ($opts as $i => $o) {
                $text = trim((string) ($o[0] ?? ''));
                $why = trim((string) ($o[1] ?? ''));
                if ($text === '') {
                    $p[] = 'opsi '.chr(65 + $i).' kosong';
                }
                if (! in_array(chr(65 + $i), $answers, true) && $why === '') {
                    $p[] = 'opsi salah '.chr(65 + $i).' belum punya alasan';
                }
            }
        }
        if ($type === 'truefalse' && ! in_array($a, ['B', 'S'], true)) {
            $p[] = 'jawaban benar/salah harus "B" atau "S"';
        }
        if ($type === 'short' && (! is_array($a) || (empty($a['accepted']) && ! is_numeric($a['numeric'] ?? null)))) {
            $p[] = 'isian butuh accepted atau numeric';
        }
        if ($type === 'essay' && (! is_array($a) || trim((string) ($a['model_answer'] ?? '')) === '' || count((array) ($a['rubric'] ?? [])) < 2)) {
            $p[] = 'uraian butuh model_answer dan minimal 2 kriteria rubrik';
        }

        return $p;
    }

    private function stats(array $items): array
    {
        $levels = array_map(fn ($q) => (string) ($q['l'] ?? ''), $items);
        $types = array_count_values(array_map(fn ($q) => (string) ($q['y'] ?? '?'), $items));
        $topics = array_count_values(array_map(fn ($q) => isset($q['t']) && $q['t'] !== null ? (string) $q['t'] : 'lintas', $items));
        ksort($topics);
        $hots = count(array_filter($levels, fn ($l) => in_array($l, ['C4', 'C5', 'C6'], true)));

        return [
            'total' => count($items),
            'hots' => $hots,
            'hots_pct' => $items ? (int) round($hots / count($items) * 100) : 0,
            'essay' => $types['essay'] ?? 0,
            'types' => $types,
            'topics' => $topics,
        ];
    }

    private function toAttributes(array $q): array
    {
        $type = $q['y'];
        $level = (string) $q['l'];
        $a = $q['a'];
        $options = null;

        switch ($type) {
            case 'mcq':
            case 'multi':
                $options = [];
                foreach (array_values($q['o']) as $i => $o) {
                    $options[] = ['key' => chr(65 + $i), 'text' => (string) $o[0], 'why' => (string) ($o[1] ?? '')];
                }
                $answer = $type === 'mcq' ? ['key' => (string) $a] : ['keys' => array_values(array_map('strval', (array) $a))];
                break;
            case 'truefalse':
                $options = [['key' => 'B', 'text' => 'Benar', 'why' => ''], ['key' => 'S', 'text' => 'Salah', 'why' => '']];
                $answer = ['key' => $a];
                break;
            case 'short':
                $answer = [
                    'accepted' => array_values(array_map('strval', (array) ($a['accepted'] ?? []))),
                    'numeric' => isset($a['numeric']) && is_numeric($a['numeric']) ? (float) $a['numeric'] : null,
                    'tolerance' => (float) ($a['tolerance'] ?? 0.02),
                ];
                break;
            default:
                $answer = ['model_answer' => (string) $a['model_answer'], 'rubric' => array_values(array_map('strval', $a['rubric']))];
        }

        $rank = (int) substr($level, 1);

        return [
            'topic_index' => isset($q['t']) && $q['t'] !== null ? (int) $q['t'] : null,
            'origin_phase' => 'ujian',
            'type' => $type,
            'stem' => (string) $q['q'],
            'options_json' => $options,
            'answer_json' => $answer,
            'explanation' => (string) $q['e'],
            'concept_tag' => mb_substr((string) ($q['c'] ?? ''), 0, 78) ?: null,
            'cognitive_level' => $level,
            'is_hots' => $rank >= 4,
            'difficulty' => (int) ($q['d'] ?? ($rank <= 2 ? 1 : ($rank <= 4 ? 2 : 3))),
            'source' => 'nyakola',
            'review_status' => 'verified',
        ];
    }
}
