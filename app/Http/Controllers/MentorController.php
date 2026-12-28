<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\DiagnosticQuestion;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\ClassInsights;
use App\Services\NyakolaSystemService;
use App\Support\StaffLabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MentorController extends Controller
{
    public function dashboard(Request $request, ClassInsights $insights)
    {
        /** @var User $user */
        $user = Auth::user();

        // Hanya modul yang disusun akun ini, juga untuk admin. Modul lain dibuka lewat Katalog atau Panel admin.
        $myModules = Module::withCount('chapters')
            ->where('author_id', $user->id)
            ->orderByRaw("CASE status WHEN 'draft' THEN 0 WHEN 'pending_review' THEN 1 WHEN 'published' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->get();
        $scope = $this->insightScope($request, $user);

        // Nama siswa hanya tampil untuk modul yang ia susun (Kebijakan privasi); admin melihat semua modul.
        $recentProgress = UserModuleProgress::with(['user:id,name', 'module:id,code'])
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('module_id', $myModules->pluck('id')))
            ->latest('updated_at')
            ->take(12)
            ->get();

        // Pertanyaan Balai Karsa yang belum diperiksa mentor, dari yang paling lama menunggu.
        $threadsToCheck = ForumThread::with(['user:id,name', 'module:id,code'])
            ->needsMentorCheck()
            ->withAnswerStatus()
            ->oldest()
            ->take(6)
            ->get();

        return view('mentor.dashboard', [
            'user' => $user,
            'myModules' => $myModules,
            'recentProgress' => $recentProgress,
            'insights' => $insights->forAuthor($scope === 'saya' ? $user->id : null)->summary(),
            'scope' => $scope,
            'threadsToCheck' => $threadsToCheck,
            'threadsToCheckCount' => ForumThread::needsMentorCheck()->count(),
        ]);
    }

    /**
     * Cakupan angka kelas: "saya" atau "semua". Tanpa pilihan, mentor yang sudah punya modul terbit melihat modulnya sendiri.
     */
    private function insightScope(Request $request, User $user): string
    {
        $asked = $request->query('cakupan');

        return in_array($asked, ['saya', 'semua'], true) ? $asked
            : (Module::where('author_id', $user->id)->where('status', 'published')->exists() ? 'saya' : 'semua');
    }

    /** Pengelompok internal dari kalimat miskonsepsi; tidak pernah ditampilkan ke layar. */
    private function misconceptionTag(string $title): string
    {
        return substr(strtoupper(Str::slug($title, '_')), 0, 60) ?: 'CONCEPT_REVIEW';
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

    /** Baris CSV sama persis dengan jawaban yang dihitung di kartu Ruang mentor (ClassInsights). */
    public function exportCbmCsv(Request $request, ClassInsights $insights)
    {
        /** @var User $user */
        $user = Auth::user();
        $scope = $this->insightScope($request, $user);
        $insights = $insights->forAuthor($scope === 'saya' ? $user->id : null);

        $callback = function () use ($insights, $user): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $cells) => fputcsv($out, $cells, ',', '"', '');
            $put(['Tanggal', 'Pelajar', 'Institusi', 'Modul', 'Sumber', 'Benar', 'Seberapa yakin', 'Hasil', 'Konsep', 'Catatan']);

            $confidence = ['low' => 'Masih ragu', 'medium' => 'Cukup yakin', 'high' => 'Sangat yakin'];
            $quadrant = ['mastery' => 'Benar dan yakin', 'lucky_guess' => 'Benar tapi ragu', 'knowledge_gap' => 'Salah dan ragu', 'critical_misconception' => 'Yakin tapi keliru'];
            foreach ($insights->rows() as $row) {
                $named = $user->isAdmin() || $row['module']->author_id === $user->id;
                $put([
                    $row['at']?->format('Y-m-d H:i') ?? '-',
                    $named ? $this->sanitizeCsvCell($row['user']->name) : $this->pseudonym($row['user']->id),
                    $named ? $this->sanitizeCsvCell($row['user']->institution) : '-',
                    $this->sanitizeCsvCell($row['module']->code),
                    $row['phase'],
                    $row['correct'] ? 'Ya' : 'Tidak',
                    $confidence[$row['confidence']] ?? $row['confidence'],
                    $quadrant[$row['quadrant']] ?? $row['quadrant'],
                    $this->sanitizeCsvCell(StaffLabel::concept($row['tag'])),
                    $this->sanitizeCsvCell($row['title']),
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="nyakola-rekap-jawaban-'.($scope === 'saya' ? 'modul-saya' : 'semua-modul').'-'.now()->format('Ymd').'.csv"',
        ]);
    }

    /** Kode tetap per siswa, supaya jawabannya bisa dikelompokkan tanpa membuka identitasnya. */
    private function pseudonym(int $userId): string
    {
        return 'Siswa '.strtoupper(substr(hash_hmac('sha256', 'siswa:'.$userId, (string) config('app.key')), 0, 8));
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
            'misconception_title' => ['required', 'string', 'max:180'],
            'scientific_explanation' => ['required', 'string'],
        ]);

        $tag = $this->misconceptionTag($data['misconception_title']);
        $options = [];
        foreach (['A' => $data['option_a'], 'B' => $data['option_b'], 'C' => $data['option_c'], 'D' => $data['option_d']] as $key => $text) {
            $isCorrect = $key === $data['correct_option'];
            $options[] = [
                'key' => $key,
                'text' => $text,
                'misconception_tag' => $isCorrect ? null : $tag,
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
            "Menambahkan soal baru pada modul {$module->code}.",
            'DiagnosticQuestion',
            $question->id
        );

        return back()->with('status', 'Soal beserta miskonsepsinya tersimpan.');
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
            'option_titles' => ['nullable', 'array'],
            'option_titles.*' => ['nullable', 'string', 'max:180'],
            'scientific_explanation' => ['required', 'string'],
        ]);

        $existingByKey = collect($question->options_json ?? [])->keyBy('key');

        $options = [];
        foreach (['A' => $data['option_a'], 'B' => $data['option_b'], 'C' => $data['option_c'], 'D' => $data['option_d']] as $key => $text) {
            $isCorrect = $key === $data['correct_option'];
            $prev = $existingByKey->get($key, []);
            $rawTitle = trim((string) ($data['option_titles'][$key] ?? ''));

            if ($isCorrect) {
                $optTag = null;
                $optTitle = null;
            } else {
                $optTitle = $rawTitle ?: (($prev['misconception_title'] ?? null) ?: 'Perlu ditinjau ulang di studio');
                // Tag lama dipertahankan supaya jawaban siswa sebelum suntingan ini tetap sekelompok.
                $optTag = ($prev['misconception_tag'] ?? null) ?: $this->misconceptionTag($optTitle);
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
            "Memperbarui soal #{$question->id} pada modul {$question->module->code}.",
            'DiagnosticQuestion',
            $question->id
        );

        return back()->with('status', 'Soal berhasil diperbarui.');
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
            "Menghapus soal #{$qid} dari modul {$code}.",
            'DiagnosticQuestion',
            $qid
        );

        return back()->with('status', 'Soal berhasil dihapus.');
    }

}
