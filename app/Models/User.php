<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'mentor_request_status',
        'institution',
        'grade',
        'focus_strand',
        'weekly_target_days',
        'onboarded_at',
        'daily_goal',
        'learner_profile_json',
        'leaderboard_visible',
        'bio',
        'avatar_code',
        'is_demo',
        'cognitive_profile_json',
        'accessibility_prefs',
        'privacy_consent_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'privacy_consent_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
            'cognitive_profile_json' => 'array',
            'accessibility_prefs' => 'array',
            'onboarded_at' => 'datetime',
            'module_guide_seen_at' => 'datetime',
            'grade' => 'integer',
            'weekly_target_days' => 'integer',
            'daily_goal' => 'integer',
            'tetes_total' => 'integer',
            'streak_current' => 'integer',
            'streak_longest' => 'integer',
            'streak_freezes' => 'integer',
            'learner_profile_json' => 'array',
            'leaderboard_visible' => 'boolean',
        ];
    }

    /** Panduan cara belajar tampil otomatis sekali saja, pada modul pertama yang dibuka akun ini. */
    public function needsModuleGuide(): bool
    {
        return $this->isStudent()
            && $this->module_guide_seen_at === null
            && ! UserModuleProgress::where('user_id', $this->id)->exists();
    }

    public function isMentor(): bool
    {
        return $this->role === 'mentor';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isStaff(): bool
    {
        return $this->isMentor() || $this->isAdmin();
    }

    /** Halaman utama sesuai peran. Mentor dan admin tidak pernah diarahkan ke dasbor atau perkenalan siswa. */
    public function homeUrl(): string
    {
        return route(match (true) {
            $this->isAdmin() => 'admin.dashboard',
            $this->isMentor() => 'mentor.dashboard',
            default => 'dashboard',
        });
    }

    public function hasPendingMentorRequest(): bool
    {
        return $this->mentor_request_status === 'pending' && $this->role === 'student';
    }

    /** Semua jalur hapus akun lewat sini, jadi nama penyusun modul tidak pernah hilang bersama akunnya. */
    protected static function booted(): void
    {
        static::deleting(fn (User $user) => app(\App\Services\ModuleHistory::class)->keepOwner($user));
    }

    public function authoredModules()
    {
        return $this->hasMany(Module::class, 'author_id');
    }

    public function moduleProgress()
    {
        return $this->hasMany(UserModuleProgress::class);
    }

    public function questionAttempts()
    {
        return $this->hasMany(UserQuestionAttempt::class);
    }

    public function discussions()
    {
        return $this->hasMany(Discussion::class);
    }

    public function forumThreads()
    {
        return $this->hasMany(ForumThread::class);
    }

    public function learningDays()
    {
        return $this->hasMany(LearningDay::class);
    }

    public function assessmentAttempts()
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    public function badges()
    {
        return $this->hasMany(UserBadge::class);
    }

    public function tetesEvents()
    {
        return $this->hasMany(TetesEvent::class);
    }

    public function hostedSessions()
    {
        return $this->hasMany(StudySession::class, 'host_id');
    }

    /** Nama depan tanpa gelar atau singkatan di depannya: "Ir. Hendra Wijaya, M.T." menjadi "Hendra". */
    public function firstName(): string
    {
        $name = trim((string) $this->name);
        $bare = preg_replace('/^(?:\p{L}{1,5}\.\s*|(?:prof|drs|dra|drg|dr|ir|hj|kh|h)\s+)+/iu', '', $name);

        return rtrim(explode(' ', (string) $bare)[0], ',') ?: $name;
    }

    /** Jawaban onboarding untuk personalisasi (lihat OnboardingController). */
    public function profile(string $key, mixed $default = null): mixed
    {
        return ($this->learner_profile_json ?? [])[$key] ?? $default;
    }

    public function needsOnboarding(): bool
    {
        return $this->isStudent() && $this->onboarded_at === null;
    }

    public function emailLogs()
    {
        return $this->hasMany(EmailLog::class)->latest('sent_at');
    }

    /**
     * URL gambar avatar dari kode avatar (mis. "raka-happy") atau unggahan foto sendiri ("up:<berkas>").
     * Kode lama berbasis nama hewan ("raka-komodo", "bara-badak", "aru-cendrawasih", "tara-*") dipetakan ke gambar yang ada.
     */
    public static function avatarAsset(?string $code): string
    {
        if (is_string($code) && str_starts_with($code, 'up:')) {
            $uploaded = substr($code, 3);
            if (preg_match('/^u\d+_[a-z0-9]{8}\.(jpg|jpeg|png|webp)$/', $uploaded)
                && \Illuminate\Support\Facades\Storage::disk('public')->exists('avatars/'.$uploaded)) {
                return route('profile.avatar', ['file' => $uploaded]);
            }
            $code = null;
        }

        $code = $code ?: 'raka-ready';
        $code = preg_replace('/^tara-/', 'aru-', $code);
        $code = ['raka-komodo' => 'raka-main', 'bara-badak' => 'bara-main', 'aru-cendrawasih' => 'aru-main', 'raka-celebrate' => 'raka-proud'][$code] ?? $code;
        $file = 'images/nyakola/'.str_replace('-', '_', $code).'.webp';

        return asset(is_file(public_path($file)) ? $file : 'images/nyakola/raka_ready.webp');
    }

    public function hasUploadedAvatar(): bool
    {
        return is_string($this->avatar_code) && str_starts_with($this->avatar_code, 'up:');
    }

    public function uploadedAvatarFile(): ?string
    {
        if (! $this->hasUploadedAvatar()) {
            return null;
        }
        $file = substr((string) $this->avatar_code, 3);

        return preg_match('/^u\d+_[a-z0-9]{8}\.(jpg|jpeg|png|webp)$/', $file) ? $file : null;
    }

    public function avatarUrl(): string
    {
        return self::avatarAsset($this->avatar_code);
    }
}
