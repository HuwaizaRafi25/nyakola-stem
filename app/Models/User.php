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
        'avatar_code',
        'is_demo',
        'cognitive_profile_json',
        'accessibility_prefs',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
            'cognitive_profile_json' => 'array',
            'accessibility_prefs' => 'array',
            'onboarded_at' => 'datetime',
            'grade' => 'integer',
            'weekly_target_days' => 'integer',
        ];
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

    public function hasPendingMentorRequest(): bool
    {
        return $this->mentor_request_status === 'pending' && $this->role === 'student';
    }

    public function circadianAdvisory(): array
    {
        $hour = (int) now()->format('H');
        if ($hour >= 5 && $hour < 11) {
            return [
                'phase' => 'Ritme Pagi — Fokus Analitis',
                'note' => 'Kondisi memori kerja sangat jernih untuk membedah konsep dasar dan contoh perhitungan.',
            ];
        }
        if ($hour >= 11 && $hour < 18) {
            return [
                'phase' => 'Ritme Siang-Sore — Eksperimen Aktif',
                'note' => 'Waktu ideal untuk bereksperimen di Studio Simulasi 3D dan bertukar gagasan di Balai Karsa.',
            ];
        }

        return [
            'phase' => 'Ritme Malam — Konsolidasi Memori',
            'note' => 'Pelajari satu bab secara tenang tanpa terburu-buru; tidur cukup malam ini membantu otak mengunci pemahaman.',
        ];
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

    public function needsOnboarding(): bool
    {
        return $this->isStudent() && $this->onboarded_at === null;
    }

    public function emailLogs()
    {
        return $this->hasMany(EmailLog::class)->latest('sent_at');
    }
}
