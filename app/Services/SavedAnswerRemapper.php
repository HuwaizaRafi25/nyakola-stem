<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\Module;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Models\UserTopicMastery;

/**
 * Jawaban siswa disimpan sebagai huruf atau nomor pilihan. Bila urutan pilihan sebuah soal resmi berubah,
 * jawaban yang sudah tersimpan dipindahkan ke huruf barunya, supaya riwayat dan skor siswa tetap sama artinya.
 */
class SavedAnswerRemapper
{
    /**
     * Nomor pilihan lama => nomor pilihan baru. Dicocokkan dari teks yang sama, lalu alasannya,
     * lalu kunci dengan kunci, dan sisanya menurut urutan. Kosong bila tidak ada yang berpindah.
     *
     * @param  list<array{text: string, note?: ?string}>  $old
     * @param  list<array{text: string, note?: ?string}>  $new
     * @return array<int, int>
     */
    public static function map(array $old, ?int $oldAnswer, array $new, ?int $newAnswer): array
    {
        if ($old === [] || count($old) !== count($new)) {
            return [];
        }

        $map = [];
        foreach (['text', 'note'] as $field) {
            $values = fn (array $options) => array_map(fn ($o) => trim((string) ($o[$field] ?? '')), $options);
            [$before, $after] = [$values($old), $values($new)];
            foreach ($before as $i => $value) {
                $hits = array_keys($after, $value, true);
                if (! isset($map[$i]) && $value !== '' && count($hits) === 1 && count(array_keys($before, $value, true)) === 1 && ! in_array($hits[0], $map, true)) {
                    $map[$i] = $hits[0];
                }
            }
        }
        if ($oldAnswer !== null && $newAnswer !== null && ! isset($map[$oldAnswer]) && ! in_array($newAnswer, $map, true)) {
            $map[$oldAnswer] = $newAnswer;
        }
        $free = array_values(array_diff(array_keys($new), $map));
        foreach (array_keys($old) as $i) {
            $map[$i] ??= array_shift($free);
        }

        return array_filter($map, fn ($to, $from) => $to !== $from, ARRAY_FILTER_USE_BOTH) === [] ? [] : $map;
    }

    /** Peta untuk pilihan berbentuk {key, text, why|misconception_tag}. */
    public static function mapOptions(?array $old, ?string $oldKey, ?array $new, ?string $newKey): array
    {
        $rows = fn (?array $options) => array_map(
            fn ($o) => ['text' => (string) ($o['text'] ?? ''), 'note' => $o['why'] ?? $o['misconception_tag'] ?? null],
            array_values($options ?? [])
        );

        return self::map($rows($old), self::index($oldKey), $rows($new), self::index($newKey));
    }

    /**
     * @param  array<int, array<int, int>>  $items  question_items.id => peta
     * @param  array<string, array<int, int>>  $questions  external_id soal paket => peta
     * @param  array<int, array<string, array<int, int>>>  $studio  topik => ['pred'|'cmp'|'ref' => peta]
     */
    public function module(Module $module, array $items, array $questions = [], array $studio = []): void
    {
        $items = array_filter($items);
        $questions = array_filter($questions);
        $studio = array_filter(array_map('array_filter', $studio));

        if ($items) {
            AssessmentAttempt::where('module_id', $module->id)->each(fn ($attempt) => $this->attempt($attempt, $items));
        }
        if ($questions || $studio) {
            UserModuleProgress::where('module_id', $module->id)->whereNotNull('package_state_json')
                ->each(fn ($progress) => $this->packageState($progress, $questions, $studio));
        }
        $this->masterySources($module, $questions);
    }

    /** @param  array<int, int>  $map */
    public function diagnosticQuestion(Module $module, int $questionId, array $map): void
    {
        if (! $map) {
            return;
        }
        UserQuestionAttempt::where('diagnostic_question_id', $questionId)
            ->each(fn ($row) => $this->saveQuietly($row, ['selected_option' => self::move($row->selected_option, $map)]));
        $this->masterySources($module, [$questionId => $map]);
    }

    /** @param  array<int, array<int, int>>  $items */
    private function attempt(AssessmentAttempt $attempt, array $items): void
    {
        $order = array_map(function ($entry) use ($items) {
            if (isset($items[$entry['id'] ?? 0]) && is_array($entry['perm'] ?? null)) {
                $entry['perm'] = array_map(fn ($i) => $items[$entry['id']][$i] ?? $i, $entry['perm']);
            }

            return $entry;
        }, $attempt->item_ids_json ?? []);

        $responses = $attempt->responses_json ?? [];
        foreach ($responses as $id => $response) {
            if (isset($items[$id]) && is_array($response)) {
                $responses[$id] = $this->answerRow($response, $items[$id]);
                if (is_array($response['feedback'] ?? null)) {
                    $responses[$id]['feedback'] = $this->answerRow($response['feedback'], $items[$id]);
                }
            }
        }

        $result = $attempt->result_json;
        foreach ($result['items'] ?? [] as $n => $row) {
            if (isset($items[$row['id'] ?? 0])) {
                $result['items'][$n] = $this->answerRow($row, $items[$row['id']]);
            }
        }

        $this->saveQuietly($attempt, ['item_ids_json' => $order, 'responses_json' => $responses, 'result_json' => $result]);
    }

    private function answerRow(array $row, array $map): array
    {
        foreach (['answer', 'expected'] as $field) {
            if (isset($row[$field])) {
                $row[$field] = is_array($row[$field])
                    ? array_map(fn ($v) => self::move($v, $map), $row[$field])
                    : self::move($row[$field], $map);
            }
        }

        return $row;
    }

    private function packageState(UserModuleProgress $progress, array $questions, array $studio): void
    {
        $state = json_decode((string) $progress->package_state_json, true);
        if (! is_array($state)) {
            return;
        }
        $answers = function (mixed $saved) use ($questions): mixed {
            foreach (is_array($saved) ? $saved : [] as $id => $value) {
                $saved[$id] = isset($questions[$id]) ? self::move($value, $questions[$id]) : $value;
            }

            return $saved;
        };

        foreach (['diag', 'post'] as $phase) {
            if (isset($state[$phase]['answers'])) {
                $state[$phase]['answers'] = $answers($state[$phase]['answers']);
            }
        }
        foreach (is_array($state['topics'] ?? null) ? $state['topics'] : [] as $k => $topic) {
            if (isset($topic['quizAns'])) {
                $state['topics'][$k]['quizAns'] = $answers($topic['quizAns']);
            }
            foreach (['pred' => 'pred', 'cmp' => 'cmpAns', 'ref' => 'refAns'] as $part => $field) {
                if (isset($topic[$field], $studio[$k][$part])) {
                    $state['topics'][$k][$field] = self::move($topic[$field], $studio[$k][$part]);
                }
            }
        }

        $this->saveQuietly($progress, ['package_state_json' => json_encode($state, JSON_UNESCAPED_UNICODE)]);
    }

    /** Sumber "latihan:ID:HURUF:yakin" ikut dipindahkan supaya jawaban yang sama tidak dihitung dua kali. */
    private function masterySources(Module $module, array $questions): void
    {
        if (! $questions) {
            return;
        }
        UserTopicMastery::where('module_id', $module->id)->whereNotNull('applied_sources_json')->each(function ($row) use ($questions): void {
            $sources = array_map(function ($source) use ($questions) {
                $p = explode(':', (string) $source);
                if (count($p) === 4 && in_array($p[0], ['latihan', 'evaluasi'], true) && isset($questions[$p[1]])) {
                    $p[2] = self::move($p[2], $questions[$p[1]]);

                    return implode(':', $p);
                }

                return $source;
            }, $row->applied_sources_json ?? []);
            $this->saveQuietly($row, ['applied_sources_json' => $sources]);
        });
    }

    private function saveQuietly($model, array $values): void
    {
        $model->timestamps = false; // bukan kegiatan belajar, jadi waktunya tidak berubah
        $model->forceFill($values);
        if ($model->isDirty()) {
            $model->saveQuietly();
        }
    }

    private static function move(mixed $value, array $map): mixed
    {
        if (is_string($value) && preg_match('/^[A-F]$/', $value)) {
            return chr(65 + ($map[ord($value) - 65] ?? ord($value) - 65));
        }

        return is_numeric($value) ? ($map[(int) $value] ?? $value) : $value;
    }

    private static function index(?string $key): ?int
    {
        return $key !== null && preg_match('/^[A-F]$/', $key) ? ord($key) - 65 : null;
    }
}
