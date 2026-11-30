<?php

namespace App\Models;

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

    public function thread()
    {
        return $this->belongsTo(ForumThread::class, 'forum_thread_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
