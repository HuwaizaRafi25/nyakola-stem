<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentAttempt extends Model
{
    protected $fillable = [
        'user_id', 'module_id', 'kind', 'topic_index', 'status', 'item_ids_json', 'responses_json',
        'result_json', 'score', 'cbm_index', 'reflection', 'started_at', 'submitted_at',
    ];

    protected $casts = [
        'item_ids_json' => 'array',
        'responses_json' => 'array',
        'result_json' => 'array',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'cbm_index' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }
}
