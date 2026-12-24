<?php

namespace App\Services;

use App\Models\Module;
use App\Models\User;
use App\Models\UserTopicMastery;
use App\Support\Confidence;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perkiraan penguasaan per topik dengan Bayesian Knowledge Tracing (BKT) yang dibobot keyakinan.
 *
 * Untuk setiap jawaban, dengan P = penguasaan sebelumnya:
 *   benar: P' = P(1-S) / ( P(1-S) + (1-P)G )
 *   salah: P' = P·S    / ( P·S    + (1-P)(1-G) )
 *   lalu:  P  = P' + (1-P')·T
 * G (menebak) dan S (terpeleset) bergantung pada keyakinan: jawaban yang yakin adalah bukti yang lebih kuat.
 */
class AdaptiveMasteryService
{
    public const INITIAL = 0.5;

    /** Di atas ini, "yakin tapi keliru" yang lama dianggap sudah diperbaiki. */
    public const STRONG = 0.80;

    /** Di bawah ini, topik diperlakukan sebagai topik lemah. */
    public const WEAK = 0.45;

    /** keyakinan => [G, S] */
    private const WHEN_CORRECT = ['low' => [0.45, 0.35], 'medium' => [0.20, 0.15], 'high' => [0.05, 0.10]];

    private const WHEN_WRONG = ['low' => [0.25, 0.30], 'medium' => [0.20, 0.15], 'high' => [0.10, 0.05]];

    /** Peluang belajar dari satu soal. Kecil setelah salah, supaya jawaban salah tidak pernah menaikkan nilai. */
    private const LEARN_CORRECT = 0.10;

    private const LEARN_WRONG = 0.01;

    private const MIN = 0.01;

    private const MAX = 0.99;

    public function nextScore(float $prior, bool $correct, string $confidence): float
    {
        $prior = min(self::MAX, max(self::MIN, $prior));
        [$guess, $slip] = ($correct ? self::WHEN_CORRECT : self::WHEN_WRONG)[$confidence];

        $known = $prior * ($correct ? 1 - $slip : $slip);
        $unknown = (1 - $prior) * ($correct ? $guess : 1 - $guess);
        $posterior = $known / ($known + $unknown);
        $next = $posterior + (1 - $posterior) * ($correct ? self::LEARN_CORRECT : self::LEARN_WRONG);
        $next = $correct ? max($prior, $next) : min($prior, $next);

        return round(min(self::MAX, max(self::MIN, $next)), 4);
    }

    /**
     * Mencatat jawaban siswa. Soal tanpa topik atau tanpa jawaban (`correct` null) diabaikan.
     * `source` membuat pencatatan idempoten: sumber yang sama hanya dihitung sekali per topik.
     *
     * @param  iterable<array{topic:?int, correct:?bool, confidence:mixed, source?:?string}>  $observations
     */
    public function record(User $user, Module $module, iterable $observations): void
    {
        if (! $user->isStudent()) {
            return;
        }

        $byTopic = collect($observations)
            ->filter(fn ($o) => $o['topic'] !== null && $o['correct'] !== null)
            ->groupBy('topic');
        if ($byTopic->isEmpty()) {
            return;
        }

        $known = $this->profile($user, $module);
        foreach ($byTopic as $topic => $rows) {
            // Paket menyinkronkan state sering sekali; lewati tanpa menulis bila tidak ada jawaban baru.
            if ($this->unapplied($rows, $known[$topic] ?? null)->isNotEmpty()) {
                DB::transaction(fn () => $this->apply($user, $module, (int) $topic, $rows));
            }
        }
    }

    private function apply(User $user, Module $module, int $topic, Collection $rows): void
    {
        $id = UserTopicMastery::firstOrCreate(['user_id' => $user->id, 'module_id' => $module->id, 'topic_index' => $topic])->id;
        $mastery = UserTopicMastery::whereKey($id)->lockForUpdate()->firstOrFail();

        $fresh = $this->unapplied($rows, $mastery);
        if ($fresh->isEmpty()) {
            return;
        }

        $score = $mastery->mastery_score;
        foreach ($fresh as $row) {
            $confidence = in_array($row['confidence'], Confidence::LEVELS, true) ? $row['confidence'] : 'low';
            $score = $this->nextScore($score, $row['correct'], $confidence);
            $mastery->attempts++;
            $mastery->correct += $row['correct'] ? 1 : 0;
            $mastery->misconception_count += ! $row['correct'] && $confidence === 'high' ? 1 : 0;
            $mastery->last_confidence = $confidence;
        }

        $mastery->fill([
            'mastery_score' => $score,
            'last_practiced_at' => now(),
            'next_review_at' => now()->addDays($this->reviewGap($score)),
            'applied_sources_json' => [
                ...($mastery->applied_sources_json ?? []),
                ...$fresh->pluck('source')->filter()->values()->all(),
            ],
        ])->save();
    }

    private function unapplied(Collection $rows, ?UserTopicMastery $mastery): Collection
    {
        $applied = $mastery?->applied_sources_json ?? [];

        return $rows
            ->reject(fn ($o) => isset($o['source']) && in_array($o['source'], $applied, true))
            ->unique(fn ($o, $i) => $o['source'] ?? 'tanpa-sumber-'.$i);
    }

    private function reviewGap(float $score): int
    {
        return match (true) {
            $score >= self::STRONG => 7,
            $score >= 0.50 => 3,
            default => 1,
        };
    }

    /** @return Collection<int, UserTopicMastery> dikunci dengan topic_index */
    public function profile(User $user, Module $module): Collection
    {
        return UserTopicMastery::where('user_id', $user->id)->where('module_id', $module->id)->get()->toBase()->keyBy('topic_index');
    }

    /**
     * Membagi topik menjadi yang perlu diperkuat, yang menengah, dan yang perlu dijaga.
     * Null bila siswa belum punya data penguasaan di modul ini.
     *
     * @param  array<int, int>  $topics
     * @param  Collection<int, UserTopicMastery>  $profile
     * @return array{weak: list<int>, middle: list<int>, review: list<int>}|null
     */
    public function plan(array $topics, Collection $profile): ?array
    {
        if ($profile->only($topics)->isEmpty()) {
            return null;
        }

        $score = fn (int $t) => $profile[$t]->mastery_score ?? self::INITIAL;
        $misconceived = fn (int $t) => ($profile[$t]->misconception_count ?? 0) > 0 && $score($t) < self::STRONG;
        // Topik dengan keyakinan yang keliru didahulukan daripada topik bernilai sama yang sekadar belum dikuasai.
        $ranked = collect($topics)
            ->sortBy(fn (int $t) => $score($t) - ($misconceived($t) ? 0.15 * min(2, $profile[$t]->misconception_count) : 0))
            ->values();

        $weak = $ranked->filter(fn (int $t, int $i) => $i === 0 || $misconceived($t) || $score($t) < self::WEAK)
            ->take((int) ceil($ranked->count() / 2));
        $rest = $ranked->diff($weak)->values();
        $due = $rest->filter(fn (int $t) => $profile->has($t) && $profile[$t]->next_review_at?->isPast());
        $review = $due->isNotEmpty() ? $due : $rest->take(-1);
        $middle = $rest->diff($review);

        return [
            'weak' => $weak->values()->all(),
            'middle' => ($middle->isNotEmpty() ? $middle : $review)->values()->all(),
            'review' => $review->values()->all(),
        ];
    }

    /** Topik yang perlu diperkuat: penguasaannya rendah, atau pernah diyakini keliru dan belum pulih. */
    public function needsWork(UserTopicMastery $mastery): bool
    {
        return $mastery->mastery_score < self::WEAK
            || ($mastery->misconception_count > 0 && $mastery->mastery_score < self::STRONG);
    }

    /** @return Collection<int, int> id modul yang punya setidaknya satu topik yang perlu diperkuat */
    public function weakModuleIds(User $user): Collection
    {
        return UserTopicMastery::where('user_id', $user->id)->get()
            ->filter(fn (UserTopicMastery $m) => $this->needsWork($m))
            ->pluck('module_id')->unique()->values()->toBase();
    }

    /**
     * Ringkasan penguasaan per topik untuk konteks Bara. Null bila belum ada data.
     *
     * @param  list<string>  $titles  judul topik atau bab, urut dari 0
     */
    public function summary(User $user, Module $module, array $titles, string $unit = 'Topik'): ?string
    {
        $profile = $this->profile($user, $module)->sortKeys();
        if ($profile->isEmpty()) {
            return null;
        }

        return $profile->map(function (UserTopicMastery $m, int $topic) use ($titles, $unit) {
            $state = match (true) {
                $this->needsWork($m) => 'perlu diperkuat',
                $m->mastery_score >= self::STRONG => 'kuat',
                default => 'cukup',
            };
            $misconceived = $m->misconception_count > 0 ? ", {$m->misconception_count} kali yakin tapi keliru" : '';

            return sprintf('%s %d (%s): %s, %d%%%s', $unit, $topic + 1, $titles[$topic] ?? '-', $state, round($m->mastery_score * 100), $misconceived);
        })->implode('; ');
    }

    /** Seberapa jauh tingkat kesulitan soal dari yang sesuai untuk penguasaan ini. 0 = sesuai. */
    public function difficultyGap(int $difficulty, float $score): int
    {
        [$low, $high] = match (true) {
            $score < self::WEAK => [1, 2],
            $score <= 0.75 => [2, 2],
            default => [2, 3],
        };

        return max(0, $low - $difficulty, $difficulty - $high);
    }
}
