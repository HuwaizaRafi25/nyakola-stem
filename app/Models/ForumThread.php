<?php

namespace App\Models;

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
