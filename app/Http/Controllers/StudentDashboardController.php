<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\StudySession;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\AdaptiveMasteryService;
use App\Services\Gamification;
use App\Services\LearningJourney;
use App\Support\LearnerProfile;
use Illuminate\Support\Facades\Auth;

/**
 * Dasbor siswa: satu langkah berikutnya, runtut & target harian, peta modul, dan teman belajar.
 */
class StudentDashboardController extends Controller
{
    public function index(LearningJourney $journey, Gamification $rewards, AdaptiveMasteryService $adaptive)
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
        // Modul kelas lain yang sudah dimulai siswa tetap muncul di peta, supaya kemajuannya tidak hilang dari pandangan.
        $mapModules = $modules->filter(fn ($m) => $m->grade === $mapGrade || isset($progressMap[$m->id]))->values();
        // Kelas yang modulnya masih sedikit: tawarkan modul kelas sebelumnya dari rumpun pilihan siswa sebagai fondasi.
        $foundationModules = $mapModules->where('grade', $mapGrade)->count() < 4
            ? $modules->filter(fn ($m) => $m->grade < $mapGrade && ! isset($progressMap[$m->id]))
                ->sortBy(fn ($m) => ($m->strand === $user->focus_strand ? '0' : '1').$m->grade.$m->code)
                ->take(3)->values()
            : collect();

        $stepModule = $step['module'] ?? null;
        $stepProgress = $stepModule ? ($progressMap[$stepModule->id] ?? null) : null;

        // Soal yang dijawab salah dengan sangat yakin pada percobaan terakhir tiap modul.
        $latestAttempts = AssessmentAttempt::where('user_id', $user->id)->where('status', 'submitted')
            ->latest('submitted_at')->take(12)->get()->unique('module_id');
        $criticalIds = $latestAttempts->flatMap(fn ($a) => collect($a->result_json['items'] ?? [])
            ->where('quadrant', 'critical_misconception')->pluck('id'))->take(4);
        $reviewItems = QuestionItem::with('module:id,slug,code,title')->whereIn('id', $criticalIds)->get();

        // Teman seperjalanan: pelajar lain yang belajar modul yang sama dalam 14 hari terakhir.
        $companionQuery = $stepModule
            ? UserModuleProgress::where('module_id', $stepModule->id)
                ->where('user_id', '!=', $user->id)
                ->where('last_activity_at', '>=', now()->subDays(14))
            : null;
        $companions = $companionQuery ? (clone $companionQuery)->count() : 0;
        $companionUsers = $companionQuery
            ? User::whereIn('id', (clone $companionQuery)->latest('last_activity_at')->limit(12)->pluck('user_id'))
                ->where('role', 'student')
                ->where('leaderboard_visible', true)
                ->take(4)
                ->get(['id', 'name', 'avatar_code', 'institution'])
            : collect();
        $classBoard = $rewards->board($user, 'kelas', 3);

        $sessions = StudySession::with(['host', 'module'])->withCount('participants')
            ->where('status', 'scheduled')->where('starts_at', '>=', now()->subHours(2))
            ->orderByRaw('CASE WHEN module_id IN ('.($progressMap->keys()->implode(',') ?: '0').') THEN 0 ELSE 1 END')
            ->orderBy('starts_at')->take(6)->get()
            ->reject(fn ($s) => $s->isOver())->take(2)->values();

        // Diskusi yang sudah diperiksa mentor di modul yang topiknya masih lemah didahulukan, lalu modul yang sedang dipelajari.
        $weakModuleIds = $adaptive->weakModuleIds($user)->map(fn ($id) => (int) $id);
        $inList = fn ($ids) => $ids->map(fn ($id) => (int) $id)->implode(',');
        $threads = ForumThread::with(['user', 'module', 'category'])->withAnswerStatus()
            ->when($weakModuleIds->isNotEmpty(), fn ($q) => $q->orderByRaw('CASE WHEN module_id IN ('.$inList($weakModuleIds).') AND mentor_checked_count > 0 THEN 0 ELSE 1 END'))
            ->when($progressMap->isNotEmpty(), fn ($q) => $q->orderByRaw('CASE WHEN module_id IN ('.$inList($progressMap->keys()).') THEN 0 ELSE 1 END'))
            ->latest()->take(3)->get()
            ->each(fn ($th) => $th->setAttribute('for_weak_topic', $weakModuleIds->contains((int) $th->module_id) && $th->mentor_checked_count > 0));

        return view('dashboard.student', [
            'user' => $user,
            'step' => $step,
            'stepModule' => $stepModule,
            'stepProgress' => $stepProgress,
            'progressMap' => $progressMap,
            'mapGrade' => $mapGrade,
            'mapModules' => $mapModules,
            'foundationModules' => $foundationModules,
            'reviewItems' => $reviewItems,
            'streak' => $rewards->streak($user),
            'today' => $rewards->tetesOn($user, $rewards->today()),
            'weekTetes' => $rewards->weekTetes($user),
            'week' => $journey->week($user),
            'calibration' => $journey->calibration($user),
            'recall' => $journey->dueRecall($progressMap, $modules->keyBy('id')) ?? $journey->dueTopicReview($user, $modules->keyBy('id')),
            'slowPace' => LearnerProfile::slowPace($user),
            'companions' => $companions,
            'companionUsers' => $companionUsers,
            'classBoard' => $classBoard,
            'sessions' => $sessions,
            'threads' => $threads,
            'title' => 'Dasbor · NYAKOLA',
        ]);
    }
}
