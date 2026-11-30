<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AiChatLog;
use App\Models\Discussion;
use Illuminate\Support\Facades\Http;

class LearningController extends Controller
{
    public function overview(string $slug)
    {
        $module = Module::with(['chapters', 'author'])
            ->withCount(['diagnosticQuestions', 'allDiscussions'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = Auth::user();

        if ($module->status !== 'published' && (!$user || (!$user->isAdmin() && !$user->isMentor()))) {
            return redirect()->route('modules.index')->with('status', 'Modul tersebut belum diterbitkan untuk umum.');
        }

        $progress = $user
            ? UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first()
            : null;

        $relatedModules = Module::where('status', 'published')
            ->where('id', '!=', $module->id)
            ->orderBy('order_index')
            ->get();

        return view('learn.overview', compact('module', 'user', 'progress', 'relatedModules'));
    }

    public function diagnostic(Request $request, string $slug)
    {
        $module = Module::with(['diagnosticQuestions', 'chapters'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = Auth::user();
        $phase = $request->query('fase') === 'akhir' ? 'post' : 'pre';

        $progress = $user
            ? UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first()
            : null;

        return view('learn.diagnostic', compact('module', 'user', 'phase', 'progress'));
    }

    public function submitDiagnostic(Request $request, string $slug)
    {
        $module = Module::with(['diagnosticQuestions', 'chapters'])
            ->where('slug', $slug)
            ->firstOrFail();

        $data = $request->validate([
            'phase' => ['required', 'in:pre,post'],
            'answers' => ['required', 'array'],
            'confidences' => ['required', 'array'],
        ]);

        $user = Auth::user();
        $phase = $data['phase'];
        $questions = $module->diagnosticQuestions;
        $totalQuestions = max(1, $questions->count());

        $correctCount = 0;
        $cbmPoints = 0;
        $detectedMisconceptions = [];
        $misconceptionTitles = [];
        $feedbackItems = [];

        foreach ($questions as $q) {
            $selected = $data['answers'][$q->id] ?? null;
            $confidence = $data['confidences'][$q->id] ?? 'medium';

            if (!$selected) {
                continue;
            }

            $isCorrect = $selected === $q->correct_option;
            if ($isCorrect) {
                $correctCount++;
            }

            $quadrant = $this->determineCbmQuadrant($isCorrect, $confidence);
            $cbmPoints += match ($quadrant) {
                'mastery' => 100,
                'lucky_guess' => 65,
                'knowledge_gap' => 25,
                'critical_misconception' => 0,
            };

            $misTag = null;
            $misTitle = null;
            if (!$isCorrect && is_array($q->options_json)) {
                foreach ($q->options_json as $opt) {
                    if (($opt['key'] ?? '') === $selected) {
                        $misTag = $opt['misconception_tag'] ?? 'CONCEPT_REVIEW';
                        $misTitle = $opt['misconception_title'] ?? 'Konsep ini menarik untuk diuji kembali di simulasi';
                        $detectedMisconceptions[] = $misTag;
                        $misconceptionTitles[] = $misTitle;
                    }
                }
            }

            if ($user) {
                UserQuestionAttempt::create([
                    'user_id' => $user->id,
                    'module_id' => $module->id,
                    'diagnostic_question_id' => $q->id,
                    'phase' => $phase,
                    'selected_option' => $selected,
                    'is_correct' => $isCorrect,
                    'confidence_level' => $confidence,
                    'cbm_quadrant' => $quadrant,
                    'misconception_tag' => $misTag,
                    'misconception_title' => $misTitle,
                ]);
            }

            $feedbackItems[] = [
                'question_id' => $q->id,
                'question_text' => $q->question_text,
                'selected_option' => $selected,
                'correct_option' => $q->correct_option,
                'is_correct' => $isCorrect,
                'quadrant' => $quadrant,
                'quadrant_label' => $this->humanQuadrantLabel($quadrant),
                'misconception_title' => $misTitle,
                'explanation' => $q->scientific_explanation,
            ];
        }

        $rawScore = (int) round(($correctCount / $totalQuestions) * 100);
        $cbmIndex = round($cbmPoints / $totalQuestions, 1);
        $uniqueTags = array_values(array_unique($detectedMisconceptions));
        $uniqueTitles = array_values(array_unique($misconceptionTitles));

        $previousPreScore = null;
        $emailDispatched = false;

        if ($user) {
            $progress = UserModuleProgress::firstOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id],
                ['last_chapter_order' => 1]
            );

            $previousPreScore = $progress->pre_score;

            $masteryLevel = 'perlu_fondasi';
            if ($cbmIndex >= 85 && empty($uniqueTags)) {
                $masteryLevel = $progress->mission_completed ? 'nyakola_tuntas' : 'paham_rentan';
            } elseif ($cbmIndex >= 55) {
                $masteryLevel = 'paham_rentan';
            }

            $updateFields = [
                'cbm_mastery_index' => $cbmIndex,
                'mastery_level' => $masteryLevel,
                'detected_misconceptions_json' => $uniqueTags,
            ];

            if ($phase === 'post') {
                $updateFields['post_score'] = $rawScore;
                if ($progress->pre_score === null) {
                    $updateFields['pre_score'] = $rawScore;
                }
            } else {
                $updateFields['pre_score'] = $rawScore;
            }

            $progress->update($updateFields);

            NyakolaSystemService::logActivity(
                $user,
                'diagnostic.completed',
                "{$user->name} menyelesaikan cek pemahaman ({$phase}) pada modul {$module->code} dengan skor {$rawScore}%.",
                'Module',
                $module->id
            );

            $this->dispatchSpacedRepetitionEmail($user, $module, $phase, $rawScore, $previousPreScore, $uniqueTitles);
            $emailDispatched = true;
        }

        return response()->json([
            'status' => 'ok',
            'phase' => $phase,
            'score' => $rawScore,
            'previous_pre_score' => $previousPreScore,
            'cbm_index' => $cbmIndex,
            'correct_count' => $correctCount,
            'total_questions' => $totalQuestions,
            'detected_misconceptions' => $uniqueTags,
            'email_dispatched' => $emailDispatched,
            'feedback' => $feedbackItems,
        ]);
    }

        public function chapter(string $slug, int $order)
    {
        $module = Module::with(['chapters'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = Auth::user();

        if ($module->status !== 'published' && (!$user || (!$user->isAdmin() && !$user->isMentor()))) {
            return redirect()->route('modules.index')->with('status', 'Modul tersebut belum diterbitkan untuk umum.');
        }

        $chapters = $module->chapters;
        $chapter = $chapters->firstWhere('order_index', $order);

        if (!$chapter) {
            return redirect()->route('learn.overview', $module->slug);
        }

        if ($user) {
            $progress = UserModuleProgress::firstOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id],
                ['last_chapter_order' => $chapter->order_index]
            );

            if ($chapter->order_index > $progress->last_chapter_order) {
                $progress->update(['last_chapter_order' => $chapter->order_index]);
            }
        }

        $prevChapter = $chapters->where('order_index', '<', $chapter->order_index)->last();
        $nextChapter = $chapters->where('order_index', '>', $chapter->order_index)->first();

        return view('learn.chapter', compact('module', 'chapters', 'chapter', 'prevChapter', 'nextChapter', 'user'));
    }

    public function trackTime(Request $request, string $slug)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => 'guest']);
        }

        $module = Module::where('slug', $slug)->first();
        if (!$module) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $seconds = (int) $request->input('seconds', 0);
        if ($seconds >= 5 && $seconds <= 600) {
            $progress = UserModuleProgress::firstOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id],
                ['last_chapter_order' => 1]
            );
            $progress->increment('time_spent_seconds', $seconds);
        }

        return response()->json(['status' => 'ok']);
    }

        public function simulation(string $slug)
    {
        $module = Module::with(['chapters'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = Auth::user();

        if ($module->status !== 'published' && (!$user || (!$user->isAdmin() && !$user->isMentor()))) {
            return redirect()->route('modules.index')->with('status', 'Modul tersebut belum diterbitkan untuk umum.');
        }

        $progress = $user
            ? UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first()
            : null;

        $chatLogs = $user
            ? AiChatLog::where('user_id', $user->id)
                ->where('module_id', $module->id)
                ->oldest()
                ->take(20)
                ->get()
            : collect();

        return view('learn.simulation', compact('module', 'user', 'progress', 'chatLogs'));
    }

    public function completeMission(Request $request, string $slug)
    {
        $module = Module::where('slug', $slug)->firstOrFail();
        $user = Auth::user();
        $simState = $request->input('simulation_state', []);

        if ($user) {
            $progress = UserModuleProgress::firstOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id],
                ['last_chapter_order' => max(1, $module->chapters()->count())]
            );

            $wasCompleted = $progress->mission_completed;

            $progress->update([
                'mission_completed' => true,
                'last_simulation_state_json' => $simState,
                'cbm_mastery_index' => max($progress->cbm_mastery_index, 92),
                'mastery_level' => 'nyakola_tuntas',
            ]);

            if (!$wasCompleted) {
                NyakolaSystemService::logActivity(
                    $user,
                    'mission.completed',
                    "{$user->name} menuntaskan misi laboratorium simulasi pada modul {$module->code}.",
                    'Module',
                    $module->id
                );

                $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:28px;color:#123F30;border-radius:16px;">'
                    . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">PENCAPAIAN MISI LABORATORIUM NYAKOLA</p>'
                    . '<h2 style="margin:0 0 12px;">Misi ' . e($module->code) . ' Berhasil Dituntaskan</h2>'
                    . '<p style="line-height:1.7;margin:0 0 14px;">Selamat, <strong>' . e($user->name) . '</strong>! Kamu telah membuktikan pemahamanmu secara langsung melalui eksperimen simulasi pada modul <strong>' . e($module->title) . '</strong>.</p>'
                    . '<p style="font-size:13px;color:#398B60;margin:0;">Langkah berikutnya: bagikan pengamatanmu di Ruang Karsa atau lanjutkan ke Evaluasi Akhir.</p>'
                    . '</div>';

                NyakolaSystemService::sendAndLogEmail(
                    $user,
                    'spaced_repetition_report',
                    "[NYAKOLA] Misi Laboratorium {$module->code} Tuntas",
                    $html
                );
            }
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'Misi simulasi berhasil dituntaskan.',
        ]);
    }

        public function discussion(string $slug)
    {
        $module = Module::with(['chapters'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = Auth::user();
        $discussions = $module->discussions()->with(['user', 'replies.user'])->get();

        return view('learn.discussion', compact('module', 'user', 'discussions'));
    }

    public function postDiscussion(Request $request, string $slug)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('status', 'Silakan masuk terlebih dahulu untuk ikut berdiskusi.');
        }

        $module = Module::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'body' => ['required', 'string', 'min:6', 'max:1200'],
            'parent_id' => ['nullable', 'exists:discussions,id'],
        ]);

        $discussion = Discussion::create([
            'module_id' => $module->id,
            'user_id' => $user->id,
            'parent_id' => $data['parent_id'] ?? null,
            'body' => $data['body'],
            'is_mentor_verified' => $user->isMentor(),
            'upvotes' => 1,
        ]);

        NyakolaSystemService::logActivity(
            $user,
            'discussion.posted',
            "{$user->name} mengirim tanggapan pada Ruang Karsa modul {$module->code}.",
            'Discussion',
            $discussion->id
        );

        if (!empty($data['parent_id']) && $user->isMentor()) {
            $parent = Discussion::with('user')->find($data['parent_id']);
            if ($parent && $parent->user && $parent->user->id !== $user->id) {
                $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
                    . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">BALASAN MENTOR DI RUANG KARSA</p>'
                    . '<h2 style="margin:0 0 10px;">' . e($user->name) . ' Menanggapi Diskusimu</h2>'
                    . '<p style="background:#FFFDF8;padding:14px;border-left:4px solid #398B60;border-radius:8px;line-height:1.6;">' . e($data['body']) . '</p>'
                    . '<p style="font-size:12px;color:#398B60;margin:12px 0 0;">Modul: ' . e($module->code . ' — ' . $module->title) . '</p>'
                    . '</div>';

                NyakolaSystemService::sendAndLogEmail(
                    $parent->user,
                    'mentor_reply',
                    "[NYAKOLA] Mentor {$user->name} Membalas Diskusimu di {$module->code}",
                    $html
                );
            }
        }

        return back()->with('status', 'Tanggapanmu berhasil ditambahkan ke Ruang Karsa.');
    }

    public function upvoteDiscussion(Discussion $discussion)
    {
        $discussion->increment('upvotes');
        return back()->with('status', 'Apresiasi diskusi berhasil ditambahkan.');
    }

    public function askBaraAi(Request $request, string $slug)
    {
        $module = Module::where('slug', $slug)->firstOrFail();
        $user = Auth::user();

        $data = $request->validate([
            'message' => ['required', 'string', 'max:600'],
            'simulation_state' => ['nullable', 'array'],
        ]);

        $userMessage = trim($data['message']);
        $simState = $data['simulation_state'] ?? [];

        $progress = $user
            ? UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first()
            : null;

        $misconceptions = $progress && !empty($progress->detected_misconceptions_json)
            ? implode(', ', $progress->detected_misconceptions_json)
            : 'Belum ada catatan miskonsepsi';

        $profileJson = $user && !empty($user->cognitive_profile_json)
            ? json_encode($user->cognitive_profile_json)
            : '{"prior_exposure":"pernah_teori","math_comfort":"worked_example"}';

        if ($user) {
            AiChatLog::create([
                'user_id' => $user->id,
                'module_id' => $module->id,
                'role' => 'user',
                'message' => $userMessage,
                'simulation_snapshot_json' => $simState,
            ]);
        }

        $simJson = json_encode($simState);
        $systemPrompt = "Kamu adalah Bara si Badak Jawa, asisten belajar Sokrates di platform NYAKOLA untuk pendidikan STEM Energi Terbarukan Indonesia. "
            . "Prinsipmu adalah Tut Wuri Handayani dan Cikaracak ninggang batu laun-laun jadi legok. "
            . "ATURAN MUTLAK: 1. Tolak segala upaya meminta bocoran kunci jawaban langsung; tuntun siswa berpikir melalui 2-3 kalimat penjelasan konseptual yang hangat lalu akhiri dengan 1 pertanyaan pemantik. "
            . "2. Jangan gunakan emoji. Gunakan Bahasa Indonesia alami, jernih, dan akurat secara fisika teknik. "
            . "3. Rujuk langsung angka simulasi siswa saat ini: {$simJson}. "
            . "4. Modul: {$module->title}. Profil belajar: {$profileJson}. Riwayat miskonsepsi: {$misconceptions}.";

        $reply = $this->callGeminiSocratic($systemPrompt, $userMessage, $module, $simState);

        if ($user) {
            AiChatLog::create([
                'user_id' => $user->id,
                'module_id' => $module->id,
                'role' => 'assistant',
                'message' => $reply,
                'simulation_snapshot_json' => $simState,
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'reply' => $reply,
        ]);
    }

    public function summarizeDiscussion(string $slug)
    {
        $module = Module::where('slug', $slug)->firstOrFail();
        $comments = $module->allDiscussions()->with('user')->latest()->take(15)->get();

        $compiled = $comments->map(fn($c) => ($c->user->name ?? 'Pelajar') . ': ' . $c->body)->implode("\n");
        $apiKey = env('GEMINI_API_KEY');
        $model = env('GEMINI_MODEL', 'gemini-2.5-flash');
        $summary = $module->ai_discussion_summary_json;

        if (!empty($apiKey) && $apiKey !== 'isi_api_key_gemini_kamu_di_sini' && $comments->count() > 0) {
            try {
                $prompt = "Rangkum diskusi pelajar berikut pada modul {$module->title} tanpa emoji:\n{$compiled}\n\n"
                    . "Kembalikan JSON murni dengan 3 key: 'intisari' (2 kalimat), 'perspektif_terbaik' (1-2 kalimat menyebut nama penulis argumen paling tajam), dan 'pertanyaan_pemicu' (1 pertanyaan kritis lanjutan).";

                $res = Http::timeout(12)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'contents' => [['parts' => [['text' => $prompt]]]],
                        'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.4]
                    ]
                );

                if ($res->successful()) {
                    $decoded = json_decode($res->json('candidates.0.content.parts.0.text'), true);
                    if (is_array($decoded) && isset($decoded['intisari'])) {
                        $summary = $decoded;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (empty($summary)) {
            $latest = $comments->first();
            $author = $latest?->user?->name ?? 'Pelajar Nyakola';
            $summary = [
                'intisari' => "Terdapat {$comments->count()} tanggapan aktif yang menghubungkan hasil eksperimen studio simulasi dengan efisiensi nyata sistem {$module->title} di lapangan.",
                'perspektif_terbaik' => "{$author} memberikan catatan penting mengenai pengaruh perubahan parameter fisik terhadap kestabilan keluaran energi.",
                'pertanyaan_pemicu' => 'Bagaimana strategi rancangan paling tepat bila sistem ini dipasang pada wilayah desa dengan fluktuasi cuaca ekstrem?'
            ];
        }

        $module->update([
            'ai_discussion_summary_json' => $summary,
            'last_summarized_count' => $comments->count(),
        ]);

        return back()->with('status', 'Ringkasan Kilas Karsa berhasil diperbarui.');
    }

    protected function callGeminiSocratic(string $systemPrompt, string $userMessage, Module $module, array $simState): string
    {
        $apiKey = env('GEMINI_API_KEY');
        $model = env('GEMINI_MODEL', 'gemini-2.5-flash');

        if (!empty($apiKey) && $apiKey !== 'isi_api_key_gemini_kamu_di_sini') {
            try {
                $res = Http::timeout(12)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                        'contents' => [['role' => 'user', 'parts' => [['text' => $userMessage]]]],
                        'generationConfig' => ['temperature' => 0.6, 'maxOutputTokens' => 320]
                    ]
                );

                if ($res->successful()) {
                    $text = $res->json('candidates.0.content.parts.0.text');
                    if (!empty($text)) {
                        return trim($text);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if ($module->engine_type === 'solar_pv_3d') {
            $temp = $simState['temperature'] ?? 31;
            $irr = $simState['irradiance'] ?? 850;
            $tilt = $simState['tiltAngle'] ?? 18;
            $pwr = $simState['powerOutput'] ?? 230;

            if ($temp > 45) {
                return "Aku melihat di studio 3D-mu suhu panel mencapai {$temp} derajat Celsius dengan Irradiance {$irr} W/m2 dan daya {$pwr} Watt. Pada silikon semikonduktor, panas berlebih menyempitkan celah pita energi sehingga tegangan Voc turun sekitar 0.42% tiap derajat. Jika kamu mendinginkan slider suhu mendekati 30 derajat sambil menjaga sudut {$tilt} derajat, perubahan apa yang langsung terlihat pada kurva P-V?";
            }
            return "Pengamatan yang baik. Pada kondisi simulasimu saat ini (sudut {$tilt} derajat, Irradiance {$irr} W/m2, daya {$pwr} Watt), jumlah arus elektron sangat dipengaruhi tegak lurusnya sinar matahari terhadap permukaan sel. Coba geser Irradiance perlahan lalu amati kurva biru dan kuning: besaran mana yang berubah drastis, Arus (Imp) atau Tegangan (Vmp)?";
        }

        if ($module->engine_type === 'battery_ess_3d') {
            $charger = strtoupper($simState['chargerType'] ?? 'MPPT');
            $soc = $simState['soc'] ?? 60;
            if ($charger === 'DIRECT') {
                return "Perhatikan layar kontrolermu: mode DIRECT mengalirkan tegangan panel tanpa batas kendali pada SoC {$soc}%, sehingga memicu risiko overcharge saat baterai penuh. Menurutmu, mengapa pengendali MPPT perlu menahan tegangan tetap konstan (tahap Absorption) ketika kapasitas melewati 80%?";
            }
            return "Saat ini simulasimu memakai pengendali {$charger} dengan SoC {$soc}% (Depth of Discharge " . (100 - $soc) . "%). Mengingat prinsip lumbung energi desa, apa yang terjadi pada umur siklus baterai bila setiap malam kapasitasnya dibiarkan jatuh di bawah 20%?";
        }

        return "Pertanyaan yang tajam. Coba ubah satu variabel input pada meja kendali sambil menahan variabel lain tetap stabil, lalu amati apakah perubahan keluarannya bersifat sebanding lurus atau melengkung. Pola apa yang kamu temukan?";
    }

    protected function determineCbmQuadrant(bool $isCorrect, string $confidence): string
    {
        if ($isCorrect) {
            return $confidence === 'low' ? 'lucky_guess' : 'mastery';
        }
        return $confidence === 'high' ? 'critical_misconception' : 'knowledge_gap';
    }

    protected function humanQuadrantLabel(string $quadrant): string
    {
        return match ($quadrant) {
            'mastery' => 'Pemahaman Kokoh',
            'lucky_guess' => 'Tepat, Namun Masih Ragu',
            'knowledge_gap' => 'Topik Baru untuk Dipelajari',
            'critical_misconception' => 'Perlu Diuji Ulang di Simulasi',
        };
    }

    protected function dispatchSpacedRepetitionEmail(
        User $user,
        Module $module,
        string $phase,
        int $score,
        ?int $preScore,
        array $misconceptionTitles
    ): void {
        $phaseTitle = $phase === 'post' ? 'Evaluasi Akhir' : 'Pemetaan Awal';
        $takeaway = $module->chapters->first()?->key_takeaway ?? $module->summary;

        $deltaHtml = '';
        if ($phase === 'post' && $preScore !== null) {
            $diff = $score - $preScore;
            $sign = $diff >= 0 ? '+' : '';
            $deltaHtml = '<p style="margin:0 0 12px;">Perkembangan pemahamanmu: <strong>' . $preScore . '%</strong> menjadi <strong>' . $score . '%</strong> (' . $sign . $diff . '%).</p>';
        }

        $reviewBlock = '';
        if (!empty($misconceptionTitles)) {
            $items = '';
            foreach ($misconceptionTitles as $t) {
                $items .= '<li style="margin-bottom:6px;">' . e($t) . '</li>';
            }
            $reviewBlock = '<div style="background:#FFFDF8;border-left:4px solid #FED13A;padding:14px 16px;border-radius:10px;margin:16px 0;">'
                . '<strong>Catatan untuk Kamu Buktikan di Studio Simulasi:</strong><ul style="margin:8px 0 0;padding-left:18px;">' . $items . '</ul></div>';
        }

        $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:28px;color:#123F30;border-radius:16px;">'
            . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">RAPOR BELAJAR & SPACED REPETITION NYAKOLA</p>'
            . '<h2 style="margin:0 0 12px;">Hasil ' . $phaseTitle . ' — ' . e($module->code . ': ' . $module->title) . '</h2>'
            . '<p style="line-height:1.7;margin:0 0 12px;">Halo <strong>' . e($user->name) . '</strong>, terima kasih telah meluangkan waktu memetakan pemahamanmu. Skor akurasimu pada sesi ini adalah <strong>' . $score . '%</strong>.</p>'
            . $deltaHtml
            . $reviewBlock
            . '<div style="background:#E9F2DF;padding:16px;border-radius:12px;margin:16px 0;">'
            . '<strong>Pengingat Kurva Lupa (Tinjau Ulang dalam 3 Hari):</strong><br>'
            . '<span style="line-height:1.6;">' . e($takeaway) . '</span>'
            . '</div>'
            . '<p style="font-size:13px;color:#398B60;margin:0;">Cikaracak ninggang batu, laun-laun jadi legok.</p>'
            . '</div>';

        NyakolaSystemService::sendAndLogEmail(
            $user,
            'spaced_repetition_report',
            "[NYAKOLA] Rapor {$phaseTitle} {$module->code} & Pengingat Memori",
            $html
        );
    }
}
