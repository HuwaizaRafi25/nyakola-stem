<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ForumThread extends Model
{
    protected $fillable = [
        'forum_category_id',
        'module_id',
        'user_id',
        'slug',
        'title',
        'body',
        'cover_path',
        'is_pinned',
        'is_locked',
        'is_solved',
        'views_count',
        'upvotes',
        'ai_summary_text',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'is_locked' => 'boolean',
        'is_solved' => 'boolean',
    ];

    public const STATUS_WAITING = 'waiting';

    public const STATUS_ANSWERED = 'answered';

    public const STATUS_CHECKED = 'checked';

    /** Muat jumlah balasan yang dibutuhkan answerStatus(). */
    public function scopeWithAnswerStatus(Builder $query): void
    {
        $query->withCount(['replies', 'replies as mentor_checked_count' => fn ($q) => $q->mentorChecked()]);
    }

    /** Pertanyaan yang belum dijawab maupun diverifikasi mentor. */
    public function scopeNeedsMentorCheck(Builder $query): void
    {
        $query->whereDoesntHave('replies', fn ($q) => $q->mentorChecked());
    }

    /** Pertanyaan yang sudah dijawab mentor atau punya jawaban yang diverifikasi mentor. */
    public function scopeMentorChecked(Builder $query): void
    {
        $query->whereHas('replies', fn ($q) => $q->mentorChecked());
    }

    /** Tingkat status pertanyaan. Butuh scope withAnswerStatus(). */
    public function answerStatus(): string
    {
        return match (true) {
            $this->mentor_checked_count > 0 => self::STATUS_CHECKED,
            $this->replies_count > 0 => self::STATUS_ANSWERED,
            default => self::STATUS_WAITING,
        };
    }

    public function category()
    {
        return $this->belongsTo(ForumCategory::class, 'forum_category_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function coverUrl(): ?string
    {
        return \App\Http\Controllers\ForumController::coverUrl($this->cover_path);
    }

    public function replies()
    {
        return $this->hasMany(ForumReply::class)->oldest();
    }
}
