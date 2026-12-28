<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Membuat soal latihan baru dengan AI untuk Latihan Asah.
 * Soal disimpan sebagai "ai / belum ditinjau": boleh dipakai berlatih, tidak pernah dipakai
 * di Ujian Ketuntasan sebelum diverifikasi mentor. Setiap soal divalidasi bentuknya;
 * soal yang cacat dibuang, bukan diperbaiki diam-diam.
 */
class QuestionGenerator
{
    private const TYPE_SPEC = [
        'mcq' => '"type":"mcq","options":[{"key":"A","text":"...","why":"mengapa opsi ini keliru (kosongkan untuk kunci)"}, ... 4 opsi],"answer":{"key":"B"}',
        'multi' => '"type":"multi","options":[4-5 opsi seperti mcq],"answer":{"keys":["A","C"]} (2-3 kunci benar, sebut di soal "pilih semua yang benar")',
        'truefalse' => '"type":"truefalse","options":[{"key":"B","text":"Benar","why":""},{"key":"S","text":"Salah","why":""}],"answer":{"key":"B" atau "S"}',
        'short' => '"type":"short","answer":{"accepted":["jawaban persis","variasi lain"],"numeric":angka atau null,"tolerance":0.02} (jawaban satu angka/kata)',
        'essay' => '"type":"essay","answer":{"model_answer":"jawaban ideal 3-5 kalimat","rubric":["kriteria 1","kriteria 2","kriteria 3"]}',
    ];

    public function available(): bool
    {
        return NyakolaSystemService::hasGeminiKey();
    }

    /**
     * @param  array<int, string>  $types  bentuk soal berurutan sesuai preferensi
     * @return array<int, QuestionItem>
     */
    public function generate(Module $module, ?int $topic, array $types, int $count, ?User $requestedBy = null): array
    {
        if (! $this->available() || $count < 1) {
            return [];
        }

        $module->loadMissing('chapters'); // judul topik modul bab berasal dari babnya
        $topics = $module->topicTitles();
        $topicLine = $topic !== null && isset($topics[$topic])
            ? 'Topik: '.$topics[$topic].'. '.(($module->topics_json[$topic]['summary'] ?? '') ?: '')
            : 'Semua topik: '.implode('; ', $topics);

        $examples = QuestionItem::where('module_id', $module->id)
            ->where('review_status', 'verified')
            ->when($topic !== null, fn ($q) => $q->where('topic_index', $topic))
            ->inRandomOrder()->take(3)->get()
            ->map(fn ($q) => '- '.$q->stem)->implode("\n");

        $plan = [];
        for ($i = 0; $i < $count; $i++) {
            $plan[] = $types[$i % max(1, count($types))] ?? 'mcq';
        }
        $specs = collect(array_unique($plan))->map(fn ($t) => "{$t}: {".self::TYPE_SPEC[$t].'}')->implode("\n");

        $prompt = "Modul {$module->code} {$module->title} (kelas {$module->grade}). {$topicLine}\n"
            ."Contoh gaya soal yang sudah ada (jangan disalin):\n{$examples}\n\n"
            ."Buat {$count} soal baru dengan urutan bentuk: ".implode(', ', $plan).".\n"
            ."Aturan:\n"
            ."- Konteks keseharian Indonesia yang masuk akal bagi siswa SMA; angka realistis; satu jawaban sah.\n"
            ."- Minimal separuh soal menuntut penalaran tingkat tinggi (menganalisis, mengevaluasi, atau menerapkan pada kasus baru), bukan hafalan definisi.\n"
            ."- Pengecoh dibangun dari miskonsepsi yang nyata; isi \"why\" untuk setiap opsi salah.\n"
            ."- \"explanation\" menjelaskan langkah menuju jawaban benar (2-4 kalimat).\n"
            ."- \"level\" salah satu C2,C3,C4,C5,C6; \"hots\" true bila C4 ke atas; \"concept\" tag konsep singkat.\n"
            ."Kembalikan JSON {\"items\":[{\"stem\":\"...\",\"explanation\":\"...\",\"level\":\"C4\",\"hots\":true,\"concept\":\"...\", ...bidang sesuai bentuk}]}.\n"
            ."Spesifikasi bidang per bentuk:\n{$specs}";

        $raw = NyakolaSystemService::callGemini(
            [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'Kamu penyusun soal STEM SMA Indonesia yang cermat secara ilmiah. Jangan pernah membuat soal dengan kunci ganda atau data yang saling bertentangan.',
            true,
            0.7,
            3500,
            40
        );

        $data = $raw ? json_decode($raw, true) : null;
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        $saved = [];
        foreach ($items as $raw) {
            $clean = $this->validate(is_array($raw) ? $raw : []);
            if (! $clean) {
                continue;
            }
            $saved[] = QuestionItem::create(array_merge($clean, [
                'module_id' => $module->id,
                'topic_index' => $topic,
                'external_id' => 'AI-'.Str::upper(Str::random(10)),
                'origin_phase' => 'drill',
                'source' => 'ai',
                'review_status' => 'unreviewed',
                'created_by' => $requestedBy?->id,
                'difficulty' => ($clean['is_hots'] ?? false) ? 3 : 2,
            ]));
        }

        return $saved;
    }

    /**
     * Draf soal untuk bank modul, diminta mentor di Studio Modul. Berbeda dari soal latihan siswa di atas:
     * drafnya tidak tampil ke siswa sama sekali sebelum disetujui, dan syaratnya lebih ketat
     * (alasan tiap pengecoh, pembahasan, panjang pilihan setara, letak kunci tersebar).
     *
     * @param  string  $level  dasar | hots
     * @param  string  $type  salah satu QuestionItem::TYPES, atau "campuran"
     * @return array{status: string, saved: int} status: ok | unavailable | failed
     */
    public function draft(Module $module, ?int $topic, string $level, string $type, int $count, User $mentor): array
    {
        if (! $this->available()) {
            return ['status' => 'unavailable', 'saved' => 0];
        }

        $module->loadMissing('chapters');
        $topics = $module->topicTitles();
        $roman = ['I', 'II', 'III'];
        $scope = $topic !== null
            ? (isset($topics[$topic])
                ? 'Topik: '.$topics[$topic].'. '.($module->topics_json[$topic]['summary'] ?? '')
                : 'Topik '.($roman[$topic] ?? $topic + 1).' dari 3 topik modul ini. Judulnya belum ditentukan, jadi susun soal dari ringkasan dan tujuan belajar yang paling cocok dengan urutan itu.')
            : 'Lintas topik: setiap soal menghubungkan minimal dua topik'.($topics ? ' dari: '.implode('; ', $topics) : ' atau konsep di modul ini').'.';
        $goals = implode('; ', array_filter((array) $module->learning_goals_json));
        $plan = [];
        $cycle = $type === 'campuran' ? ['mcq', 'multi', 'short', 'mcq', 'essay'] : [$type];
        for ($i = 0; $i < $count; $i++) {
            $plan[] = $cycle[$i % count($cycle)];
        }
        $specs = collect(array_unique($plan))->map(fn ($t) => "{$t}: {".self::TYPE_SPEC[$t].'}')->implode("\n");
        $known = QuestionItem::where('module_id', $module->id)->where('review_status', '!=', 'rejected')->pluck('stem');
        $levelRule = $level === 'hots'
            ? 'Tingkat HOTS: "level" C4, C5, atau C6. Siswa menganalisis data, menilai keputusan, atau merancang. Hitungan biasa bukan HOTS walau angkanya rumit.'
            : 'Tingkat dasar: "level" C1, C2, atau C3. Siswa mengenali, menjelaskan, atau menerapkan konsep secara langsung.';

        $prompt = "Modul {$module->code} {$module->title} (kelas {$module->grade}). {$module->summary}\n{$scope}\n"
            .($goals ? "Tujuan belajar: {$goals}\n" : '')
            ."Soal yang sudah ada (jangan diulang):\n".$known->shuffle()->take(8)->map(fn ($s) => '- '.Str::limit($s, 160))->implode("\n")."\n\n"
            ."Buat {$count} soal baru dengan urutan bentuk: ".implode(', ', $plan).".\nAturan:\n"
            ."- {$levelRule}\n"
            ."- Konteks keseharian Indonesia yang masuk akal bagi siswa SMA; angka realistis dan sudah dihitung ulang; satu jawaban sah.\n"
            ."- Pilihan ganda punya 4 opsi. Setiap opsi salah berasal dari miskonsepsi nyata dan \"why\"-nya menjelaskan mengapa keliru. \"why\" opsi benar kosong.\n"
            ."- Panjang semua opsi setara; opsi benar tidak boleh paling panjang atau paling rinci. Jangan memakai opsi \"semua benar\" atau \"tidak ada\".\n"
            ."- Sebar letak kunci di antara A, B, C, dan D, juga Benar dan Salah.\n"
            ."- \"explanation\" menjelaskan langkah menuju jawaban (2-4 kalimat) tanpa menyebut huruf opsi.\n"
            ."- \"concept\" berisi nama konsep singkat.\n"
            ."Kembalikan JSON {\"items\":[{\"stem\":\"...\",\"explanation\":\"...\",\"level\":\"C4\",\"concept\":\"...\", ...bidang sesuai bentuk}]}.\n"
            ."Spesifikasi bidang per bentuk:\n{$specs}";

        $raw = NyakolaSystemService::callGemini(
            [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'Kamu penyusun soal STEM SMA Indonesia yang cermat secara ilmiah. Jangan pernah membuat soal dengan kunci ganda atau data yang saling bertentangan.',
            true,
            0.7,
            700 * $count,
            60
        );
        $data = $raw ? json_decode((string) preg_replace('/^\s*```(?:json)?\s*|\s*```\s*$/i', '', $raw), true) : null;

        $seen = $known->map(fn ($s) => $this->normalizeStem($s))->flip();
        $positions = collect(['A', 'B', 'C', 'D'])->shuffle()->all();
        $saved = 0;
        foreach (is_array($data['items'] ?? null) ? $data['items'] : [] as $candidate) {
            $clean = $this->validate(is_array($candidate) ? $candidate : []);
            if ($saved >= $count || ! $clean || ! in_array($clean['type'], $plan, true) || ! $this->draftWorthy($clean) || $seen->has($this->normalizeStem($clean['stem']))) {
                continue;
            }
            $seen->put($this->normalizeStem($clean['stem']), true);
            $clean = $this->placeKey($clean, $positions[$saved % 4]);
            $clean['cognitive_level'] ??= $level === 'hots' ? 'C4' : 'C2';
            $clean['is_hots'] = $clean['cognitive_level'] >= 'C4';

            QuestionItem::create(array_merge($clean, [
                'module_id' => $module->id,
                'topic_index' => $topic,
                'external_id' => 'DRAF-'.Str::upper(Str::random(10)),
                'origin_phase' => QuestionItem::PHASE_DRAFT,
                'source' => 'ai',
                'review_status' => 'unreviewed',
                'created_by' => $mentor->id,
                'difficulty' => $clean['is_hots'] ? 3 : 2,
            ]));
            $saved++;
        }

        return ['status' => $saved > 0 ? 'ok' : 'failed', 'saved' => $saved];
    }

    private function normalizeStem(string $stem): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($stem)));
    }

    /** Draf tanpa pembahasan, tanpa alasan pengecoh, atau yang kuncinya terbaca dari panjangnya dibuang. */
    private function draftWorthy(array $q): bool
    {
        if (mb_strlen($q['explanation']) < 20) {
            return false;
        }
        if (! in_array($q['type'], ['mcq', 'multi'], true)) {
            return true;
        }
        $keys = $q['answer_json']['keys'] ?? [$q['answer_json']['key']];
        [$right, $wrong] = collect($q['options_json'])->partition(fn ($o) => in_array($o['key'], $keys, true));
        if (count($q['options_json']) < 3 || $wrong->isEmpty() || $wrong->contains(fn ($o) => $o['why'] === '')) {
            return false;
        }
        $longestWrong = $wrong->max(fn ($o) => mb_strlen($o['text']));

        return $right->max(fn ($o) => mb_strlen($o['text'])) <= max($longestWrong * 1.6, $longestWrong + 15);
    }

    /**
     * Mengatur letak kunci supaya tidak selalu A. Pilihan angka diurutkan menaik (aturan bank soal), dan soal yang
     * pembahasannya menyebut huruf pilihan dibiarkan supaya pembahasannya tetap cocok.
     */
    private function placeKey(array $q, string $target): array
    {
        if ($q['type'] === 'truefalse') {
            $q['options_json'] = [['key' => 'B', 'text' => 'Benar', 'why' => ''], ['key' => 'S', 'text' => 'Salah', 'why' => '']];

            return $q;
        }
        $texts = $q['explanation'].' '.collect($q['options_json'])->pluck('why')->implode(' ');
        if (! in_array($q['type'], ['mcq', 'multi'], true) || preg_match('/\b(?:opsi|pilihan|jawaban)\s+[A-E]\b/iu', $texts)) {
            return $q;
        }

        $keys = $q['answer_json']['keys'] ?? [$q['answer_json']['key']];
        $options = collect($q['options_json'])->map(fn ($o) => $o + ['right' => in_array($o['key'], $keys, true)]);
        $number = fn ($o) => preg_match('/^\s*[−-]?\d+(?:[.,]\d+)?/u', $o['text'], $m) ? (float) str_replace(['−', ',', ' '], ['-', '.', ''], $m[0]) : null;
        if ($options->every(fn ($o) => $number($o) !== null)) {
            $options = $options->sortBy($number)->values();
        } else {
            $options = $options->shuffle()->values();
            if ($q['type'] === 'mcq') {
                $right = $options->firstWhere('right', true);
                $options = $options->reject(fn ($o) => $o['right'])->values();
                $options->splice(min(ord($target) - 65, $options->count()), 0, [$right]);
            }
        }
        $options = $options->values()->map(fn ($o, $i) => ['key' => chr(65 + $i)] + $o);
        $right = $options->where('right', true)->pluck('key')->values()->all();
        $q['answer_json'] = $q['type'] === 'mcq' ? ['key' => $right[0]] : ['keys' => $right];
        $q['options_json'] = $options->map(fn ($o) => ['key' => $o['key'], 'text' => $o['text'], 'why' => $o['why']])->all();

        return $q;
    }

    /** Mengembalikan atribut QuestionItem yang valid, atau null bila soal cacat. */
    public function validate(array $q): ?array
    {
        $type = (string) ($q['type'] ?? '');
        $stem = trim(strip_tags((string) ($q['stem'] ?? '')));
        if (! isset(self::TYPE_SPEC[$type]) || mb_strlen($stem) < 12) {
            return null;
        }

        $answer = is_array($q['answer'] ?? null) ? $q['answer'] : [];
        $options = [];
        if (in_array($type, ['mcq', 'multi', 'truefalse'], true)) {
            foreach ((array) ($q['options'] ?? []) as $o) {
                if (! is_array($o) || trim((string) ($o['text'] ?? '')) === '') {
                    return null;
                }
                $options[] = [
                    'key' => (string) ($o['key'] ?? ''),
                    'text' => trim(strip_tags((string) $o['text'])),
                    'why' => trim(strip_tags((string) ($o['why'] ?? ''))),
                ];
            }
            $keys = array_column($options, 'key');
            if (count($keys) !== count(array_unique($keys)) || count($options) < 2) {
                return null;
            }
        }

        switch ($type) {
            case 'mcq':
            case 'truefalse':
                if (! in_array($answer['key'] ?? null, array_column($options, 'key'), true)) {
                    return null;
                }
                $answer = ['key' => $answer['key']];
                break;
            case 'multi':
                $ks = array_values(array_unique((array) ($answer['keys'] ?? [])));
                if (count($ks) < 2 || array_diff($ks, array_column($options, 'key'))) {
                    return null;
                }
                $answer = ['keys' => $ks];
                break;
            case 'short':
                $accepted = array_values(array_filter(array_map('strval', (array) ($answer['accepted'] ?? []))));
                $numeric = isset($answer['numeric']) && is_numeric($answer['numeric']) ? (float) $answer['numeric'] : null;
                if (! $accepted && $numeric === null) {
                    return null;
                }
                $answer = ['accepted' => $accepted, 'numeric' => $numeric, 'tolerance' => (float) ($answer['tolerance'] ?? 0.02)];
                break;
            case 'essay':
                $rubric = array_values(array_filter(array_map('strval', (array) ($answer['rubric'] ?? []))));
                if (count($rubric) < 2 || trim((string) ($answer['model_answer'] ?? '')) === '') {
                    return null;
                }
                $answer = ['model_answer' => trim((string) $answer['model_answer']), 'rubric' => $rubric];
                break;
        }

        $level = strtoupper((string) ($q['level'] ?? ''));

        return [
            'type' => $type,
            'stem' => $stem,
            'options_json' => $options ?: null,
            'answer_json' => $answer,
            'explanation' => trim(strip_tags((string) ($q['explanation'] ?? ''))),
            'concept_tag' => Str::limit(trim((string) ($q['concept'] ?? '')), 78, '') ?: null,
            'cognitive_level' => preg_match('/^C[1-6]$/', $level) ? $level : null,
            'is_hots' => (bool) ($q['hots'] ?? in_array($level, ['C4', 'C5', 'C6'], true)),
        ];
    }
}
