<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearnerFormatStat extends Model
{
    protected $fillable = ['user_id', 'type', 'served', 'correct', 'recovered', 'total_time_ms'];
}
