<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\Chapter;
use App\Models\DiagnosticQuestion;
use App\Models\Discussion;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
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
        $allVisibleModules = Module::withCount(['chapters', 'diagnosticQuestions', 'allDiscussions'])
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

        $students = User::where('role', 'student')
            ->with(['moduleProgress.module'])
            ->get();

        // Strictly filter CBM analytics to students so mentor/admin previews never pollute class data
        $attempts = UserQuestionAttempt::with(['module', 'user'])
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->get();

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

        [$examByModule, $trickyItems, $assessQuadrants] = $this->assessmentInsights();
        foreach ($assessQuadrants as $q => $n) {
            $quadrants[$q] = ($quadrants[$q] ?? 0) + $n;
        }

        $discussionQuery = Discussion::with(['user', 'module'])->latest();
        if (! $user->isAdmin()) {
            $ownedIds = Module::where('author_id', $user->id)->pluck('id');
            $discussionQuery->whereIn('module_id', $ownedIds);
        }
        $discussions = $discussionQuery->take(8)->get();

        return view('mentor.dashboard', compact(
            'user',
            'myModules',
            'roadmapModules',
            'students',
            'quadrants',
            'misconceptionHeatmap',
            'examByModule',
            'trickyItems',
            'discussions'
        ));
    }

    /**
     * Ringkasan Ujian Ketuntasan per modul dan soal yang paling sering membuat siswa yakin tapi keliru.
     * Hanya data siswa; pratinjau staf tidak ikut.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection, 2: array<string,int>}
     */
    private function assessmentInsights(): array
    {
        $attempts = AssessmentAttempt::with('module:id,code,title,slug')
            ->where('status', 'submitted')
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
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

    public function storeModule(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'min:6', 'max:160'],
            'subtitle' => ['required', 'string', 'max:220'],
            'category' => ['required', 'string', 'max:80'],
            'engine_type' => ['required', 'in:interactive_diagram,solar_pv_3d,battery_ess_3d'],
            'mystery_hook' => ['required', 'string', 'min:12'],
            'summary' => ['required', 'string', 'min:15'],
            'var1_key' => ['nullable', 'alpha_dash', 'max:16'],
            'var1_label' => ['nullable', 'string', 'max:80'],
            'var1_unit' => ['nullable', 'string', 'max:20'],
            'var2_key' => ['nullable', 'alpha_dash', 'max:16'],
            'var2_label' => ['nullable', 'string', 'max:80'],
            'var2_unit' => ['nullable', 'string', 'max:20'],
            'output_label' => ['nullable', 'string', 'max:80'],
            'output_unit' => ['nullable', 'string', 'max:20'],
            'output_formula' => ['nullable', 'string', 'max:140'],
            'mission_title' => ['nullable', 'string', 'max:140'],
            'mission_target' => ['nullable', 'numeric'],
        ]);

        $slug = Str::slug($data['title']) . '-' . strtolower(Str::random(4));
        $v1 = $data['var1_key'] ?: 'Q';
        $v2 = $data['var2_key'] ?: 'H';
        $rawFormula = trim((string) ($data['output_formula'] ?? ''));
        $formula = $rawFormula !== '' ? $rawFormula : "9.81 * {$v1} * {$v2} * 0.75";

        if (! preg_match('/^[0-9A-Za-z_+\-*\/().\s^]+$/', $formula)) {
            return back()->withInput()->withErrors([
                'output_formula' => 'Rumus hanya boleh berisi angka, variabel, dan operator matematika (+ - * / ^).',
            ]);
        }

        if ($data['engine_type'] === 'solar_pv_3d') {
            $targetVal = (float) ($data['mission_target'] ?: 265);
            $simConfig = [
                'nominal_wp' => 320,
                'temp_coeff' => 0.0042,
                'mission' => [
                    'title' => $data['mission_title'] ?: 'Misi Optimasi Panel Surya',
                    'description' => "Atur kemiringan panel, waktu matahari, dan suhu sel agar daya mencapai minimal {$targetVal} Watt.",
                    'target_label' => "Daya Output minimal {$targetVal} Watt",
                    'target_value' => $targetVal,
                ],
                'formula' => 'P_out = V_mp * I_mp = P_stc * (G / 1000) * cos(dTheta) * [1 - 0.0042 * (T_cell - 25)]',
                'prompt_chips' => [
                    'Jelaskan konsep utama modul ini dengan analogi keseharian di Indonesia.',
                    'Variabel mana pada simulasiku saat ini yang paling kuat meningkatkan daya keluaran?',
                ],
            ];
        } elseif ($data['engine_type'] === 'battery_ess_3d') {
            $targetVal = min(95, max(20, (float) ($data['mission_target'] ?: 75)));
            $simConfig = [
                'battery_ah' => 100,
                'system_voltage' => 12.8,
                'mission' => [
                    'title' => $data['mission_title'] ?: 'Misi Ketahanan Sistem Baterai',
                    'description' => "Gunakan kontroler MPPT dan jaga kapasitas baterai minimal {$targetVal}% tanpa risiko blackout.",
                    'target_label' => "Mode MPPT dengan SoC minimal {$targetVal}%",
                    'target_value' => $targetVal,
                ],
                'formula' => 'SoC(t) = SoC(0) + [((I_charge - I_load) * dt) / C_nominal] * 100%',
                'prompt_chips' => [
                    'Mengapa MPPT lebih efisien dibanding PWM pada tegangan panel tinggi?',
                    'Bagaimana menjaga umur siklus baterai pada sistem mikrogrid desa?',
                ],
            ];
        } else {
            $simConfig = [
                'inputs' => [
                    ['key' => $v1, 'label' => $data['var1_label'] ?: 'Variabel Input 1', 'unit' => $data['var1_unit'] ?: 'unit', 'min' => 5, 'max' => 200, 'step' => 5, 'default' => 60],
                    ['key' => $v2, 'label' => $data['var2_label'] ?: 'Variabel Input 2', 'unit' => $data['var2_unit'] ?: 'unit', 'min' => 2, 'max' => 50, 'step' => 1, 'default' => 15],
                ],
                'outputs' => [
                    ['key' => 'OUT', 'label' => $data['output_label'] ?: 'Keluaran Sistem', 'unit' => $data['output_unit'] ?: 'Watt', 'formula' => $formula],
                ],
                'hotspots' => [
                    ['x' => 22, 'y' => 32, 'title' => 'Tahap Masukan Energi', 'desc' => 'Sumber energi awal masuk ke dalam sistem konversi.'],
                    ['x' => 52, 'y' => 54, 'title' => 'Unit Konversi Utama', 'desc' => 'Mengubah besaran fisik masukan sesuai persamaan rekayasa modul.'],
                    ['x' => 78, 'y' => 70, 'title' => 'Keluaran ke Beban Desa', 'desc' => 'Menyalurkan energi bersih siap pakai menuju kebutuhan masyarakat.'],
                ],
                'mission' => [
                    'title' => $data['mission_title'] ?: 'Misi Eksperimen Lapangan',
                    'description' => 'Sesuaikan kombinasi variabel pada meja kendali hingga mencapai target keluaran minimal.',
                    'target_output' => 'OUT',
                    'target_value' => (float) ($data['mission_target'] ?: 5000),
                ],
                'prompt_chips' => [
                    'Jelaskan konsep utama modul ini dengan analogi keseharian di Indonesia.',
                    'Variabel mana pada simulasiku saat ini yang paling kuat meningkatkan hasil keluaran?',
                ],
            ];
        }

        $module = DB::transaction(function () use ($user, $data, $slug, $simConfig) {
            $module = Module::create([
                'author_id' => $user->id,
                'slug' => $slug,
                'code' => strtoupper($data['code']),
                'title' => $data['title'],
                'subtitle' => $data['subtitle'],
                'category' => $data['category'],
                'order_index' => (int) Module::max('order_index') + 1,
                'status' => $user->isAdmin() ? 'published' : 'pending_review',
                'engine_type' => $data['engine_type'],
                'mystery_hook' => $data['mystery_hook'],
                'summary' => $data['summary'],
                'video_mentor_name' => $user->name . ' — Pengantar Modul',
                'simulation_config_json' => $simConfig,
            ]);

            Chapter::create([
                'module_id' => $module->id,
                'order_index' => 1,
                'badge_label' => 'Bab 01 • Pengantar Kasus',
                'title' => 'Memahami Fenomena Dasar ' . $module->title,
                'reading_minutes' => 4,
                'body_narrative' => $module->summary . "\n\nKasus lapangan yang akan kita bedah bersama: " . $module->mystery_hook,
                'key_takeaway' => 'Lengkapi bab dan contoh hitungan tambahan melalui Studio Kelola Modul.',
            ]);

            return $module;
        });

        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            $user,
            'module.created',
            "{$user->name} mengajukan modul baru {$module->code} ({$module->title}) dengan status {$module->status}.",
            'Module',
            $module->id
        );

        $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
            . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">KURASI KURIKULUM NYAKOLA</p>'
            . '<h2 style="margin:0 0 10px;">Modul ' . e($module->code) . ' Berhasil Diajukan</h2>'
            . '<p style="line-height:1.6;">Terima kasih, <strong>' . e($user->name) . '</strong>. Modul <strong>' . e($module->title) . '</strong> telah masuk ke antrean tinjauan Administrator untuk diterbitkan.</p>'
            . '</div>';

        NyakolaSystemService::sendAndLogEmail($user, 'module_approval', "[NYAKOLA] Pengajuan Modul {$module->code} Diterima", $html);

        return redirect()->route('mentor.modules.manage', $module->id)
            ->with('status', "Modul {$module->code} berhasil dibuat! Silakan lengkapi bab materi dan soal diagnostiknya.");
    }

    protected function authorizeModuleOwnership(Module $module): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && $module->author_id !== $user->id)) {
            abort(403, 'Anda hanya dapat mengelola modul yang Anda susun sendiri.');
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

        $callback = function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Pelajar', 'Institusi', 'Modul', 'Fase', 'Benar', 'Keyakinan', 'Kuadran CBM', 'Tag Miskonsepsi', 'Catatan']);

            $cursor = UserQuestionAttempt::with(['user', 'module'])
                ->whereHas('user', fn ($q) => $q->where('role', 'student'))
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

    public function verifyDiscussion(Discussion $discussion)
    {
        $discussion->load(['module', 'user']);
        if (! $discussion->module) {
            abort(404);
        }
        $this->authorizeModuleOwnership($discussion->module);

        /** @var User $user */
        $user = Auth::user();
        $newState = ! $discussion->is_mentor_verified;
        $discussion->update(['is_mentor_verified' => $newState]);

        NyakolaSystemService::logActivity(
            $user,
            'discussion.verified',
            "{$user->name} mengubah status verifikasi ilmiah diskusi #{$discussion->id}.",
            'Discussion',
            $discussion->id
        );

        if ($newState && $discussion->user && $discussion->user->id !== $user->id) {
            $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
                . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">VERIFIKASI ILMIAH MENTOR NYAKOLA</p>'
                . '<h2 style="margin:0 0 10px;">Argumenmu Terverifikasi Ilmiah</h2>'
                . '<p style="line-height:1.6;"><strong>' . e($user->name) . '</strong> menyematkan lencana Terverifikasi Ilmiah pada tanggapanmu di Ruang Karsa. Terus latih nalar kritismu!</p>'
                . '</div>';

            NyakolaSystemService::sendAndLogEmail($discussion->user, 'mentor_reply', '[NYAKOLA] Tanggapanmu Mendapat Verifikasi Ilmiah Mentor', $html);
        }

        return back()->with('status', 'Status verifikasi ilmiah diskusi berhasil diperbarui.');
    }
}
