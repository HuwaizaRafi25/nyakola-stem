<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\EmailLog;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\LearningJourney;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function index(LearningJourney $journey)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.show');
        }

        $step = $journey->nextStep($user);
        $week = $journey->week($user);
        $calibration = $journey->calibration($user);
        $progressMap = $journey->progressMap($user);

        // Peta kurikulum: semua modul yang sudah terpetakan ke kelas dan rumpun (terbit maupun sedang disusun).
        $curriculum = Module::whereIn('status', ['published', 'coming_soon'])
            ->whereNotNull('grade')
            ->orderBy('grade')->orderBy('code')
            ->get(['id', 'slug', 'code', 'title', 'grade', 'strand', 'status', 'delivery', 'topics_json']);

        $grades = $curriculum->groupBy('grade')->map(fn ($mods) => $mods->groupBy('strand'));

        $stepModule = $step['module'] ?? null;
        $stepProgress = $stepModule ? ($progressMap[$stepModule->id] ?? null) : null;

        // Konsep yang dijawab salah dengan sangat yakin pada percobaan terakhir tiap modul.
        $latestAttempts = AssessmentAttempt::with('module:id,slug,code,title')
            ->where('user_id', $user->id)->where('status', 'submitted')
            ->latest('submitted_at')->take(12)->get()
            ->unique('module_id');

        $criticalIds = $latestAttempts->flatMap(fn ($a) => collect($a->result_json['items'] ?? [])
            ->where('quadrant', 'critical_misconception')->pluck('id'))->take(4);
        $reviewItems = QuestionItem::with('module:id,slug,code,title')->whereIn('id', $criticalIds)->get();

        $stats = [
            'mastered' => $progressMap->filter(fn ($p) => $p->mastered_at)->count(),
            'durable' => $progressMap->filter(fn ($p) => $p->durable_at)->count(),
            'active' => $progressMap->filter(fn ($p) => ! $p->mastered_at)->count(),
        ];

        $recentThreads = ForumThread::with(['category', 'user'])->latest()->take(3)->get();
        $unreadEmails = EmailLog::where('user_id', $user->id)->count();

        return view('dashboard.student', compact(
            'user', 'step', 'stepModule', 'stepProgress', 'week', 'calibration',
            'progressMap', 'grades', 'reviewItems', 'stats', 'recentThreads', 'unreadEmails'
        ));
    }

    public function updateCognitiveProfile(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'prior_exposure' => ['required', 'in:pemula_murni,pernah_teori,praktisi_vokasi'],
            'math_comfort' => ['required', 'in:worked_example,tantangan_rumus'],
            'learning_goal' => ['required', 'in:konsep_dasar,proyek_vokasi'],
        ]);

        $user->update([
            'cognitive_profile_json' => [
                'prior_exposure' => $data['prior_exposure'],
                'math_comfort' => $data['math_comfort'],
                'learning_goal' => $data['learning_goal'],
                'auto_tour' => $data['prior_exposure'] === 'pemula_murni',
            ],
        ]);

        NyakolaSystemService::logActivity(
            $user,
            'student.profile_calibrated',
            "{$user->name} memperbarui preferensi cara belajarnya.",
            'User',
            $user->id
        );

        return back()->with('status', 'Preferensi belajarmu berhasil diperbarui.');
    }
}
