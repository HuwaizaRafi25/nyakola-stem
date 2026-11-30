<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserQuestionAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'module_id',
        'diagnostic_question_id',
        'phase',
        'selected_option',
        'is_correct',
        'confidence_level',
        'cbm_quadrant',
        'misconception_tag',
        'misconception_title',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function question()
    {
        return $this->belongsTo(DiagnosticQuestion::class, 'diagnostic_question_id');
    }
}
