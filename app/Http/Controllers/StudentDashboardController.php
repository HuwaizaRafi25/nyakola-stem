<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\StudySession;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\Gamification;
use App\Services\LearningJourney;
use App\Support\LearnerProfile;
use Illuminate\Support\Facades\Auth;

/**
 * Dasbor siswa: satu langkah berikutnya, runtut & target harian, peta modul, dan teman belajar.
 */
class StudentDashboardController extends Controller
{
    public function index(LearningJourney $journey, Gamification $rewards)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.show');
        }

        $step = $journey->nextStep($user);
        $progressMap = $journey->progressMap($user);

        $modules = Module::where('status', 'published')->whereNotNull('grade')
            ->orderBy('grade')->orderBy('code')
            ->get(['id', 'slug', 'code', 'title', 'subtitle', 'grade', 'strand', 'illustration', 'delivery', 'topics_json', 'mystery_hook']);
        // Peta hanya memuat kelas yang dipilih siswa saat perkenalan. Kelas lain tetap ada di katalog.
        $mapGrade = (int) $user->grade ?: (int) $modules->min('grade');
        $mapModules = $modules->where('grade', $mapGrade);

        $stepModule = $step['module'] ?? null;
        $stepProgress = $stepModule ? ($progressMap[$stepModule->id] ?? null) : null;

        // Soal yang dijawab salah dengan sangat yakin pada percobaan terakhir tiap modul.
        $latestAttempts = AssessmentAttempt::where('user_id', $user->id)->where('status', 'submitted')
            ->latest('submitted_at')->take(12)->get()->unique('module_id');
        $criticalIds = $latestAttempts->flatMap(fn ($a) => collect($a->result_json['items'] ?? [])
            ->where('quadrant', 'critical_misconception')->pluck('id'))->take(4);
        $reviewItems = QuestionItem::with('module:id,slug,code,title')->whereIn('id', $criticalIds)->get();

        // Teman seperjalanan: berapa pelajar lain yang belajar modul yang sama dalam 7 hari terakhir.
        $companions = $stepModule
            ? UserModuleProgress::where('module_id', $stepModule->id)->where('user_id', '!=', $user->id)
                ->where('last_activity_at', '>=', now()->subDays(7))->count()
            : 0;

        $sessions = StudySession::with(['host', 'module'])->withCount('participants')
            ->where('status', 'scheduled')->where('starts_at', '>=', now()->subHours(2))
            ->orderByRaw('CASE WHEN module_id IN ('.($progressMap->keys()->implode(',') ?: '0').') THEN 0 ELSE 1 END')
            ->orderBy('starts_at')->take(6)->get()
            ->reject(fn ($s) => $s->isOver())->take(2)->values();

        $threads = ForumThread::with(['user', 'module'])->withCount('replies')
            ->when($progressMap->isNotEmpty(), fn ($q) => $q->orderByRaw('CASE WHEN module_id IN ('.$progressMap->keys()->implode(',').') THEN 0 ELSE 1 END'))
            ->latest()->take(3)->get();

        return view('dashboard.student', [
            'user' => $user,
            'step' => $step,
            'stepModule' => $stepModule,
            'stepProgress' => $stepProgress,
            'progressMap' => $progressMap,
            'mapGrade' => $mapGrade,
            'mapModules' => $mapModules,
            'reviewItems' => $reviewItems,
            'streak' => $rewards->streak($user),
            'today' => $rewards->tetesOn($user, $rewards->today()),
            'weekTetes' => $rewards->weekTetes($user),
            'week' => $journey->week($user),
            'calibration' => $journey->calibration($user),
            'newBadges' => $rewards->takeUnseen($user),
            'recall' => $journey->dueRecall($progressMap, $modules->keyBy('id')),
            'slowPace' => LearnerProfile::slowPace($user),
            'companions' => $companions,
            'sessions' => $sessions,
            'threads' => $threads,
            'title' => 'Dasbor · NYAKOLA',
        ]);
    }
}
