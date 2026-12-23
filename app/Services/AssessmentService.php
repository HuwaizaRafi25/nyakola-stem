<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\LearnerFormatStat;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Support\Curriculum;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Latihan Asah (drill) dan Ujian Ketuntasan (mastery).
 * - Soal ditarik dari bank, diseimbangkan per topik, dan urutan opsinya diacak per sesi.
 * - Ujian hanya memakai soal terverifikasi dan sebisa mungkin menghindari soal ujian sebelumnya.
 * - Latihan mendahulukan soal yang pernah salah, lalu soal yang belum pernah dilihat.
 */
class AssessmentService
{
    public const MASTERY_SIZE = 20;

    public const DRILL_SIZE = 10;

    /** Ujian Ketuntasan baru bermakna bila bank soal terverifikasi minimal sebanyak ini. */
    public const MIN_MASTERY_BANK = 20;

    /** Apakah bank soal modul cukup untuk Ujian Ketuntasan. */
    public static function examReady(Module $module): bool
    {
        return QuestionItem::where('module_id', $module->id)->where('review_status', 'verified')->count() >= self::MIN_MASTERY_BANK;
    }

    private const CBM_POINTS = ['mastery' => 100, 'lucky_guess' => 65, 'knowledge_gap' => 25, 'critical_misconception' => 0];

    public function __construct(
        private EssayGrader $essayGrader,
        private LearningJourney $journey,
        private Gamification $rewards,
    ) {}

    public function openAttempt(User $user, Module $module, string $kind, ?int $topic = null, array $extraItemIds = []): AssessmentAttempt
    {
        $existing = AssessmentAttempt::where('user_id', $user->id)
            ->where('module_id', $module->id)
            ->where('kind', $kind)
            ->where('status', 'in_progress')
            ->latest()
            ->first();

        if ($existing && ($kind === 'mastery' || $existing->topic_index === $topic)) {
            return $existing;
        }
        if ($existing) {
            $existing->delete(); // latihan lama yang belum dikirim untuk topik lain dibuang
        }

        $items = $kind === 'mastery'
            ? $this->pickMastery($user, $module)
            : $this->pickDrill($user, $module, $topic, $extraItemIds);

        $order = $items->map(fn (QuestionItem $q) => [
            'id' => $q->id,
            'perm' => $this->permutation($q),
        ])->values()->all();

        return AssessmentAttempt::create([
            'user_id' => $user->id,
            'module_id' => $module->id,
            'kind' => $kind,
            'topic_index' => $topic,
            'status' => 'in_progress',
            'item_ids_json' => $order,
            'responses_json' => [],
            'started_at' => now(),
        ]);
    }

    /** Soal untuk peramban: urutan opsi sesuai permutasi sesi, tanpa kunci. */
    public function clientItems(AssessmentAttempt $attempt): array
    {
        $items = QuestionItem::whereIn('id', collect($attempt->item_ids_json)->pluck('id'))->get()->keyBy('id');
        $out = [];
        foreach ($attempt->item_ids_json as $n => $entry) {
            $q = $items[$entry['id']] ?? null;
            if (! $q) {
                continue;
            }
            $data = $q->toClientArray();
            $data['number'] = $n + 1;
            $data['options'] = $this->applyPermutation($data['options'], $entry['perm'] ?? []);
            $data['source'] = $q->source;
            $data['reviewed'] = $q->review_status === 'verified';
            $out[] = $data;
        }

        return $out;
    }

    public function saveResponse(AssessmentAttempt $attempt, int $itemId, array $payload): array
    {
        $responses = $attempt->responses_json ?? [];
        $current = $responses[$itemId] ?? [];
        foreach (['answer', 'confidence', 'flagged', 'time_ms'] as $field) {
            if (array_key_exists($field, $payload)) {
                $current[$field] = $payload[$field];
            }
        }
        $responses[$itemId] = $current;
        $attempt->update(['responses_json' => $responses]);

        return $current;
    }

    /** Latihan: periksa satu soal dan beri umpan balik langsung. */
    public function checkOne(AssessmentAttempt $attempt, QuestionItem $item): array
    {
        $response = ($attempt->responses_json ?? [])[$item->id] ?? [];
        $graded = $this->gradeItem($item, $response, $attempt->module);

        $feedback = $this->feedback($item, $response, $graded);

        $responses = $attempt->responses_json ?? [];
        $responses[$item->id] = array_merge($response, ['checked' => true, 'graded' => $graded, 'feedback' => $feedback]);
        $attempt->update(['responses_json' => $responses]);

        return $feedback;
    }

    public function submit(AssessmentAttempt $attempt): AssessmentAttempt
    {
        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        $module = $attempt->module;
        $user = $attempt->user;
        $ids = collect($attempt->item_ids_json)->pluck('id');
        $items = QuestionItem::whereIn('id', $ids)->get()->keyBy('id');
        $responses = $attempt->responses_json ?? [];

        $rows = [];
        $correct = 0;
        $graded = 0;
        $points = 0;
        $critical = [];
        $pendingEssays = 0;

        // Konsep yang pernah salah dijawab siswa di modul ini (untuk mendeteksi pemulihan).
        $previouslyWrong = $this->answerHistory($user, $module)->filter(fn ($ok) => $ok === false)->keys();
        $wrongConcepts = QuestionItem::whereIn('id', $previouslyWrong)->whereNotNull('concept_tag')->pluck('concept_tag')->unique()->all();

        foreach ($ids as $id) {
            $item = $items[$id] ?? null;
            if (! $item) {
                continue;
            }
            $response = $responses[$id] ?? [];
            $result = $response['graded'] ?? $this->gradeItem($item, $response, $module);
            $confidence = $response['confidence'] ?? 'medium';

            if ($result['correct'] === null) {
                $pendingEssays++;
            } else {
                $graded++;
                $correct += $result['correct'] ? 1 : 0;
                $quadrant = $this->quadrant($result['correct'], $confidence);
                $points += self::CBM_POINTS[$quadrant];
                if ($quadrant === 'critical_misconception') {
                    $critical[] = $item->concept_tag ?: 'Soal '.(count($rows) + 1);
                }
            }

            $rows[] = array_merge($this->feedback($item, $response, $result), [
                'id' => $item->id,
                'confidence' => $confidence,
                'flagged' => (bool) ($response['flagged'] ?? false),
                'answered' => $this->hasAnswer($response),
                'quadrant' => $result['correct'] === null ? null : $this->quadrant($result['correct'], $confidence),
            ]);

            if ($user->isStudent()) {
                $this->trackFormat($user, $item, $result['correct'], (int) ($response['time_ms'] ?? 0), $wrongConcepts);
            }
            $item->increment('times_served');
            if ($result['correct']) {
                $item->increment('times_correct');
            }
        }

        $score = $graded > 0 ? (int) round($correct / $graded * 100) : 0;
        $cbm = $graded > 0 ? round($points / $graded, 1) : null;
        $critical = array_values(array_unique($critical));
        $passed = $attempt->kind === 'mastery' && $score >= Curriculum::PASS_SCORE && empty($critical) && $graded > 0;

        DB::transaction(function () use ($attempt, $rows, $score, $cbm, $critical, $passed, $correct, $graded, $pendingEssays, $user, $module): void {
            $attempt->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'score' => $score,
                'cbm_index' => $cbm,
                'result_json' => [
                    'items' => $rows,
                    'correct' => $correct,
                    'graded' => $graded,
                    'pending_essays' => $pendingEssays,
                    'critical' => $critical,
                    'passed' => $passed,
                ],
            ]);

            if ($attempt->kind === 'mastery' && $user->isStudent()) {
                $this->applyMastery($user, $module, $attempt, $score, $passed);
            }
        });

        if ($user->isStudent()) {
            $earned = $this->reward($user, $module, $attempt->fresh(), $rows, $passed, $critical);
            $result = $attempt->fresh()->result_json;
            $attempt->update(['result_json' => array_merge($result, ['tetes' => $earned])]);
        }

        NyakolaSystemService::logActivity(
            $user,
            $attempt->kind === 'mastery' ? 'assessment.mastery_submitted' : 'assessment.drill_submitted',
            "{$user->name} menyelesaikan ".($attempt->kind === 'mastery' ? 'Ujian Ketuntasan' : 'Latihan Asah')." {$module->code} dengan skor {$score}%.",
            'Module',
            $module->id
        );

        return $attempt->fresh();
    }

    /** Tetes & lencana dari satu asesmen. Mengembalikan jumlah tetes yang didapat. */
    private function reward(User $user, Module $module, AssessmentAttempt $attempt, array $rows, bool $passed, array $critical): int
    {
        $earned = 0;
        $day = $this->rewards->today();

        if ($attempt->kind === 'drill') {
            foreach ($rows as $row) {
                if (! empty($row['answered'])) {
                    $earned += $this->rewards->award($user, "asah:{$row['id']}:$day", 2, 'soal', "Latihan Asah {$module->code}");
                }
            }

            return $earned;
        }

        $earned += $this->rewards->award($user, "ujian:{$attempt->id}", 15, 'ujian', "Mengerjakan Ujian Ketuntasan {$module->code}");

        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first();
        if ($passed && $progress?->mastered_at) {
            $earned += $this->rewards->award($user, "tuntas:{$module->id}", 50, 'tuntas', "Tuntas: {$module->code} {$module->title}");
            $this->rewards->grant($user, 'tuntas-pertama');

            $hadCritical = AssessmentAttempt::where('user_id', $user->id)->where('module_id', $module->id)
                ->where('kind', 'mastery')->where('status', 'submitted')->where('id', '<', $attempt->id)
                ->get()->contains(fn ($a) => ! empty($a->result_json['critical'] ?? []));
            if ($hadCritical) {
                $this->rewards->grant($user, 'berani-meralat');
            }
        }
        if ($progress?->durable_at) {
            $earned += $this->rewards->award($user, "kokoh:{$module->id}", 80, 'kokoh', "Kokoh: {$module->code} tetap lulus saat diuji ulang");
            $this->rewards->grant($user, 'kokoh-pertama');
            if (UserModuleProgress::where('user_id', $user->id)->whereNotNull('durable_at')->count() >= 3) {
                $this->rewards->grant($user, 'kokoh-3');
            }
        }

        $calibration = $this->journey->calibration($user);
        if ($calibration && $calibration['total'] >= 30 && $calibration['matched_pct'] >= 80) {
            $this->rewards->grant($user, 'jujur-pada-diri');
        }

        return $earned;
    }

    private function applyMastery(User $user, Module $module, AssessmentAttempt $attempt, int $score, bool $passed): void
    {
        $progress = UserModuleProgress::firstOrCreate(
            ['user_id' => $user->id, 'module_id' => $module->id],
            ['last_chapter_order' => 1]
        );

        $updates = [
            'mastery_exam_best' => max((int) $progress->mastery_exam_best, $score),
            'last_activity_at' => now(),
        ];

        if ($passed) {
            if (! $progress->mastered_at) {
                $updates['mastered_at'] = now();
            } elseif (! $progress->durable_at && $attempt->started_at->gte($progress->mastered_at->copy()->addDays(Curriculum::DURABLE_GAP_DAYS))) {
                $updates['durable_at'] = now();
            }
        }

        $progress->update($updates);
    }

    /* ----------------------------------------------------------------- Pemilihan soal */

    private function pickMastery(User $user, Module $module): Collection
    {
        $pool = QuestionItem::where('module_id', $module->id)
            ->where('review_status', 'verified')
            ->get();

        $seenBefore = AssessmentAttempt::where('user_id', $user->id)
            ->where('module_id', $module->id)
            ->where('kind', 'mastery')
            ->where('status', 'submitted')
            ->get()
            ->flatMap(fn ($a) => collect($a->item_ids_json)->pluck('id'))
            ->unique();

        // Soal yang belum pernah keluar di ujian didahulukan; sisanya hanya pengisi.
        // Soal latihan bawaan paket sudah pernah dilihat siswa di dalam modul, jadi diletakkan paling belakang.
        $packageLast = fn (Collection $c) => $c->shuffle()->sortBy(fn ($q) => $q->source === 'package' ? 1 : 0)->values();
        $fresh = $packageLast($pool->reject(fn ($q) => $seenBefore->contains($q->id)));
        $repeat = $packageLast($pool->filter(fn ($q) => $seenBefore->contains($q->id)));

        $essays = $fresh->where('type', 'essay')->take(2)
            ->merge($repeat->where('type', 'essay'))->take(2);
        $rest = $fresh->where('type', '!=', 'essay')->merge($repeat->where('type', '!=', 'essay'));

        $chosen = $this->balanceByTopic($rest, self::MASTERY_SIZE - $essays->count())->merge($essays);

        // Soal mudah lebih dulu agar siswa "panas" dulu, uraian di akhir.
        return $chosen->sortBy(fn ($q) => [$q->type === 'essay' ? 1 : 0, $q->difficulty])->values();
    }

    private function pickDrill(User $user, Module $module, ?int $topic, array $extraItemIds): Collection
    {
        $pool = QuestionItem::where('module_id', $module->id)
            ->whereIn('review_status', ['verified', 'unreviewed'])
            ->when($topic !== null, fn ($q) => $q->where(fn ($w) => $w->where('topic_index', $topic)->orWhereNull('topic_index')))
            ->get();

        $history = $this->answerHistory($user, $module);
        $wrongIds = $history->filter(fn ($h) => $h === false)->keys();
        $seenIds = $history->keys();

        $extra = $pool->whereIn('id', $extraItemIds);
        $wrong = $pool->whereIn('id', $wrongIds)->whereNotIn('id', $extraItemIds)->shuffle()->take(4);
        $unseen = $pool->whereNotIn('id', $seenIds)->whereNotIn('id', $extraItemIds)->shuffle();
        $seen = $pool->whereIn('id', $seenIds)->whereNotIn('id', $wrongIds)->whereNotIn('id', $extraItemIds)->shuffle();

        return $extra->merge($wrong)->merge($unseen)->merge($seen)
            ->unique('id')
            ->take(self::DRILL_SIZE)
            ->values();
    }

    /** id soal => benar/salah terakhir, dari semua sesi siswa di modul ini. */
    private function answerHistory(User $user, Module $module): Collection
    {
        $map = collect();
        AssessmentAttempt::where('user_id', $user->id)->where('module_id', $module->id)->where('status', 'submitted')
            ->oldest('submitted_at')->get()
            ->each(function ($a) use ($map) {
                foreach (($a->result_json['items'] ?? []) as $row) {
                    if (isset($row['id']) && array_key_exists('correct', $row) && $row['correct'] !== null) {
                        $map[$row['id']] = (bool) $row['correct'];
                    }
                }
            });

        return $map;
    }

    private function balanceByTopic(Collection $items, int $limit): Collection
    {
        $groups = $items->groupBy(fn ($q) => $q->topic_index ?? 'x')->map->values();
        $out = collect();
        $round = 0;
        while ($out->count() < $limit) {
            $added = false;
            foreach ($groups as $key => $group) {
                if ($out->count() >= $limit) {
                    break;
                }
                if (isset($group[$round])) {
                    $out->push($group[$round]);
                    $added = true;
                }
            }
            if (! $added) {
                break;
            }
            $round++;
        }

        return $out;
    }

    /* ----------------------------------------------------------------- Penilaian */

    public function gradeItem(QuestionItem $item, array $response, ?Module $module = null): array
    {
        $answer = $response['answer'] ?? null;
        $key = $item->answer_json ?? [];

        if (! $this->hasAnswer($response)) {
            return ['correct' => false, 'score' => 0, 'note' => 'Tidak dijawab.'];
        }

        switch ($item->type) {
            case 'mcq':
            case 'truefalse':
                $ok = is_string($answer) && $answer === ($key['key'] ?? null);

                return ['correct' => $ok, 'score' => $ok ? 100 : 0];

            case 'multi':
                $chosen = collect((array) $answer)->map(fn ($v) => (string) $v)->sort()->values()->all();
                $expected = collect((array) ($key['keys'] ?? []))->map(fn ($v) => (string) $v)->sort()->values()->all();
                $ok = $chosen === $expected;
                $hits = count(array_intersect($chosen, $expected));
                $partial = count($expected) > 0 ? (int) round(max(0, $hits - count(array_diff($chosen, $expected))) / count($expected) * 100) : 0;

                return ['correct' => $ok, 'score' => $ok ? 100 : $partial];

            case 'short':
                $ok = $this->matchShort((string) $answer, $key);

                return ['correct' => $ok, 'score' => $ok ? 100 : 0];

            case 'essay':
                return $this->essayGrader->grade($item, (string) $answer, $module);
        }

        return ['correct' => false, 'score' => 0];
    }

    private function matchShort(string $answer, array $key): bool
    {
        $norm = fn (string $s) => preg_replace('/\s+/', ' ', mb_strtolower(trim(str_replace(',', '.', $s))));
        $given = $norm($answer);

        foreach ((array) ($key['accepted'] ?? []) as $accepted) {
            if ($given === $norm((string) $accepted)) {
                return true;
            }
        }

        if (isset($key['numeric']) && preg_match('/-?\d+(?:\.\d+)?/', $given, $m)) {
            $target = (float) $key['numeric'];
            $tol = (float) ($key['tolerance'] ?? 0.01);
            $diff = abs((float) $m[0] - $target);

            return $diff <= max($tol, abs($target) * $tol);
        }

        return false;
    }

    private function feedback(QuestionItem $item, array $response, array $graded): array
    {
        $answer = $response['answer'] ?? null;
        $options = collect($item->options_json ?? []);
        $whyChosen = null;
        if (in_array($item->type, ['mcq', 'truefalse'], true) && is_string($answer) && ! ($graded['correct'] ?? false)) {
            $whyChosen = $options->firstWhere('key', $answer)['why'] ?? null;
        }

        $key = $item->answer_json ?? [];

        return [
            'correct' => $graded['correct'],
            'score' => $graded['score'] ?? null,
            'answer' => $answer,
            'expected' => match ($item->type) {
                'mcq', 'truefalse' => $key['key'] ?? null,
                'multi' => $key['keys'] ?? [],
                'short' => $key['accepted'][0] ?? ($key['numeric'] ?? null),
                default => null,
            },
            'model_answer' => $item->type === 'essay' ? ($key['model_answer'] ?? null) : null,
            'rubric' => $item->type === 'essay' ? ($key['rubric'] ?? []) : null,
            'ai_feedback' => $graded['feedback'] ?? null,
            'note' => $graded['note'] ?? null,
            'explanation' => $item->explanation,
            'why_chosen' => $whyChosen ?: null,
            'concept' => $item->concept_tag,
            'stem' => \Illuminate\Support\Str::limit(strip_tags((string) $item->stem), 220),
        ];
    }

    private function hasAnswer(array $response): bool
    {
        $a = $response['answer'] ?? null;

        return is_array($a) ? count($a) > 0 : trim((string) $a) !== '';
    }

    private function quadrant(bool $correct, string $confidence): string
    {
        return $correct
            ? ($confidence === 'high' ? 'mastery' : 'lucky_guess')
            : ($confidence === 'high' ? 'critical_misconception' : 'knowledge_gap');
    }

    /* ----------------------------------------------------------------- Opsi diacak */

    private function permutation(QuestionItem $q): array
    {
        $n = count($q->options_json ?? []);
        if ($n < 2 || $q->type === 'truefalse') {
            return range(0, max(0, $n - 1));
        }
        $perm = range(0, $n - 1);
        shuffle($perm);

        return $perm;
    }

    private function applyPermutation(array $options, array $perm): array
    {
        if (count($perm) !== count($options)) {
            return $options;
        }

        return array_map(fn ($i) => $options[$i], $perm);
    }

    /* ----------------------------------------------------------------- Bentuk soal yang paling membantu */

    private function trackFormat(User $user, QuestionItem $item, ?bool $correct, int $timeMs, array $wrongConcepts): void
    {
        if ($correct === null) {
            return;
        }

        $stat = LearnerFormatStat::firstOrCreate(['user_id' => $user->id, 'type' => $item->type]);
        $stat->served++;
        $stat->correct += $correct ? 1 : 0;
        $stat->total_time_ms += max(0, min($timeMs, 15 * 60 * 1000));

        // "Pulih": konsep ini pernah salah dijawab, kini benar dalam bentuk soal ini.
        if ($correct && $item->concept_tag && in_array($item->concept_tag, $wrongConcepts, true)) {
            $stat->recovered++;
        }

        $stat->save();
    }

    /**
     * Bentuk soal yang paling membantu siswa ini memperbaiki pemahaman.
     * Sebagian kecil waktu tetap mencoba bentuk lain agar penilaian tidak terkunci terlalu dini.
     */
    public function preferredFormats(User $user): array
    {
        $stats = LearnerFormatStat::where('user_id', $user->id)->get()->keyBy('type');
        $candidates = ['mcq', 'multi', 'short', 'truefalse', 'essay'];

        $scored = collect($candidates)->mapWithKeys(function ($type) use ($stats) {
            $s = $stats[$type] ?? null;
            if (! $s || $s->served < 3) {
                return [$type => 0.6]; // belum cukup data: beri kesempatan
            }
            $gain = ($s->recovered + 1) / ($s->served + 2);
            $accuracy = $s->correct / max(1, $s->served);

            return [$type => round(0.6 * $gain + 0.4 * $accuracy, 3)];
        })->sortDesc();

        $ordered = $scored->keys()->all();
        if (random_int(1, 100) <= 25) {
            shuffle($ordered);
        }

        return [
            'order' => $ordered,
            'scores' => $scored->all(),
            'has_data' => $stats->sum('served') >= 6,
        ];
    }
}
