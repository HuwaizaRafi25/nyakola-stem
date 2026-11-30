<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = [
        'author_id',
        'slug',
        'code',
        'title',
        'subtitle',
        'category',
        'order_index',
        'status',
        'engine_type',
        'mystery_hook',
        'summary',
        'roadmap_votes',
        'video_url',
        'video_mentor_name',
        'video_choreography_json',
        'simulation_config_json',
        'ai_discussion_summary_json',
        'last_summarized_count',
    ];

    protected $casts = [
        'video_choreography_json' => 'array',
        'simulation_config_json' => 'array',
        'ai_discussion_summary_json' => 'array',
    ];

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function chapters()
    {
        return $this->hasMany(Chapter::class)->orderBy('order_index');
    }

    public function diagnosticQuestions()
    {
        return $this->hasMany(DiagnosticQuestion::class)->orderBy('order_index');
    }

    public function discussions()
    {
        return $this->hasMany(Discussion::class)->whereNull('parent_id')->latest();
    }

    public function allDiscussions()
    {
        return $this->hasMany(Discussion::class);
    }

    public function userProgress()
    {
        return $this->hasMany(UserModuleProgress::class);
    }
}
