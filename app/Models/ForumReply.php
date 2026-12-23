<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ForumReply extends Model
{
    protected $fillable = [
        'forum_thread_id',
        'user_id',
        'body',
        'is_best_answer',
        'is_mentor_verified',
        'upvotes',
    ];

    protected $casts = [
        'is_best_answer' => 'boolean',
        'is_mentor_verified' => 'boolean',
    ];

    /** Jawaban yang ditulis akun mentor. Otomatis dianggap sudah diperiksa. */
    public function isByMentor(): bool
    {
        return (bool) $this->user?->isMentor();
    }

    /** Dijawab langsung oleh mentor, atau jawaban orang lain yang sudah diverifikasi mentor. */
    public function scopeMentorChecked(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('is_mentor_verified', true)
            ->orWhereHas('user', fn ($u) => $u->where('role', 'mentor')));
    }

    public function thread()
    {
        return $this->belongsTo(ForumThread::class, 'forum_thread_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
