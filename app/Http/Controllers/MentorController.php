<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\Chapter;
use App\Models\DiagnosticQuestion;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MentorController extends Controller
{
    public function dashboard()
    {
        /** @var User $user */
        $user = Auth::user();

        // Separate mentor's active/pending authored modules on top, published catalog references, and coming_soon roadmap
        $allVisibleModules = Module::withCount(['chapters', 'diagnosticQuestions', 'questionItems'])
            ->where(function ($q) use ($user) {
                $q->where('author_id', $user->id)
                    ->orWhere('status', 'published');
                if ($user->isAdmin()) {
                    $q->orWhere('status', 'pending_review');
                }
            })
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 WHEN status = 'draft' THEN 1 WHEN status = 'published' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->get();

        $myModules = $allVisibleModules->where('status', '!=', 'coming_soon')->values();
        $roadmapModules = $allVisibleModules->where('status', 'coming_soon')->values();

        // Mentor hanya melihat siswa dan jawaban di modul yang ia susun; admin melihat semua modul.
        $scopeIds = $user->isAdmin() ? null : Module::where('author_id', $user->id)->pluck('id');

        $recentProgress = UserModuleProgress::with(['user:id,name', 'module:id,code'])
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->when($scopeIds !== null, fn ($q) => $q->whereIn('module_id', $scopeIds))
            ->latest('updated_at')
            ->take(12)
            ->get();

        // Hanya jawaban siswa, supaya pratinjau staf tidak mengotori data kelas.
        $attempts = UserQuestionAttempt::with(['module:id,code,title'])
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->when($scopeIds !== null, fn ($q) => $q->whereIn('module_id', $scopeIds))
            ->get(['id', 'user_id', 'module_id', 'cbm_quadrant', 'misconception_tag', 'misconception_title']);

        $quadrants = [
            'mastery' => $attempts->where('cbm_quadrant', 'mastery')->count(),
            'lucky_guess' => $attempts->where('cbm_quadrant', 'lucky_guess')->count(),
            'knowledge_gap' => $attempts->where('cbm_quadrant', 'knowledge_gap')->count(),
            'critical_misconception' => $attempts->where('cbm_quadrant', 'critical_misconception')->count(),
        ];

        $misconceptionHeatmap = $attempts
            ->whereNotNull('misconception_tag')
            ->groupBy('misconception_tag')
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'tag' => $first->misconception_tag,
                    'title' => $first->misconception_title,
                    'module_code' => $first->module->code ?? '-',
                    'module_title' => $first->module->title ?? 'Modul',
                    'total' => $group->count(),
                    'critical' => $group->where('cbm_quadrant', 'critical_misconception')->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        [$examByModule, $trickyItems, $assessQuadrants] = $this->assessmentInsights($scopeIds);
        foreach ($assessQuadrants as $q => $n) {
            $quadrants[$q] = ($quadrants[$q] ?? 0) + $n;
        }

        // Pertanyaan Balai Karsa yang belum diperiksa mentor, dari yang paling lama menunggu.
        $threadsToCheck = ForumThread::with(['user:id,name', 'module:id,code'])
            ->needsMentorCheck()
            ->withAnswerStatus()
            ->oldest()
            ->take(6)
            ->get();
        $threadsToCheckCount = ForumThread::needsMentorCheck()->count();

        return view('mentor.dashboard', compact(
            'user',
            'myModules',
            'roadmapModules',
            'recentProgress',
            'quadrants',
            'misconceptionHeatmap',
            'examByModule',
            'trickyItems',
            'threadsToCheck',
            'threadsToCheckCount'
        ));
    }

    /**
     * Ringkasan Ujian Ketuntasan per modul dan soal yang paling sering membuat siswa yakin tapi keliru.
     * Hanya data siswa; pratinjau staf tidak ikut.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection, 2: array<string,int>}
     */
    private function assessmentInsights(?\Illuminate\Support\Collection $scopeIds = null): array
    {
        $attempts = AssessmentAttempt::with('module:id,code,title,slug')
            ->where('status', 'submitted')
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->when($scopeIds !== null, fn ($q) => $q->whereIn('module_id', $scopeIds))
            ->latest('submitted_at')
            ->take(3000)
            ->get(['id', 'user_id', 'module_id', 'kind', 'score', 'result_json', 'submitted_at']);

        $examByModule = $attempts->where('kind', 'mastery')->groupBy('module_id')->map(fn ($g) => [
            'module' => $g->first()->module,
            'attempts' => $g->count(),
            'students' => $g->pluck('user_id')->unique()->count(),
            'passed' => $g->filter(fn ($a) => (bool) ($a->result_json['passed'] ?? false))->pluck('user_id')->unique()->count(),
            'avg' => (int) round((float) $g->avg('score')),
        ])->sortByDesc('attempts')->values();

        $stats = [];
        $quadrants = ['mastery' => 0, 'lucky_guess' => 0, 'knowledge_gap' => 0, 'critical_misconception' => 0];
        foreach ($attempts as $a) {
            foreach (($a->result_json['items'] ?? []) as $row) {
                if (! isset($row['id']) || ($row['correct'] ?? null) === null) {
                    continue;
                }
                $id = (int) $row['id'];
                $stats[$id] ??= ['n' => 0, 'wrong' => 0, 'critical' => 0];
                $stats[$id]['n']++;
                $stats[$id]['wrong'] += $row['correct'] ? 0 : 1;
                $stats[$id]['critical'] += ($row['quadrant'] ?? null) === 'critical_misconception' ? 1 : 0;
                if (isset($quadrants[$row['quadrant'] ?? ''])) {
                    $quadrants[$row['quadrant']]++;
                }
            }
        }
        $top = collect($stats)->filter(fn ($s) => $s['wrong'] > 0)
            ->sortByDesc(fn ($s) => [$s['critical'], $s['wrong'] / $s['n']])
            ->take(8);
        $items = QuestionItem::with('module:id,code')->whereIn('id', $top->keys())->get()->keyBy('id');
        $trickyItems = $top->map(fn ($s, $id) => isset($items[$id]) ? $s + ['item' => $items[$id]] : null)->filter()->values();

        return [$examByModule, $trickyItems, $quadrants];
    }

    protected function authorizeModuleOwnership(Module $module): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && $module->author_id !== $user->id)) {
            abort(403, 'Kamu hanya bisa mengelola modul yang kamu susun sendiri.');
        }
        if (! request()->isMethod('GET') && ($why = $module->editBlock($user))) {
            abort(403, $why);
        }
    }

    protected function sanitizeCsvCell(?string $value): string
    {
        $str = (string) ($value ?? '-');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    public function exportCbmCsv()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="nyakola-rekap-cbm-' . now()->format('Ymd') . '.csv"',
        ];

        $user = Auth::user();
        $scopeIds = $user->isAdmin() ? null : Module::where('author_id', $user->id)->pluck('id');

        $callback = function () use ($scopeIds): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Pelajar', 'Institusi', 'Modul', 'Fase', 'Benar', 'Keyakinan', 'Kuadran keyakinan', 'Tag miskonsepsi', 'Catatan']);

            $cursor = UserQuestionAttempt::with(['user:id,name,institution', 'module:id,code'])
                ->whereHas('user', fn ($q) => $q->where('role', 'student'))
                ->when($scopeIds !== null, fn ($q) => $q->whereIn('module_id', $scopeIds))
                ->latest()
                ->cursor();

            foreach ($cursor as $a) {
                fputcsv($out, [
                    $a->created_at?->format('Y-m-d H:i') ?? '-',
                    $this->sanitizeCsvCell($a->user->name ?? '-'),
                    $this->sanitizeCsvCell($a->user->institution ?? '-'),
                    $this->sanitizeCsvCell($a->module->code ?? '-'),
                    $a->phase,
                    $a->is_correct ? 'Ya' : 'Tidak',
                    $a->confidence_level,
                    $a->cbm_quadrant,
                    $this->sanitizeCsvCell($a->misconception_tag ?? '-'),
                    $this->sanitizeCsvCell($a->misconception_title ?? '-'),
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function manageModule(Module $module)
    {
        $this->authorizeModuleOwnership($module);
        if ($why = $module->editBlock(Auth::user())) {
            return redirect()->route('mentor.studio.show', $module)->with('status', $why);
        }
        $module->load([
            'chapters' => fn ($q) => $q->orderBy('order_index'),
            'diagnosticQuestions' => fn ($q) => $q->orderBy('order_index'),
        ]);

        return view('mentor.manage-module', compact('module'));
    }

    public function storeChapter(Request $request, Module $module)
    {
        $this->authorizeModuleOwnership($module);

        $data = $request->validate([
            'badge_label' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:180'],
            'reading_minutes' => ['required', 'integer', 'min:1', 'max:30'],
            'body_narrative' => ['required', 'string', 'min:20'],
            'local_analogy' => ['nullable', 'string'],
            'key_takeaway' => ['nullable', 'string'],
        ]);

        $nextOrder = (int) $module->chapters()->max('order_index') + 1;

        $chapter = Chapter::create(array_merge($data, [
            'module_id' => $module->id,
            'order_index' => $nextOrder,
        ]));
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            Auth::user(),
            'chapter.created',
            "Menambahkan bab baru \"{$chapter->title}\" pada modul {$module->code}.",
            'Chapter',
            $chapter->id
        );

        return back()->with('status', 'Bab materi baru berhasil ditambahkan ke modul.');
    }

    public function updateChapter(Request $request, Chapter $chapter)
    {
        $chapter->load('module');
        $this->authorizeModuleOwnership($chapter->module);

        $data = $request->validate([
            'badge_label' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:180'],
            'reading_minutes' => ['required', 'integer', 'min:1', 'max:30'],
            'body_narrative' => ['required', 'string', 'min:20'],
            'local_analogy' => ['nullable', 'string'],
            'key_takeaway' => ['nullable', 'string'],
        ]);

        $chapter->update($data);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'chapter.updated',
            "Memperbarui bab materi \"{$chapter->title}\".",
            'Chapter',
            $chapter->id
        );

        return back()->with('status', 'Bab materi berhasil diperbarui.');
    }

    public function deleteChapter(Chapter $chapter)
    {
        $chapter->load('module');
        $this->authorizeModuleOwnership($chapter->module);

        $moduleId = $chapter->module_id;
        $title = $chapter->title;
        $chapterId = $chapter->id;

        DB::transaction(function () use ($chapter, $moduleId): void {
            $chapter->delete();
            $remaining = Chapter::where('module_id', $moduleId)->orderBy('order_index')->get();
            foreach ($remaining as $idx => $ch) {
                $desired = $idx + 1;
                if ($ch->order_index !== $desired) {
                    $ch->update(['order_index' => $desired]);
                }
            }
        });
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            Auth::user(),
            'chapter.deleted',
            "Menghapus bab materi \"{$title}\".",
            'Chapter',
            $chapterId
        );

        return back()->with('status', 'Bab materi berhasil dihapus.');
    }

    public function storeQuestion(Request $request, Module $module)
    {
        $this->authorizeModuleOwnership($module);

        $data = $request->validate([
            'question_text' => ['required', 'string'],
            'option_a' => ['required', 'string'],
            'option_b' => ['required', 'string'],
            'option_c' => ['required', 'string'],
            'option_d' => ['required', 'string'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'misconception_tag' => ['required', 'string', 'max:60'],
            'misconception_title' => ['required', 'string', 'max:180'],
            'scientific_explanation' => ['required', 'string'],
        ]);

        $options = [];
        foreach (['A' => $data['option_a'], 'B' => $data['option_b'], 'C' => $data['option_c'], 'D' => $data['option_d']] as $key => $text) {
            $isCorrect = $key === $data['correct_option'];
            $options[] = [
                'key' => $key,
                'text' => $text,
                'misconception_tag' => $isCorrect ? null : strtoupper(Str::slug($data['misconception_tag'], '_')),
                'misconception_title' => $isCorrect ? null : $data['misconception_title'],
            ];
        }

        $question = DiagnosticQuestion::create([
            'module_id' => $module->id,
            'order_index' => (int) $module->diagnosticQuestions()->max('order_index') + 1,
            'question_text' => $data['question_text'],
            'options_json' => $options,
            'correct_option' => $data['correct_option'],
            'scientific_explanation' => $data['scientific_explanation'],
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'question.created',
            "Menambahkan soal diagnostik CBM baru pada modul {$module->code}.",
            'DiagnosticQuestion',
            $question->id
        );

        return back()->with('status', 'Soal diagnostik CBM beserta tag miskonsepsi berhasil disimpan.');
    }

    public function updateQuestion(Request $request, DiagnosticQuestion $question)
    {
        $question->load('module');
        $this->authorizeModuleOwnership($question->module);

        $data = $request->validate([
            'question_text' => ['required', 'string'],
            'option_a' => ['required', 'string'],
            'option_b' => ['required', 'string'],
            'option_c' => ['required', 'string'],
            'option_d' => ['required', 'string'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'misconception_tag' => ['nullable', 'string', 'max:60'],
            'misconception_title' => ['nullable', 'string', 'max:180'],
            'option_tags' => ['nullable', 'array'],
            'option_tags.*' => ['nullable', 'string', 'max:60'],
            'option_titles' => ['nullable', 'array'],
            'option_titles.*' => ['nullable', 'string', 'max:180'],
            'scientific_explanation' => ['required', 'string'],
        ]);

        $existingByKey = collect($question->options_json ?? [])->keyBy('key');
        $fallbackTag = trim((string) ($data['misconception_tag'] ?? 'CONCEPT_REVIEW'));
        $fallbackTitle = trim((string) ($data['misconception_title'] ?? 'Perlu ditinjau ulang di simulasi'));

        $options = [];
        foreach (['A' => $data['option_a'], 'B' => $data['option_b'], 'C' => $data['option_c'], 'D' => $data['option_d']] as $key => $text) {
            $isCorrect = $key === $data['correct_option'];
            $prev = $existingByKey->get($key, []);
            $rawTag = trim((string) ($data['option_tags'][$key] ?? ''));
            $rawTitle = trim((string) ($data['option_titles'][$key] ?? ''));

            if ($isCorrect) {
                $optTag = null;
                $optTitle = null;
            } else {
                $chosenTag = $rawTag !== '' ? $rawTag : ($prev['misconception_tag'] ?? $fallbackTag);
                $chosenTitle = $rawTitle !== '' ? $rawTitle : ($prev['misconception_title'] ?? $fallbackTitle);
                $optTag = strtoupper(Str::slug($chosenTag ?: 'CONCEPT_REVIEW', '_'));
                $optTitle = $chosenTitle ?: 'Perlu ditinjau ulang di simulasi';
            }

            $options[] = [
                'key' => $key,
                'text' => $text,
                'misconception_tag' => $optTag,
                'misconception_title' => $optTitle,
            ];
        }

        $question->update([
            'question_text' => $data['question_text'],
            'options_json' => $options,
            'correct_option' => $data['correct_option'],
            'scientific_explanation' => $data['scientific_explanation'],
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'question.updated',
            "Memperbarui soal diagnostik CBM #{$question->id} pada modul {$question->module->code}.",
            'DiagnosticQuestion',
            $question->id
        );

        return back()->with('status', 'Soal diagnostik CBM berhasil diperbarui.');
    }

    public function deleteQuestion(DiagnosticQuestion $question)
    {
        $question->load('module');
        $this->authorizeModuleOwnership($question->module);
        $qid = $question->id;
        $code = $question->module->code;
        $question->delete();

        NyakolaSystemService::logActivity(
            Auth::user(),
            'question.deleted',
            "Menghapus soal diagnostik CBM #{$qid} dari modul {$code}.",
            'DiagnosticQuestion',
            $qid
        );

        return back()->with('status', 'Soal diagnostik berhasil dihapus.');
    }

}
