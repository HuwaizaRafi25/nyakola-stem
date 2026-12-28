<?php

namespace App\Http\Controllers;

use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\MentorApplication;
use App\Models\Module;
use App\Models\StudySession;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\Gamification;
use App\Services\LearningJourney;
use App\Services\NyakolaSystemService;
use App\Support\SafeText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        if ($user->isStaff()) {
            return view('profile.show', [
                'profileUser' => $user,
                'own' => true,
                'isStaffProfile' => true,
                'staffStats' => $this->staffStats($user),
                'avatars' => self::AVATARS,
                'title' => ($user->isAdmin() ? 'Profil admin' : 'Profil mentor').' · NYAKOLA',
            ]);
        }

        return view('profile.show', $this->profileData($user, $rewards, $journey) + [
            'own' => true,
            'isStaffProfile' => false,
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
            'isStaffProfile' => false,
            'title' => $user->name.' · NYAKOLA',
        ]);
    }

    /** Melayani foto profil unggahan pengguna tanpa bergantung pada symlink storage:link di shared hosting. */
    public function avatar(string $file)
    {
        $path = 'avatars/'.$file;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $allowedAvatars = array_keys(self::AVATARS);
        if ($user->hasUploadedAvatar()) {
            $allowedAvatars[] = $user->avatar_code;
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:160'],
            'institution' => ['nullable', 'string', 'max:120'],
            'avatar_code' => ['nullable', 'in:'.implode(',', $allowedAvatars)],
            'avatar_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
        if ($user->isStudent()) {
            $rules['daily_goal'] = ['required', 'in:'.implode(',', array_keys(Gamification::DAILY_GOALS))];
            $rules['leaderboard_visible'] = ['nullable', 'boolean'];
        }

        $data = $request->validate($rules, [
            'avatar_photo.image' => 'Foto profil harus berupa file gambar (JPG, PNG, atau WebP).',
            'avatar_photo.mimes' => 'Format foto profil yang didukung: JPG, PNG, atau WebP.',
            'avatar_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $avatarCode = $user->avatar_code ?: 'raka-ready';
        if ($request->hasFile('avatar_photo')) {
            $file = $request->file('avatar_photo');
            $ext = match (strtolower((string) ($file->extension() ?: 'jpg'))) {
                'png' => 'png',
                'webp' => 'webp',
                default => 'jpg',
            };
            $filename = 'u'.$user->id.'_'.Str::lower(Str::random(8)).'.'.$ext;
            Storage::disk('public')->putFileAs('avatars', $file, $filename);
            $this->deleteUploadedAvatar($user);
            $avatarCode = 'up:'.$filename;
        } elseif ($request->boolean('remove_photo')) {
            $this->deleteUploadedAvatar($user);
            $chosen = $data['avatar_code'] ?? null;
            $avatarCode = ($chosen && isset(self::AVATARS[$chosen])) ? $chosen : 'raka-ready';
        } elseif (! empty($data['avatar_code'])) {
            if (isset(self::AVATARS[$data['avatar_code']]) && $user->hasUploadedAvatar()) {
                $this->deleteUploadedAvatar($user);
            }
            $avatarCode = $data['avatar_code'];
        }

        $updates = [
            'name' => trim($data['name']),
            'bio' => array_key_exists('bio', $data) ? (trim((string) $data['bio']) ?: null) : $user->bio,
            'institution' => array_key_exists('institution', $data) ? (trim((string) $data['institution']) ?: null) : $user->institution,
            'avatar_code' => $avatarCode,
        ];

        if ($user->isStudent()) {
            $updates['daily_goal'] = (int) $data['daily_goal'];
            $updates['leaderboard_visible'] = $request->boolean('leaderboard_visible');
        }

        $user->update($updates);

        return back()->with('status', 'Profil tersimpan.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Tulis kata sandi saat ini terlebih dulu.',
            'current_password.current_password' => 'Kata sandi saat ini belum cocok.',
            'new_password.required' => 'Tulis kata sandi baru.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Ulangi kata sandi baru belum cocok.',
        ]);

        $user->forceFill([
            'password' => $data['new_password'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', 'Kata sandi diperbarui.');
    }

    public function createGuardianLink(Request $request)
    {
        abort_unless($request->user()->isStudent(), 403);
        $request->user()->forceFill(['guardian_token' => Str::random(40)])->save();

        return back()->with('status', 'Tautan pendamping dibuat. Bagikan hanya kepada orang tua atau kakak yang mendampingimu.');
    }

    public function revokeGuardianLink(Request $request)
    {
        abort_unless($request->user()->isStudent(), 403);
        $request->user()->forceFill(['guardian_token' => null])->save();

        return back()->with('status', 'Tautan pendamping dimatikan. Tautan lama tidak bisa dibuka lagi.');
    }

    /** Tabel yang menyimpan data milik satu pengguna. Dipakai untuk unduhan "Unduh dataku". */
    private const PERSONAL_TABLES = [
        'user_module_progress' => 'kemajuan_modul',
        'user_topic_masteries' => 'penguasaan_topik',
        'assessment_attempts' => 'ujian_dan_latihan',
        'user_question_attempts' => 'jawaban_soal',
        'tetes_events' => 'tetes',
        'user_badges' => 'lencana',
        'learning_days' => 'hari_belajar',
        'forum_threads' => 'pertanyaan_balai_karsa',
        'forum_replies' => 'jawaban_balai_karsa',
        'ai_chat_logs' => 'percakapan_bara',
        'study_session_participants' => 'ruang_bersama',
        'mentor_applications' => 'lamaran_mentor',
    ];

    public function exportData(Request $request)
    {
        $user = $request->user();
        $data = [
            'diunduh_pada' => now()->toIso8601String(),
            'akun' => $user->only([
                'name', 'email', 'role', 'institution', 'grade', 'focus_strand', 'daily_goal', 'weekly_target_days',
                'bio', 'avatar_code', 'leaderboard_visible', 'learner_profile_json', 'cognitive_profile_json',
                'accessibility_prefs', 'created_at', 'onboarded_at', 'privacy_consent_at',
            ]),
        ];
        foreach (self::PERSONAL_TABLES as $table => $label) {
            $data[$label] = DB::table($table)->where('user_id', $user->id)->get();
        }

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="data-nyakola-'.now()->format('Y-m-d').'.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return back()->withErrors(['delete_password' => 'Akun admin tidak bisa dihapus dari profil. Minta admin lain untuk menghapusnya di Panel admin.']);
        }
        $request->validate(
            ['delete_password' => ['required', 'current_password']],
            ['delete_password.required' => 'Tulis kata sandimu untuk memastikan ini memang kamu.',
                'delete_password.current_password' => 'Kata sandi belum cocok. Coba lagi.']
        );

        // Keluar dulu: logout menyimpan ulang token "ingat aku", yang akan menulis kembali baris yang sudah dihapus.
        $this->deleteUploadedAvatar($user);
        Auth::logout();
        DB::transaction(function () use ($user) {
            // Log menyimpan nama dan email sebagai teks, jadi dihapus terpisah. Sisanya terhapus lewat kunci asing.
            // Pengecualian: jejak perubahan modul yang disusun mentor adalah riwayat modulnya, jadi tetap disimpan tanpa alamat IP.
            $authored = $user->authoredModules()->pluck('id');
            DB::table('activity_logs')->where('user_id', $user->id)->where('target_type', 'Module')->whereIn('target_id', $authored)->update(['ip_address' => null]);
            DB::table('activity_logs')->where('user_id', $user->id)
                ->where(fn ($q) => $q->whereNull('target_type')->orWhere('target_type', '!=', 'Module')->orWhereNull('target_id')->orWhereNotIn('target_id', $authored))
                ->delete();
            DB::table('email_logs')->where('user_id', $user->id)->delete();
            // Lamaran mentor bisa dikirim sebelum punya akun, jadi dicocokkan lewat email.
            DB::table('mentor_applications')->where('email', strtolower($user->email))->delete();
            DB::table('mentor_invite_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });
        NyakolaSystemService::logActivity(null, 'user.self_deleted', 'Satu akun menghapus dirinya sendiri lewat profil.');

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Akunmu dan semua datanya sudah dihapus. Terima kasih sudah belajar bersama NYAKOLA.');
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
                ->map(fn ($i) => ['module' => $a->module, 'concept' => $i['concept'] ?? null, 'stem' => Str::limit(SafeText::plain($i['stem'] ?? ''), 140)]))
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

    private function deleteUploadedAvatar(User $user): void
    {
        $file = $user->uploadedAvatarFile();
        if ($file !== null) {
            Storage::disk('public')->delete('avatars/'.$file);
        }
    }

    /** Ringkasan nyata sesuai peran untuk halaman profil admin dan mentor. */
    private function staffStats(User $user): array
    {
        if ($user->isAdmin()) {
            return [
                'published_modules' => Module::where('status', 'published')->count(),
                'total_modules' => Module::count(),
                'pending_modules' => Module::where('status', 'pending_review')->count(),
                'pending_applications' => MentorApplication::where('status', 'pending')->count()
                    + User::where('role', 'student')->where('mentor_request_status', 'pending')->count(),
                'users_count' => User::count(),
                'students_count' => User::where('role', 'student')->count(),
                'mentors_count' => User::where('role', 'mentor')->count(),
                'threads_count' => ForumThread::count(),
                'replies_count' => ForumReply::count(),
            ];
        }

        $authoredIds = $user->authoredModules()->pluck('id');

        return [
            'authored_published' => $user->authoredModules()->where('status', 'published')->count(),
            'authored_total' => $authoredIds->count(),
            'mentor_replies' => ForumReply::where('user_id', $user->id)->count(),
            'verified_answers' => ForumReply::where('is_mentor_verified', true)->count(),
            'hosted_sessions' => $user->hostedSessions()->count(),
            'learners_count' => $authoredIds->isEmpty()
                ? 0
                : UserModuleProgress::whereIn('module_id', $authoredIds)->distinct('user_id')->count('user_id'),
        ];
    }
}
