<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;

/**
 * Menyimpan keadaan paket modul ke akun siswa dan menghitung ulang hasilnya di server.
 * Skor diagnostik dan evaluasi dihitung dari kunci di bank soal, bukan dari peramban,
 * dengan aturan CBM yang sama seperti di dalam paket (v9.3).
 */
class PackageProgressService
{
    private const CBM_POINTS = ['mastery' => 100, 'lucky_guess' => 65, 'knowledge_gap' => 25, 'critical_misconception' => 0];

    public function __construct(private LearningJourney $journey) {}

    public function sync(Module $module, User $user, array $state): UserModuleProgress
    {
        $items = QuestionItem::where('module_id', $module->id)
            ->where('source', 'package')
            ->get()
            ->keyBy('external_id');

        $diag = $this->scorePhase($items->where('origin_phase', 'diagnostik'), $state['diag'] ?? []);
        $post = $this->scorePhase($items->where('origin_phase', 'evaluasi'), $state['post'] ?? []);

        $topics = is_array($state['topics'] ?? null) ? array_values($state['topics']) : [];
        $topicsTotal = max(count($module->topics_json ?? []), count($topics));
        $topicsDone = 0;
        $missions = 0;
        foreach ($topics as $k => $t) {
            if (! is_array($t)) {
                continue;
            }
            if (! empty($t['missionPassed'])) {
                $missions++;
            }
            if ($this->topicComplete($items, $k, $t)) {
                $topicsDone++;
            }
        }

        $passed = $post['done']
            && $post['pct'] >= 70
            && $post['cbm'] >= 85
            && empty($post['critical'])
            && $topicsTotal > 0
            && $missions >= $topicsTotal;

        $progress = UserModuleProgress::firstOrCreate(
            ['user_id' => $user->id, 'module_id' => $module->id],
            ['last_chapter_order' => 1]
        );
        if ($progress->wasRecentlyCreated) {
            $progress->refresh(); // ambil nilai bawaan kolom dari database
        }

        $previousEffort = $this->effort(json_decode((string) $progress->package_state_json, true) ?: []);
        $encoded = json_encode($state, JSON_UNESCAPED_UNICODE);

        $latest = $post['done'] ? $post : ($diag['done'] ? $diag : null);
        $masteryLevel = match (true) {
            $passed || $progress->module_passed => 'nyakola_tuntas',
            $latest !== null && $latest['cbm'] >= 55 => 'paham_rentan',
            $latest !== null || $topicsDone > 0 => 'perlu_fondasi',
            default => $progress->mastery_level,
        };

        $progress->fill([
            'package_state_json' => $encoded,
            'topics_total' => $topicsTotal,
            'topics_done' => $topicsDone,
            'missions_passed' => $missions,
            'mission_completed' => $topicsTotal > 0 && $missions >= $topicsTotal,
            'module_passed' => $progress->module_passed || $passed,
            'pre_score' => $diag['done'] ? $diag['pct'] : $progress->pre_score,
            'post_score' => $post['done'] ? $post['pct'] : $progress->post_score,
            'cbm_mastery_index' => $latest['cbm'] ?? $progress->cbm_mastery_index,
            'detected_misconceptions_json' => $post['done'] ? $post['critical'] : ($diag['done'] ? $diag['critical'] : $progress->detected_misconceptions_json),
            'mastery_level' => $masteryLevel,
            'last_chapter_order' => max(1, min(255, $topicsDone + 1)),
            'last_activity_at' => now(),
        ])->save();

        // Hari belajar hanya tercatat bila ada langkah belajar nyata, bukan sekadar membuka atau berpindah layar.
        if ($this->effort($state) > $previousEffort) {
            $this->journey->recordDay($user);
        }

        if ($passed && $progress->wasChanged('module_passed')) {
            NyakolaSystemService::logActivity($user, 'module.package_passed', "{$user->name} lulus evaluasi modul {$module->code}.", 'Module', $module->id);
        }

        return $progress;
    }

    /** Ringkasan untuk bilah atas pemutar modul. */
    public function summary(?UserModuleProgress $progress): array
    {
        if (! $progress) {
            return ['diag' => null, 'post' => null, 'topics_done' => 0, 'topics_total' => 0, 'missions' => 0, 'passed' => false, 'stage' => 'mulai'];
        }

        return [
            'diag' => $progress->pre_score,
            'post' => $progress->post_score,
            'topics_done' => $progress->topics_done,
            'topics_total' => $progress->topics_total,
            'missions' => $progress->missions_passed,
            'passed' => (bool) $progress->module_passed,
            'stage' => $progress->stage(),
        ];
    }

    /** Banyaknya langkah belajar yang sudah dikerjakan di dalam state paket. */
    private function effort(array $state): int
    {
        $n = count((array) ($state['diag']['answers'] ?? [])) + count((array) ($state['post']['answers'] ?? []));
        foreach ((array) ($state['topics'] ?? []) as $t) {
            if (! is_array($t)) {
                continue;
            }
            foreach (['learnDone', 'mentorWatched', 'trialA', 'trialB', 'cmpChecked', 'missionPassed', 'refChecked'] as $flag) {
                $n += empty($t[$flag]) ? 0 : 1;
            }
            $n += (int) ($t['missionTries'] ?? 0);
            $n += count((array) ($t['quizAns'] ?? []));
        }

        return $n;
    }

    private function scorePhase($items, array $bucket): array
    {
        $answers = is_array($bucket['answers'] ?? null) ? $bucket['answers'] : [];
        $conf = is_array($bucket['conf'] ?? null) ? $bucket['conf'] : [];
        $done = ! empty($bucket['done']);
        $total = $items->count();

        if (! $done || $total === 0) {
            return ['done' => false, 'pct' => null, 'cbm' => null, 'critical' => []];
        }

        $correct = 0;
        $points = 0;
        $critical = [];
        foreach ($items as $id => $item) {
            $chosen = $answers[$id] ?? null;
            $isCorrect = $chosen !== null && $this->indexToKey($chosen) === ($item->answer_json['key'] ?? null);
            $confidence = $conf[$id] ?? 'low';
            $quadrant = $isCorrect
                ? ($confidence === 'high' ? 'mastery' : 'lucky_guess')
                : ($confidence === 'high' ? 'critical_misconception' : 'knowledge_gap');
            $correct += $isCorrect ? 1 : 0;
            $points += self::CBM_POINTS[$quadrant];
            if ($quadrant === 'critical_misconception') {
                $critical[] = $item->concept_tag ?: (string) $id;
            }
        }

        return [
            'done' => true,
            'pct' => (int) round($correct / $total * 100),
            'cbm' => (int) round($points / $total),
            'critical' => array_values(array_unique($critical)),
        ];
    }

    private function topicComplete($items, int $k, array $t): bool
    {
        foreach (['learnDone', 'trialA', 'trialB', 'cmpChecked', 'missionPassed', 'refChecked'] as $flag) {
            if (empty($t[$flag])) {
                return false;
            }
        }

        $checked = is_array($t['quizChecked'] ?? null) ? $t['quizChecked'] : [];
        $quizIds = $items->where('origin_phase', 'latihan')->where('topic_index', $k)->keys();

        return $quizIds->isNotEmpty() && $quizIds->every(fn ($id) => ! empty($checked[$id]));
    }

    private function indexToKey(mixed $index): ?string
    {
        if (is_string($index) && preg_match('/^[A-F]$/', $index)) {
            return $index;
        }
        if (! is_numeric($index)) {
            return null;
        }

        return ['A', 'B', 'C', 'D', 'E', 'F'][(int) $index] ?? null;
    }
}
