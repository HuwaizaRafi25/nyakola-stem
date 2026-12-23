<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Perkiraan penguasaan satu siswa pada satu topik modul. Ditulis hanya oleh AdaptiveMasteryService. */
class UserTopicMastery extends Model
{
    protected $table = 'user_topic_masteries';

    protected $fillable = [
        'user_id', 'module_id', 'topic_index', 'mastery_score', 'attempts', 'correct', 'misconception_count',
        'last_confidence', 'last_practiced_at', 'next_review_at', 'applied_sources_json',
    ];

    protected function casts(): array
    {
        return [
            'topic_index' => 'integer',
            'mastery_score' => 'float',
            'attempts' => 'integer',
            'correct' => 'integer',
            'misconception_count' => 'integer',
            'last_practiced_at' => 'datetime',
            'next_review_at' => 'datetime',
            'applied_sources_json' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
