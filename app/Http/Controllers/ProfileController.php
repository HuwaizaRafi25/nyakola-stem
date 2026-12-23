<?php

namespace App\Http\Controllers;

use App\Models\ForumReply;
use App\Models\Module;
use App\Models\StudySession;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\Gamification;
use App\Services\LearningJourney;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Profil pelajar, Papan Pekan, dan tautan Pendamping (orang tua/kakak).
 */
class ProfileController extends Controller
{
    public const AVATARS = [
        'raka-ready' => 'Raka', 'raka-happy' => 'Raka ceria', 'raka-reading' => 'Raka membaca',
        'aru-happy' => 'Aru', 'aru-curious' => 'Aru penasaran', 'aru-reading' => 'Aru membaca',
        'bara-ready' => 'Bara', 'bara-happy' => 'Bara ceria', 'bara-thinking' => 'Bara berpikir',
    ];

    public function show(Request $request, Gamification $rewards, LearningJourney $journey)
    {
        $user = $request->user();

        return view('profile.show', $this->profileData($user, $rewards, $journey) + [
            'own' => true,
            'avatars' => self::AVATARS,
            'goals' => Gamification::DAILY_GOALS,
            'guardianUrl' => $user->guardian_token ? route('guardian.show', $user->guardian_token) : null,
            'title' => 'Profilku · NYAKOLA',
        ]);
    }

    public function publicProfile(Request $request, User $user, Gamification $rewards, LearningJourney $journey)
    {
        abort_unless($user->isStudent() && $user->leaderboard_visible, 404);
        if ($request->user()?->id === $user->id) {
            return redirect()->route('profile.show');
        }

        return view('profile.show', $this->profileData($user, $rewards, $journey) + [
            'own' => false,
            'title' => $user->name.' · NYAKOLA',
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:160'],
            'institution' => ['nullable', 'string', 'max:120'],
            'avatar_code' => ['required', 'in:'.implode(',', array_keys(self::AVATARS))],
            'daily_goal' => ['required', 'in:'.implode(',', array_keys(Gamification::DAILY_GOALS))],
            'leaderboard_visible' => ['nullable', 'boolean'],
        ]);

        $user->update([
            'name' => trim($data['name']),
            'bio' => $data['bio'] ?? null,
            'institution' => $data['institution'] ?? $user->institution,
            'avatar_code' => $data['avatar_code'],
            'daily_goal' => (int) $data['daily_goal'],
            'leaderboard_visible' => $request->boolean('leaderboard_visible'),
        ]);

        return back()->with('status', 'Profil tersimpan.');
    }

    public function createGuardianLink(Request $request)
    {
        $request->user()->forceFill(['guardian_token' => Str::random(40)])->save();

        return back()->with('status', 'Tautan pendamping dibuat. Bagikan hanya kepada orang tua atau kakak yang mendampingimu.');
    }

    public function revokeGuardianLink(Request $request)
    {
        $request->user()->forceFill(['guardian_token' => null])->save();

        return back()->with('status', 'Tautan pendamping dimatikan. Tautan lama tidak bisa dibuka lagi.');
    }

    public function board(Request $request, Gamification $rewards)
    {
        $user = $request->user();
        $scope = $request->query('lingkup') === 'sekolah' && $user->institution ? 'sekolah' : 'kelas';

        return view('profile.board', [
            'board' => $rewards->board($user, $scope),
            'myWeek' => $rewards->weekTetes($user),
            'streak' => $rewards->streak($user),
            'user' => $user,
            'title' => 'Papan Pekan · NYAKOLA',
        ]);
    }

    /** Halaman untuk orang tua/kakak: tanpa akun, hanya baca, dimatikan kapan saja oleh siswa. */
    public function guardian(string $token, Gamification $rewards, LearningJourney $journey)
    {
        $user = User::where('guardian_token', $token)->where('role', 'student')->firstOrFail();

        return view('profile.guardian', $this->profileData($user, $rewards, $journey) + [
            'next' => $journey->nextStep($user),
            'title' => 'Pendamping belajar '.$user->firstName().' · NYAKOLA',
        ]);
    }

    private function profileData(User $user, Gamification $rewards, LearningJourney $journey): array
    {
        $progress = UserModuleProgress::with('module')->where('user_id', $user->id)->get()
            ->filter(fn ($p) => $p->module && $p->module->status === 'published')
            ->sortByDesc(fn ($p) => optional($p->last_activity_at ?? $p->updated_at)->timestamp)
            ->values();

        // Konsep yang dijawab salah dengan sangat yakin pada percobaan terakhir tiap modul.
        $misconceptions = $user->assessmentAttempts()->with('module')->where('status', 'submitted')->latest('submitted_at')->get()
            ->unique('module_id')
            ->flatMap(fn ($a) => collect($a->result_json['items'] ?? [])
                ->where('quadrant', 'critical_misconception')
                ->map(fn ($i) => ['module' => $a->module, 'concept' => $i['concept'] ?? null, 'stem' => Str::limit(strip_tags($i['stem'] ?? ''), 140)]))
            ->take(5)
            ->values();

        return [
            'profileUser' => $user,
            'streak' => $rewards->streak($user),
            'todayTetes' => $rewards->tetesOn($user, $rewards->today()),
            'weekTetes' => $rewards->weekTetes($user),
            'calendar' => $rewards->calendar($user, 84),
            'badges' => $rewards->badges($user),
            'recent' => $rewards->recent($user),
            'week' => $journey->week($user),
            'calibration' => $journey->calibration($user),
            'progress' => $progress,
            'counts' => [
                'paham' => $progress->filter(fn ($p) => $p->module_passed || $p->mastery_level === 'nyakola_tuntas')->count(),
                'tuntas' => $progress->whereNotNull('mastered_at')->count(),
                'kokoh' => $progress->whereNotNull('durable_at')->count(),
                'bantu' => ForumReply::where('user_id', $user->id)->where('is_best_answer', true)->count(),
                'sesi' => $user->belongsToMany(StudySession::class, 'study_session_participants')->wherePivotNotNull('joined_at')->count(),
            ],
            'misconceptions' => $misconceptions,
            'moduleTotal' => Module::where('status', 'published')->count(),
        ];
    }
}
