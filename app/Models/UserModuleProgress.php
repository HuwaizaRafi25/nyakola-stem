<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserModuleProgress extends Model
{
    protected $table = 'user_module_progress';

    protected $fillable = [
        'user_id',
        'module_id',
        'last_chapter_order',
        'pre_score',
        'post_score',
        'cbm_mastery_index',
        'mastery_level',
        'mission_completed',
        'last_simulation_state_json',
        'detected_misconceptions_json',
        'time_spent_seconds',
    ];

    protected $casts = [
        'mission_completed' => 'boolean',
        'last_simulation_state_json' => 'array',
        'detected_misconceptions_json' => 'array',
        'cbm_mastery_index' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
