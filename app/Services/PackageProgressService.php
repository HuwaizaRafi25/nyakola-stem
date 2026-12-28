<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Support\Confidence;

/**
 * Menyimpan keadaan paket modul ke akun siswa dan menghitung ulang hasilnya di server.
 * Skor diagnostik dan evaluasi dihitung dari kunci di bank soal, bukan dari peramban,
 * dengan aturan CBM yang sama seperti di dalam paket (v9.3).
 */
class PackageProgressService
{
    public function __construct(
        private LearningJourney $journey,
        private Gamification $rewards,
        private AdaptiveMasteryService $mastery,
    ) {}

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

        $progress = UserModuleProgress::firstOrCreate(
            ['user_id' => $user->id, 'module_id' => $module->id],
            ['last_chapter_order' => 1]
        );
        if ($progress->wasRecentlyCreated) {
            $progress->refresh(); // ambil nilai bawaan kolom dari database
        }

        // Materi dan evaluasi baru terbuka setelah cek awal. State yang melompatinya tidak dihitung.
        $isOpen = ! empty($state['diag']['done']) || $progress->pre_score !== null;
        if (! $isOpen) {
            $post = ['done' => false, 'pct' => null, 'cbm' => null, 'critical' => []];
            $topicsDone = (int) $progress->topics_done;
            $missions = (int) $progress->missions_passed;
        }

        // Syarat Paham sama dengan yang ditulis ke siswa. Skor keyakinan ditampilkan, tetapi bukan syarat.
        $passed = $post['done']
            && $post['pct'] >= 70
            && empty($post['critical'])
            && $topicsTotal > 0
            && $missions >= $topicsTotal;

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

        $this->mastery->record($user, $module, $this->observations($items, $state, $isOpen));

        // Tetes (dan hari belajar) hanya lahir dari langkah belajar nyata, bukan sekadar membuka atau berpindah layar.
        if ($this->effort($state) > $previousEffort) {
            $this->reward($user, $module, $isOpen ? $state : ['diag' => $state['diag'] ?? []], $diag, $post, $passed);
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

    /** Setiap langkah paket bernilai tetes sekali saja; kuncinya memakai id modul dan topik. */
    private function reward(User $user, Module $module, array $state, array $diag, array $post, bool $passed): void
    {
        $m = 'paket:'.$module->id;
        $code = $module->code;
        $roman = ['I', 'II', 'III', 'IV', 'V'];
        $titles = $module->topicTitles();

        // Setiap jawaban cek awal langsung dihitung: langkah pertama di sesi pertama sudah menjaga runtut.
        foreach (array_keys((array) ($state['diag']['answers'] ?? [])) as $qid) {
            $this->rewards->award($user, "$m:cek:$qid", 1, 'cek', "Menjawab cek awal $code");
        }
        if ($diag['done']) {
            $this->rewards->award($user, "$m:cek", 10, 'cek', "Cek awal $code selesai");
        }
        foreach ((array) ($state['topics'] ?? []) as $k => $t) {
            if (! is_array($t)) {
                continue;
            }
            $topic = 'Topik '.($roman[$k] ?? $k + 1).($titles[$k] ?? '' ? ' · '.$titles[$k] : '');
            $steps = [
                'learnDone' => [10, 'materi', "Membaca materi $topic"],
                'trialA' => [3, 'lab', "Uji A di studio, $topic"],
                'trialB' => [3, 'lab', "Uji B di studio, $topic"],
                'cmpChecked' => [3, 'lab', "Menganalisis hasil uji, $topic"],
                'missionPassed' => [15, 'misi', "Misi mandiri berhasil, $topic"],
                'refChecked' => [3, 'misi', "Refleksi misi, $topic"],
            ];
            foreach ($steps as $flag => [$amount, $reason, $label]) {
                if (! empty($t[$flag])) {
                    $this->rewards->award($user, "$m:t$k:$flag", $amount, $reason, $label);
                }
            }
            foreach (array_keys(array_filter((array) ($t['quizChecked'] ?? []))) as $qid) {
                $this->rewards->award($user, "$m:soal:$qid", 2, 'soal', "Soal latihan $topic");
            }
        }
        if ($post['done']) {
            $this->rewards->award($user, "$m:evaluasi", 20, 'evaluasi', "Evaluasi $code");
        }
        if ($passed) {
            $this->rewards->award($user, "$m:paham", 40, 'paham', "Paham: lulus evaluasi $code");
            $this->rewards->grant($user, 'paham-pertama');
        }

        $missions = UserModuleProgress::where('user_id', $user->id)->sum('missions_passed');
        if ($missions >= 10) {
            $this->rewards->grant($user, 'penjelajah-lab');
        }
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

    /**
     * Jawaban final di dalam state paket. State dikirim utuh setiap kali berubah, jadi setiap jawaban diberi
     * sumber yang tetap. Cek awal dihitung sekali; latihan dan evaluasi yang diulang dihitung bila jawabannya berbeda.
     */
    private function observations($items, array $state, bool $isOpen): array
    {
        $out = [];
        $collect = function ($items, mixed $answers, mixed $confidences, string $phase) use (&$out): void {
            foreach ($items as $id => $item) {
                $answer = $this->indexToKey($answers[$id] ?? null);
                if ($answer === null) {
                    continue;
                }
                $confidence = $confidences[$id] ?? null;
                $confidence = in_array($confidence, Confidence::LEVELS, true) ? $confidence : 'low';
                $out[] = [
                    'topic' => $item->topic_index,
                    'correct' => $answer === ($item->answer_json['key'] ?? null),
                    'confidence' => $confidence,
                    'source' => $phase === 'diagnostik' ? "cek:$id" : "$phase:$id:$answer:$confidence",
                ];
            }
        };

        if (! empty($state['diag']['done'])) {
            $collect($items->where('origin_phase', 'diagnostik'), $state['diag']['answers'] ?? [], $state['diag']['conf'] ?? [], 'diagnostik');
        }
        if (! $isOpen) {
            return $out;
        }
        foreach (is_array($state['topics'] ?? null) ? array_values($state['topics']) : [] as $k => $t) {
            $checked = is_array($t['quizChecked'] ?? null) ? $t['quizChecked'] : [];
            $quiz = $items->where('origin_phase', 'latihan')->where('topic_index', $k)->filter(fn ($q, $id) => ! empty($checked[$id]));
            $collect($quiz, $t['quizAns'] ?? [], $t['quizConf'] ?? [], 'latihan');
        }
        if (! empty($state['post']['done'])) {
            $collect($items->where('origin_phase', 'evaluasi'), $state['post']['answers'] ?? [], $state['post']['conf'] ?? [], 'evaluasi');
        }

        return $out;
    }

    /**
     * Jawaban Cek awal dan Evaluasi yang sudah selesai dari satu siswa, dinilai dari kunci di bank soal.
     * $items: soal paket berkunci external_id.
     *
     * @return list<array{phase: string, item: QuestionItem, answer: string, confidence: string, correct: bool}>
     */
    public function assessmentAnswers($items, UserModuleProgress $progress): array
    {
        $state = json_decode((string) $progress->package_state_json, true) ?: [];
        $isOpen = ! empty($state['diag']['done']) || $progress->pre_score !== null;
        $out = [];
        foreach (['diag' => ['Cek awal', 'diagnostik'], 'post' => ['Evaluasi', 'evaluasi']] as $bucket => [$label, $origin]) {
            if (empty($state[$bucket]['done']) || ($bucket === 'post' && ! $isOpen)) {
                continue;
            }
            foreach ($items->where('origin_phase', $origin) as $id => $item) {
                $answer = $this->indexToKey($state[$bucket]['answers'][$id] ?? null);
                if ($answer === null) {
                    continue;
                }
                $confidence = $state[$bucket]['conf'][$id] ?? null;
                $out[] = [
                    'phase' => $label,
                    'item' => $item,
                    'answer' => $answer,
                    'confidence' => in_array($confidence, Confidence::LEVELS, true) ? $confidence : 'low',
                    'correct' => $answer === ($item->answer_json['key'] ?? null),
                ];
            }
        }

        return $out;
    }

    /**
     * Skor satu fase (Cek awal atau Evaluasi). $items berkunci external_id, $bucket = {answers, conf, done}.
     *
     * @return array{done: bool, pct: ?int, cbm: ?int, critical: array<int, string>}
     */
    public function scorePhase($items, array $bucket): array
    {
        $answers = is_array($bucket['answers'] ?? null) ? $bucket['answers'] : [];
        $conf = is_array($bucket['conf'] ?? null) ? $bucket['conf'] : [];
        $done = ! empty($bucket['done']);
        $total = $items->count();

        // Dinilai dengan soal versi sebelumnya (lihat freeze). Mengerjakan ulang menulis bucket baru tanpa hasil ini.
        if ($done && is_array($bucket['hasil'] ?? null)) {
            return ['done' => true] + $bucket['hasil'];
        }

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
            $quadrant = Confidence::quadrant($isCorrect, is_string($confidence) ? $confidence : 'low');
            $correct += $isCorrect ? 1 : 0;
            $points += Confidence::POINTS[$quadrant];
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

    /**
     * Mengunci hasil siswa sebelum soal paket berganti versi: skor Cek awal dan Evaluasi, serta latihan topik yang sudah tuntas.
     * Jawaban untuk soal yang isinya berubah ($stale, berkunci external_id) dilepas.
     */
    public function freeze(array $state, $items, array $stale): array
    {
        foreach (['diag' => 'diagnostik', 'post' => 'evaluasi'] as $key => $phase) {
            if (is_array($state[$key] ?? null) && ! empty($state[$key]['done'])) {
                $score = $this->scorePhase($items->where('origin_phase', $phase), $state[$key]);
                if ($score['done']) {
                    $state[$key]['hasil'] = array_diff_key($score, ['done' => true]);
                }
            }
            foreach (['answers', 'conf'] as $part) {
                if (is_array($state[$key][$part] ?? null)) {
                    $state[$key][$part] = array_diff_key($state[$key][$part], $stale);
                }
            }
        }
        foreach ((array) ($state['topics'] ?? []) as $k => $t) {
            if (! is_array($t)) {
                continue;
            }
            if (self::quizComplete($t, $items->where('origin_phase', 'latihan')->where('topic_index', $k)->keys())) {
                $t['quizDone'] = true;
            }
            foreach (['quizAns', 'quizConf', 'quizChecked'] as $part) {
                $t[$part] = array_diff_key((array) ($t[$part] ?? []), $stale);
            }
            $state['topics'][$k] = $t;
        }

        return $state;
    }

    /** Latihan topik tuntas bila semua soalnya sudah diperiksa, atau sudah tuntas di versi modul sebelumnya. */
    public static function quizComplete(array $topic, iterable $ids): bool
    {
        $ids = collect($ids);
        $checked = is_array($topic['quizChecked'] ?? null) ? $topic['quizChecked'] : [];

        return ! empty($topic['quizDone']) || ($ids->isNotEmpty() && $ids->every(fn ($id) => ! empty($checked[$id])));
    }

    private function topicComplete($items, int $k, array $t): bool
    {
        foreach (['learnDone', 'trialA', 'trialB', 'cmpChecked', 'missionPassed', 'refChecked'] as $flag) {
            if (empty($t[$flag])) {
                return false;
            }
        }

        return self::quizComplete($t, $items->where('origin_phase', 'latihan')->where('topic_index', $k)->keys());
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
