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
