<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    protected $fillable = [
        'module_id',
        'order_index',
        'badge_label',
        'title',
        'reading_minutes',
        'body_narrative',
        'local_analogy',
        'process_steps_json',
        'worked_example_json',
        'key_takeaway',
    ];

    protected $casts = [
        'process_steps_json' => 'array',
        'worked_example_json' => 'array',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
