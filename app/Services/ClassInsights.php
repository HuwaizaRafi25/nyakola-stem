<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Support\Confidence;
use App\Support\StaffLabel;
use Generator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu sumber angka kelas di Ruang mentor: rekap CSV, empat kartu keyakinan, miskonsepsi, dan hasil ujian.
 * Isinya selalu sama: jawaban siswa pada Cek awal, Evaluasi, dan Ujian Ketuntasan di modul terbit.
 * Cakupannya semua modul terbit, atau hanya modul satu penyusun lewat forAuthor().
 * Latihan Asah dan soal latihan topik tidak dihitung karena siswa memang sedang mencoba-coba di sana.
 *
 * Jawabannya tersimpan di tiga tempat:
 * - user_question_attempts: Cek awal dan Evaluasi modul bab, setiap percobaan;
 * - user_module_progress.package_state_json: Cek awal dan Evaluasi modul topik, percobaan terakhir;
 * - assessment_attempts: Ujian Ketuntasan semua modul, setiap percobaan.
 */
class ClassInsights
{
    public const SOURCE_NOTE = 'Cek awal, Evaluasi, dan Ujian Ketuntasan';

    private const TOP = 10;

    private ?int $authorId = null;

    public function __construct(private PackageProgressService $progress) {}

    /** Salinan dengan cakupan modul yang disusun satu akun; null berarti semua modul terbit. */
    public function forAuthor(?int $authorId): static
    {
        $scoped = clone $this;
        $scoped->authorId = $authorId;

        return $scoped;
    }

    /**
     * Satu baris per jawaban yang sudah dinilai.
     *
     * @return Generator<int, array{at: ?Carbon, user: User, module: Module, phase: string, correct: bool, confidence: string, quadrant: string, tag: ?string, title: ?string, question: ?string, item: ?int}>
     */
    public function rows(): Generator
    {
        yield from $this->chapterModuleRows();
        yield from $this->topicModuleRows();
        yield from $this->examRows();
    }

    /** @return array{quadrants: array<string,int>, answers: int, misconceptions: Collection, exams: Collection, tricky: Collection} */
    public function summary(): array
    {
        $quadrants = array_fill_keys(array_keys(Confidence::POINTS), 0);
        $groups = [];
        $items = [];

        foreach ($this->rows() as $row) {
            $quadrants[$row['quadrant']]++;
            $critical = $row['quadrant'] === 'critical_misconception' ? 1 : 0;

            if ($row['item'] !== null) {
                $items[$row['item']] ??= ['n' => 0, 'wrong' => 0, 'critical' => 0];
                $items[$row['item']]['n']++;
                $items[$row['item']]['wrong'] += $row['correct'] ? 0 : 1;
                $items[$row['item']]['critical'] += $critical;
            }
            if ($row['correct'] || ! $row['tag']) {
                continue;
            }
            $key = $row['module']->id.'|'.mb_strtolower($row['tag']);
            $groups[$key] ??= ['tag' => $row['tag'], 'module' => $row['module'], 'total' => 0, 'critical' => 0, 'cases' => []];
            $groups[$key]['total']++;
            $groups[$key]['critical'] += $critical;
            // Alasan dihitung bersama soalnya, supaya yang tampil selalu pasangan yang benar-benar terjadi.
            [$title, $question] = [(string) $row['title'], (string) $row['question']];
            $groups[$key]['cases'][$title][$question] = ($groups[$key]['cases'][$title][$question] ?? 0) + 1;
        }

        $misconceptions = collect($groups)
            ->sortByDesc(fn ($g) => [$g['total'], $g['critical']])
            ->take(self::TOP)
            ->map(function (array $g) {
                // Satu konsep bisa dikelirukan dengan beberapa cara; yang ditulis adalah alasan yang paling sering,
                // beserta soal tempat alasan itu paling sering muncul.
                $cases = $g['cases'];
                if (count($cases) > 1) {
                    unset($cases['']);
                }
                uasort($cases, fn ($a, $b) => array_sum($b) <=> array_sum($a));
                $title = (string) array_key_first($cases);
                $questions = $cases[$title];
                arsort($questions);
                $concept = StaffLabel::concept($g['tag']);

                return [
                    'title' => $title !== '' ? $title : ($concept ? 'Keliru pada konsep '.$concept : 'Satu konsep di modul ini sering keliru'),
                    'question' => (string) array_key_first($questions),
                    'concept' => $concept,
                    'module' => $g['module'],
                    'total' => $g['total'],
                    'critical' => $g['critical'],
                ];
            })->values();

        return [
            'quadrants' => $quadrants,
            'answers' => array_sum($quadrants),
            'misconceptions' => $misconceptions,
            'exams' => $this->exams(),
            'tricky' => $this->tricky($items),
        ];
    }

    /** Ujian Ketuntasan per modul. */
    private function exams(): Collection
    {
        return $this->scoped(AssessmentAttempt::query())
            ->where('kind', 'mastery')->where('status', 'submitted')
            ->get(['id', 'user_id', 'module_id', 'score', 'result_json->passed as passed'])
            ->groupBy('module_id')
            ->map(fn ($g) => [
                'module' => $g->first()->module,
                'attempts' => $g->count(),
                'students' => $g->pluck('user_id')->unique()->count(),
                'passed' => $g->filter(fn ($a) => filter_var($a->passed, FILTER_VALIDATE_BOOLEAN))->pluck('user_id')->unique()->count(),
                'avg' => (int) round((float) $g->avg('score')),
            ])->sortByDesc('attempts')->values();
    }

    /** Soal ujian yang paling sering dijawab salah dengan sangat yakin. */
    private function tricky(array $stats): Collection
    {
        $top = collect($stats)->filter(fn ($s) => $s['wrong'] > 0)
            ->sortByDesc(fn ($s) => [$s['critical'], $s['wrong'] / $s['n']])
            ->take(8);
        $items = QuestionItem::with('module:id,code,title,slug,author_id,delivery')->whereIn('id', $top->keys())->get()->keyBy('id');

        return $top->map(fn ($s, $id) => isset($items[$id]) ? $s + ['item' => $items[$id]] : null)->filter()->values();
    }

    private function chapterModuleRows(): Generator
    {
        foreach ($this->scoped(UserQuestionAttempt::query())->with('question:id,question_text')->lazyByIdDesc(500) as $a) {
            yield [
                'at' => $a->created_at,
                'user' => $a->user,
                'module' => $a->module,
                'phase' => $a->phase === 'post' ? 'Evaluasi' : 'Cek awal',
                'correct' => $a->is_correct,
                'confidence' => $a->confidence_level,
                'quadrant' => $a->cbm_quadrant,
                'tag' => $a->misconception_tag,
                'title' => $a->misconception_title,
                'question' => $a->question?->question_text,
                'item' => null,
            ];
        }
    }

    private function topicModuleRows(): Generator
    {
        $bank = [];
        foreach ($this->scoped(UserModuleProgress::query())->whereNotNull('package_state_json')->lazyByIdDesc(200) as $p) {
            $bank[$p->module_id] ??= QuestionItem::where('module_id', $p->module_id)->where('source', 'package')
                ->whereIn('origin_phase', ['diagnostik', 'evaluasi'])->get()->keyBy('external_id');

            foreach ($this->progress->assessmentAnswers($bank[$p->module_id], $p) as $a) {
                $option = $a['correct'] ? null : collect($a['item']->options_json)->firstWhere('key', $a['answer']);
                yield [
                    // Waktu per jawaban tidak disimpan di modul topik; yang ada waktu kegiatan terakhir di modul itu.
                    'at' => $p->last_activity_at ?? $p->updated_at,
                    'user' => $p->user,
                    'module' => $p->module,
                    'phase' => $a['phase'],
                    'correct' => $a['correct'],
                    'confidence' => $a['confidence'],
                    'quadrant' => Confidence::quadrant($a['correct'], $a['confidence']),
                    'tag' => $a['correct'] ? null : StaffLabel::concept($a['item']->concept_tag),
                    'title' => ($option['why'] ?? '') ?: null,
                    'question' => $a['item']->stem,
                    'item' => null,
                ];
            }
        }
    }

    private function examRows(): Generator
    {
        $attempts = $this->scoped(AssessmentAttempt::query())->where('kind', 'mastery')->where('status', 'submitted');
        $stems = [];
        foreach ($attempts->lazyByIdDesc(100) as $a) {
            $stems[$a->module_id] ??= QuestionItem::where('module_id', $a->module_id)->pluck('stem', 'id');
            foreach ($a->result_json['items'] ?? [] as $row) {
                // Uraian yang tidak dinilai penilai AI tidak punya benar atau salah.
                if (! isset($row['id'], $row['quadrant']) || ($row['correct'] ?? null) === null) {
                    continue;
                }
                yield [
                    'at' => $a->submitted_at,
                    'user' => $a->user,
                    'module' => $a->module,
                    'phase' => 'Ujian Ketuntasan',
                    'correct' => (bool) $row['correct'],
                    'confidence' => $row['confidence'] ?? 'low',
                    'quadrant' => $row['quadrant'],
                    'tag' => $row['correct'] ? null : StaffLabel::concept($row['concept'] ?? null),
                    'title' => $row['correct'] ? null : ($row['why_chosen'] ?? null),
                    'question' => $stems[$a->module_id][(int) $row['id']] ?? null,
                    'item' => (int) $row['id'],
                ];
            }
        }
    }

    /** Hanya siswa dan modul terbit; pratinjau staf tidak ikut. */
    private function scoped($query)
    {
        return $query->with(['user:id,name,institution', 'module:id,code,title,slug,author_id,delivery'])
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->whereHas('module', fn ($q) => $q->where('status', 'published')
                ->when($this->authorId !== null, fn ($m) => $m->where('author_id', $this->authorId)));
    }
}
