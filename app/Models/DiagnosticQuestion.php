<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosticQuestion extends Model
{
    protected $fillable = [
        'module_id',
        'phase',
        'seed_key',
        'order_index',
        'topic_index',
        'question_text',
        'options_json',
        'correct_option',
        'scientific_explanation',
    ];

    protected $casts = [
        'options_json' => 'array',
        'topic_index' => 'integer',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
