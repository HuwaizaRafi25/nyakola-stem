<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosticQuestion extends Model
{
    protected $fillable = [
        'module_id',
        'order_index',
        'question_text',
        'options_json',
        'correct_option',
        'scientific_explanation',
    ];

    protected $casts = [
        'options_json' => 'array',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
