<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $modules = Module::with(['chapters'])
            ->where('status', 'published')
            ->orderBy('order_index')
            ->get();

        $progressMap = UserModuleProgress::where('user_id', $user->id)
            ->get()
            ->keyBy('module_id');

        $resumeModule = $modules->first(function ($mod) use ($progressMap) {
            $prog = $progressMap[$mod->id] ?? null;

            return ! $prog || $prog->mastery_level !== 'nyakola_tuntas';
        }) ?? $modules->first();

        $resumeProgress = $resumeModule ? ($progressMap[$resumeModule->id] ?? null) : null;

        $attempts = UserQuestionAttempt::with(['module'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $reviewItems = $attempts
            ->whereNotNull('misconception_title')
            ->unique('misconception_tag')
            ->take(3)
            ->values();

        $totalMinutes = (int) round($progressMap->sum('time_spent_seconds') / 60);
        $completedModules = $progressMap->where('mastery_level', 'nyakola_tuntas')->count();
        $masteredAnswers = $attempts->where('cbm_quadrant', 'mastery')->count();
        $unreadEmails = EmailLog::where('user_id', $user->id)->count();

        $recentThreads = ForumThread::with(['category', 'user'])
            ->latest()
            ->take(3)
            ->get();

        $circadian = $user->circadianAdvisory();

        $profile = array_merge([
            'prior_exposure' => 'pemula_murni',
            'math_comfort' => 'worked_example',
            'learning_goal' => 'konsep_dasar',
        ], $user->cognitive_profile_json ?? []);

        return view('dashboard.student', compact(
            'user',
            'modules',
            'progressMap',
            'resumeModule',
            'resumeProgress',
            'reviewItems',
            'totalMinutes',
            'completedModules',
            'masteredAnswers',
            'unreadEmails',
            'recentThreads',
            'circadian',
            'profile'
        ));
    }

    public function updateCognitiveProfile(Request $request)
    {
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
