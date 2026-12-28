<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Support\Confidence;
use App\Support\TrialReading;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Alur belajar modul topik (asal paket) yang dijalankan halaman NYAKOLA: bab, studio, latihan, Cek awal, Evaluasi.
 *
 * State disimpan dalam bentuk state paket (`package_state_json`) supaya progres dari pemutar paket lama tetap berlaku,
 * tetapi setiap perubahan ditulis server setelah memeriksa urutan dan jawaban. Skor, tetes, dan penguasaan
 * dihitung ulang oleh PackageProgressService::sync.
 */
class TopicFlow
{
    public function __construct(private PackageProgressService $progress) {}

    public function topicCount(Module $module): int
    {
        return max(1, count($module->topicTitles()));
    }

    /** State siswa untuk modul ini, dilengkapi bentuk bawaan per topik. Progres tamu dibaca dari sesi servernya. */
    public function state(Module $module, ?User $user): array
    {
        $saved = $user === null
            ? session(self::guestKey($module), [])
            : json_decode((string) UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->value('package_state_json'), true);

        return $this->normalise(is_array($saved) ? $saved : [], $this->topicCount($module));
    }

    /** Progres tamu hanya hidup di sesi server: tidak ada baris progres, tetes, runtut, atau penguasaan. */
    private static function guestKey(Module $module): string
    {
        return 'progres_tamu.'.$module->id;
    }

    public function normalise(array $state, int $topics): array
    {
        foreach (['diag', 'post'] as $phase) {
            $state[$phase] = (is_array($state[$phase] ?? null) ? $state[$phase] : []) + ['answers' => [], 'conf' => [], 'done' => false];
        }
        $list = array_values(is_array($state['topics'] ?? null) ? $state['topics'] : []);
        for ($k = 0; $k < $topics; $k++) {
            $list[$k] = (is_array($list[$k] ?? null) ? $list[$k] : []) + self::emptyTopic();
        }
        $state['topics'] = array_slice($list, 0, $topics);

        return $state;
    }

    /** Ubah state lalu hitung ulang progres. Fungsi pengubah menerima dan mengembalikan state. Tamu: hanya disimpan di sesi. */
    public function apply(Module $module, ?User $user, Closure $mutate): ?UserModuleProgress
    {
        if ($user === null) {
            session([self::guestKey($module) => $this->normalise($mutate($this->state($module, null)), $this->topicCount($module))]);

            return null;
        }

        return DB::transaction(function () use ($module, $user, $mutate) {
            $state = $this->normalise($mutate($this->state($module, $user)), $this->topicCount($module));

            return $this->progress->sync($module, $user, $state);
        });
    }

    public function topicState(Module $module, ?User $user, int $k): array
    {
        return $this->state($module, $user)['topics'][$k] ?? self::emptyTopic();
    }

    public function read(Module $module, ?User $user, int $k): ?UserModuleProgress
    {
        return $this->apply($module, $user, function (array $s) use ($k) {
            $s['topics'][$k]['learnDone'] = true;

            return $s;
        });
    }

    /** Isi studio topik k dari bab topiknya (kunci jawaban hanya dipakai di server). */
    public function studio(Module $module, int $k): array
    {
        $chapter = $module->relationLoaded('chapters')
            ? $module->chapters->firstWhere('order_index', $k + 1)
            : $module->chapters()->where('order_index', $k + 1)->first();

        return $chapter?->content()['studio'] ?? [];
    }

    /** Siswa dan tamu mengikuti urutan belajar dan mencatat langkahnya (tamu: di sesi). Staf hanya melihat hasil penilaian. */
    public static function writes(?User $user): bool
    {
        return $user === null || ! $user->isStaff();
    }

    /** Misi topik berhasil dan semua soal latihannya sudah diperiksa, benar maupun keliru. */
    private static function complete(array $topic, array $quizIds): bool
    {
        return ! empty($topic['missionPassed']) && self::quizLeft($topic, $quizIds) === 0;
    }

    private static function quizLeft(array $topic, array $quizIds): int
    {
        $checked = (array) ($topic['quizChecked'] ?? []);

        return count(array_filter($quizIds, fn ($id) => empty($checked[$id])));
    }

    /** @return array<int, list<string>> id soal latihan per topik */
    private function quizIds(Module $module): array
    {
        return QuestionItem::where('module_id', $module->id)
            ->where('source', 'package')->where('origin_phase', 'latihan')
            ->orderBy('id')->get(['external_id', 'topic_index'])
            ->groupBy('topic_index')->map(fn ($items) => $items->pluck('external_id')->all())->all();
    }

    /**
     * Gembok antartopik, satu sumber untuk halaman materi, studio, ringkasan modul, dan rute server.
     * Topik terbuka setelah semua topik sebelumnya selesai (misi berhasil dan semua soal latihan diperiksa).
     * Topik yang pernah dibuka, dan semua topik modul yang Evaluasinya pernah dikerjakan, tetap terbuka untuk diulang.
     *
     * 'blocker' adalah indeks topik pertama yang belum selesai, null bila semua sudah (Evaluasi terbuka).
     *
     * @return array{topics: list<array{open: bool, complete: bool, mission: bool, left: int, total: int}>, blocker: ?int, evaluation: bool}
     */
    public function gates(Module $module, ?User $user, ?array $state = null): array
    {
        $staff = ! self::writes($user);
        $state ??= $staff ? $this->normalise([], $this->topicCount($module)) : $this->state($module, $user);
        $quizIds = $this->quizIds($module);
        $evaluated = ! empty($state['post']['done']);
        $blocker = null;
        $topics = [];
        foreach ($state['topics'] as $k => $t) {
            $ids = $quizIds[$k] ?? [];
            $complete = self::complete($t, $ids);
            $topics[] = [
                'open' => $staff || $evaluated || $blocker === null || ! empty($t['learnDone']) || ! empty($t['trialA']),
                'complete' => $complete,
                'mission' => ! empty($t['missionPassed']),
                'left' => self::quizLeft($t, $ids),
                'total' => count($ids),
            ];
            if (! $complete) {
                $blocker ??= $k;
            }
        }

        return ['topics' => $topics, 'blocker' => $blocker, 'evaluation' => $staff || $evaluated || $blocker === null];
    }

    public static function topicLabel(int $k): string
    {
        return 'Topik '.(['I', 'II', 'III', 'IV', 'V', 'VI'][$k] ?? $k + 1);
    }

    /** Pesan untuk topik yang masih terkunci. $target null berarti topiknya terbuka. */
    public static function lockedText(array $gates, int $target): ?string
    {
        if ($gates['topics'][$target]['open'] ?? false) {
            return null;
        }
        $first = $gates['blocker'] ?? 0;
        $total = $gates['topics'][$first]['total'] ?? 0;

        return 'Selesaikan '.self::topicLabel($first).' dulu: misi Studio berhasil'.($total > 0 ? " dan {$total} soal latihannya diperiksa" : '').'. '
            .($first === $target - 1 ? 'Setelah itu '.self::topicLabel($target).' terbuka.' : self::topicLabel($target).' terbuka setelah semua topik sebelumnya selesai.');
    }

    /** Petunjuk di dekat tombol lanjut yang terkunci: apa yang masih kurang di topik ini. */
    public static function nextHint(string $here, string $target, bool $missionPassed, int $left, int $total): string
    {
        return match (true) {
            ! $missionPassed && $left > 0 => "Selesaikan misi Studio {$here} dan periksa semua {$total} soal di atas untuk membuka {$target}.",
            ! $missionPassed => "Selesaikan misi Studio {$here} untuk membuka {$target}.",
            default => "Periksa {$left} soal latihan lagi di atas untuk membuka {$target}.",
        };
    }

    /** Prediksi sebelum Uji A. Setelah Uji A berjalan, prediksi tidak bisa diganti lagi. */
    public function predict(Module $module, ?User $user, int $k, int $choice): array
    {
        $pred = $this->studio($module, $k)['pred'] ?? [];
        $this->assertChoice($choice, $pred['opts'] ?? []);
        if (! self::writes($user)) {
            return ['saved' => false];
        }
        $saved = false;
        $this->apply($module, $user, function (array $s) use ($k, $choice, &$saved) {
            if (empty($s['topics'][$k]['trialA'])) {
                $s['topics'][$k]['pred'] = $choice;
                $saved = true;
            }

            return $s;
        });

        return ['saved' => $saved];
    }

    /** Uji A atau Uji B dijalankan di adegan. Ringkasan angka dari adegan disimpan sebagai catatan siswa. */
    public function trial(Module $module, ?User $user, int $k, string $which, array $summary): array
    {
        $test = $this->studio($module, $k)['tests'][$which] ?? [];
        if (self::writes($user)) {
            $t = $this->topicState($module, $user, $k);
            if (empty($t['learnDone'])) {
                throw new TopicStepRefused('Baca materi topik ini dulu, lalu buka studionya.');
            }
            if ($which === 'B' && empty($t['trialA'])) {
                throw new TopicStepRefused('Jalankan Uji A dulu.');
            }
            $clean = [];
            foreach (array_slice($summary, 0, 8, true) as $key => $value) {
                if (is_scalar($value)) {
                    $clean[mb_substr((string) $key, 0, 40)] = mb_substr((string) $value, 0, 80);
                }
            }
            $this->apply($module, $user, function (array $s) use ($k, $which, $clean) {
                $s['topics'][$k]['trial'.$which] = $clean ?: ['selesai' => '1'];

                return $s;
            });
        }

        return ['result' => $test['result'] ?? '', 'reading' => TrialReading::of($module, $k, $summary)];
    }

    /** Analisis hasil Uji A dan B. Kunci dan pembahasan baru dikirim setelah siswa memilih. */
    public function compare(Module $module, ?User $user, int $k, int $choice): array
    {
        $studio = $this->studio($module, $k);
        $cmp = $studio['cmp'] ?? [];
        $this->assertChoice($choice, $cmp['opts'] ?? []);
        $prediction = null;
        if (self::writes($user)) {
            $t = $this->topicState($module, $user, $k);
            if (empty($t['trialA']) || empty($t['trialB'])) {
                throw new TopicStepRefused('Jalankan Uji A dan Uji B dulu.');
            }
            $prediction = $t['pred'];
            $this->apply($module, $user, function (array $s) use ($k, $choice) {
                $s['topics'][$k]['cmpAns'] = $choice;
                $s['topics'][$k]['cmpChecked'] = true;

                return $s;
            });
        }
        $predAns = $studio['pred']['ans'] ?? null;

        return $this->choiceResult($cmp, $choice) + [
            'prediction' => [
                'correct' => $predAns !== null && $prediction !== null ? (int) $prediction === (int) $predAns : null,
                'answer' => $predAns,
            ],
        ];
    }

    /** Misi mandiri: nilai diperiksa server (himpunan lulus) atau, untuk pengatur khusus adegan, putusan adegan. */
    public function mission(Module $module, ?User $user, int $k, mixed $value, bool $deviceOk): array
    {
        $mission = $this->studio($module, $k)['mission'] ?? [];
        $control = $mission['control'] ?? ['type' => 'custom'];
        if (($control['type'] ?? '') === 'range' && ! MissionCheck::inRange($control, $value)) {
            throw new \InvalidArgumentException('Nilai di luar rentang misi.');
        }
        $passed = app(MissionCheck::class)->passes($module, $k, $control, $value, $deviceOk);
        $tries = 1;
        if (self::writes($user)) {
            $t = $this->topicState($module, $user, $k);
            if (empty($t['cmpChecked'])) {
                throw new TopicStepRefused('Bandingkan hasil Uji A dan Uji B dulu.');
            }
            $stored = is_scalar($value) ? $value : null;
            $this->apply($module, $user, function (array $s) use ($k, $stored, $passed, &$tries) {
                $tries = (int) ($s['topics'][$k]['missionTries'] ?? 0) + 1;
                $s['topics'][$k]['missionTries'] = $tries;
                $s['topics'][$k]['missionLast'] = $stored;
                $s['topics'][$k]['missionVal'] = $stored;
                $s['topics'][$k]['missionPassed'] = ! empty($s['topics'][$k]['missionPassed']) || $passed;

                return $s;
            });
        }

        return [
            'passed' => $passed,
            'tries' => $tries,
            'message' => $passed
                ? (($mission['success'] ?? '') ?: 'Misi berhasil.')
                : ($tries >= 2 && ($mission['hint'] ?? '') !== '' ? 'Petunjuk: '.$mission['hint'] : 'Belum memenuhi semua batas. Ubah nilainya, lalu periksa lagi.'),
        ];
    }

    /** Refleksi setelah misi. Kunci dan pembahasan dikirim setelah siswa memilih. */
    public function reflect(Module $module, ?User $user, int $k, int $choice): array
    {
        $ref = $this->studio($module, $k)['ref'] ?? [];
        $this->assertChoice($choice, $ref['opts'] ?? []);
        if (self::writes($user)) {
            $t = $this->topicState($module, $user, $k);
            if (empty($t['missionPassed'])) {
                throw new TopicStepRefused('Selesaikan misi mandiri dulu.');
            }
            $this->apply($module, $user, function (array $s) use ($k, $choice) {
                $s['topics'][$k]['refAns'] = $choice;
                $s['topics'][$k]['refChecked'] = true;

                return $s;
            });
        }

        return $this->choiceResult($ref, $choice);
    }

    /**
     * Umpan balik langkah yang sudah dinilai, untuk studio yang dibuka ulang. Kunci dan pembahasan hanya ikut
     * untuk langkah yang sudah dijawab siswa; langkah yang belum dijawab tidak membawa apa pun.
     *
     * @return array{tests: array{A: ?string, B: ?string}, cmp: ?array, ref: ?array}
     */
    public function answered(Module $module, int $k, array $t): array
    {
        $studio = $this->studio($module, $k);
        $out = ['tests' => ['A' => null, 'B' => null], 'cmp' => null, 'ref' => null];
        foreach (['A', 'B'] as $which) {
            if (! empty($t['trial'.$which])) {
                $out['tests'][$which] = (string) ($studio['tests'][$which]['result'] ?? '');
            }
        }
        foreach (['cmp' => 'cmpChecked', 'ref' => 'refChecked'] as $part => $flag) {
            $choice = $t[$part.'Ans'] ?? null;
            $opts = $studio[$part]['opts'] ?? [];
            if (! empty($t[$flag]) && is_numeric($choice) && $choice >= 0 && $choice < count($opts)) {
                $out[$part] = $this->choiceResult($studio[$part], (int) $choice) + ['choice' => (int) $choice];
            }
        }
        if ($out['cmp'] !== null) {
            $predAns = $studio['pred']['ans'] ?? null;
            $pred = $t['pred'] ?? null;
            $out['cmp']['prediction'] = [
                'correct' => $predAns !== null && is_numeric($pred) ? (int) $pred === (int) $predAns : null,
                'answer' => $predAns,
            ];
        }

        return $out;
    }

    /**
     * Keadaan tiap topik untuk pilihan topik di studio.
     *
     * @return list<array{read: bool, studio: bool, done: bool, complete: bool, locked: ?string}>
     */
    public function topicStatuses(Module $module, ?User $user): array
    {
        $state = self::writes($user) ? $this->state($module, $user) : $this->normalise([], $this->topicCount($module));
        $gates = $this->gates($module, $user, $state);
        $out = [];
        foreach ($state['topics'] as $k => $t) {
            $complete = $gates['topics'][$k]['complete'];
            $out[] = [
                'read' => ! empty($t['learnDone']),
                'studio' => ! empty($t['missionPassed']) && ! empty($t['refChecked']),
                'done' => $complete && ! empty($t['refChecked']),
                'complete' => $complete,
                'locked' => self::lockedText($gates, $k),
            ];
        }

        return $out;
    }

    private function choiceResult(array $part, int $choice): array
    {
        $answer = (int) ($part['ans'] ?? 0);

        return [
            'correct' => $choice === $answer,
            'answer' => $answer,
            'explanation' => $part['exp'] ?? '',
            'why' => $choice === $answer ? '' : (string) ($part['why'][$choice] ?? ''),
        ];
    }

    private function assertChoice(int $choice, array $options): void
    {
        if ($choice < 0 || $choice >= count($options)) {
            throw new \InvalidArgumentException('Pilihan tidak ada di soal ini.');
        }
    }

    /**
     * Menilai satu soal latihan topik lalu menyimpannya. Kunci dan pembahasan baru dikirim setelah jawaban tersimpan.
     *
     * @return array{correct: bool, key: ?string, explanation: ?string, quadrant: string, feedback: string}
     */
    public function quiz(Module $module, ?User $user, int $k, QuestionItem $item, string $answer, string $confidence): array
    {
        $topic = $this->topicState($module, $user, $k);
        $id = (string) $item->external_id;
        if (! empty($topic['quizChecked'][$id]) && isset($topic['quizAns'][$id])) {
            // Soal yang sudah diperiksa terkunci: hasil pertamanya yang berlaku.
            return self::grade($item, (string) $topic['quizAns'][$id], (string) ($topic['quizConf'][$id] ?? 'low'));
        }
        $result = self::grade($item, $answer, $confidence);

        $this->apply($module, $user, function (array $s) use ($k, $item, $answer, $confidence) {
            $id = (string) $item->external_id;
            $s['topics'][$k]['quizAns'][$id] = $answer;
            $s['topics'][$k]['quizConf'][$id] = $confidence;
            $s['topics'][$k]['quizChecked'][$id] = true;

            return $s;
        });

        return $result;
    }

    /**
     * Penilaian satu jawaban tanpa menyimpan apa pun (juga dipakai pratinjau staf dan soal yang sudah diperiksa).
     *
     * @return array{correct: bool, key: ?string, explanation: ?string, quadrant: string, feedback: string}
     */
    public static function grade(QuestionItem $item, string $answer, string $confidence): array
    {
        $key = $item->answer_json['key'] ?? null;
        $correct = $key !== null && $answer === $key;
        $confidence = in_array($confidence, Confidence::LEVELS, true) ? $confidence : 'low';

        return [
            'correct' => $correct,
            'key' => $key,
            'explanation' => $item->explanation,
            'quadrant' => Confidence::quadrant($correct, $confidence),
            'feedback' => Confidence::feedback($correct, $confidence),
        ];
    }

    /** Latihan topik terbuka begitu misi mandirinya berhasil. Refleksi tetap ditawarkan studio, tetapi tidak menahan latihan. */
    public static function quizOpen(array $topic): bool
    {
        return ! empty($topic['missionPassed']);
    }

    public const EVALUATION_LOCKED = 'Evaluasi terbuka setelah misi mandiri di semua topik berhasil dan semua soal latihannya diperiksa.';

    /** Soal Cek awal ('diag') atau Evaluasi ('post') modul topik, urut sesuai paket, berkunci id. */
    public function assessmentItems(Module $module, string $phase): Collection
    {
        return QuestionItem::where('module_id', $module->id)
            ->where('source', 'package')
            ->where('origin_phase', $phase === 'post' ? 'evaluasi' : 'diagnostik')
            ->orderBy('id')
            ->get()
            ->keyBy('id');
    }

    /**
     * Menilai Cek awal atau Evaluasi. Jawaban dan keyakinan berkunci id QuestionItem.
     * Siswa: jawaban disimpan ke state lalu dihitung ulang (skor, tetes, penguasaan). Tamu: hanya di sesi. Staf: hanya dinilai.
     *
     * @return array{score: int, cbm: int, critical: array<int, string>, correct_count: int, total: int, feedback: array<int, array<string, mixed>>}
     */
    public function assessment(Module $module, ?User $user, string $phase, Collection $items, array $answers, array $conf): array
    {
        $bucket = ['answers' => [], 'conf' => [], 'done' => true];
        foreach ($items as $id => $item) {
            if (isset($answers[$id])) {
                $bucket['answers'][$item->external_id] = (string) $answers[$id];
                $bucket['conf'][$item->external_id] = in_array($conf[$id] ?? null, Confidence::LEVELS, true) ? $conf[$id] : 'low';
            }
        }

        if (self::writes($user)) {
            $this->apply($module, $user, function (array $s) use ($phase, $bucket) {
                $s[$phase] = $bucket;

                return $s;
            });
        }

        $score = $this->progress->scorePhase($items->keyBy('external_id'), $bucket);
        $feedback = [];
        $correct = 0;
        foreach ($items as $id => $item) {
            $chosen = $bucket['answers'][$item->external_id] ?? null;
            if ($chosen === null) {
                continue;
            }
            $result = self::grade($item, $chosen, $bucket['conf'][$item->external_id]);
            $correct += $result['correct'] ? 1 : 0;
            $feedback[] = [
                'question_id' => $id,
                'question_text' => $item->stem,
                'selected_option' => $chosen,
                'correct_option' => $result['key'],
                'is_correct' => $result['correct'],
                'quadrant' => $result['quadrant'],
                'quadrant_label' => Confidence::LABELS[$result['quadrant']],
                'misconception_title' => null,
                'explanation' => $item->explanation,
            ];
        }

        return [
            'score' => (int) $score['pct'],
            'cbm' => (int) $score['cbm'],
            'critical' => $score['critical'],
            'correct_count' => $correct,
            'total' => $items->count(),
            'feedback' => $feedback,
        ];
    }

    /** Evaluasi hanya untuk pengguna yang masuk, setelah semua topik selesai. Evaluasi yang pernah dikerjakan tetap bisa diulang. */
    public function evaluationOpen(Module $module, ?User $user): bool
    {
        return $user !== null && $this->gates($module, $user)['evaluation'];
    }

    /** Soal latihan topik k (soal paket fase latihan), urut sesuai paket. */
    public function quizItems(Module $module, int $k)
    {
        return QuestionItem::where('module_id', $module->id)
            ->where('source', 'package')
            ->where('origin_phase', 'latihan')
            ->where('topic_index', $k)
            ->orderBy('id')
            ->get();
    }

    public static function emptyTopic(): array
    {
        return [
            'learnDone' => false, 'pred' => null, 'trialA' => null, 'trialB' => null,
            'cmpAns' => null, 'cmpChecked' => false,
            'missionVal' => null, 'missionLast' => null, 'missionTries' => 0, 'missionPassed' => false,
            'refAns' => null, 'refChecked' => false,
            'quizAns' => [], 'quizConf' => [], 'quizChecked' => [],
        ];
    }
}
